<?php
session_start();
require_once '../db/config.php';
require_once 'includes/functions.php';

// Check permissions
// Verificar sesión
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

// Permission Check
require_permission('recetas');

$page_title = "Gestión de Recetas";
$message = '';
$error = '';

// Handle Delete
if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['id'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM recetas WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $message = "Receta eliminada correctamente.";
    } catch (PDOException $e) {
        $error = "Error al eliminar: " . $e->getMessage();
    }
}


// Helper function for estado badge colors
function get_estado_badge($estado)
{
    $badges = [
        'pendiente' => '<span class="badge bg-warning text-dark">⏳ Pendiente</span>',
        'alistado' => '<span class="badge" style="background-color: #6366f1; color: white;">📦 Alistado</span>',
        'asignado' => '<span class="badge" style="background-color: #8b5cf6; color: white;">🚚 Asignado</span>',
        'retirado' => '<span class="badge" style="background-color: #f59e0b; color: white;">🛣️ En Ruta</span>',
        'en_ruta' => '<span class="badge" style="background-color: #f59e0b; color: white;">🛣️ En Ruta</span>',
        'entregado' => '<span class="badge bg-success">✅ Entregado</span>',
    ];
    return $badges[$estado] ?? '<span class="badge bg-secondary">❓ Desconocido</span>';
}


// Fetch Recetas
// Search Logic
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$search_date = isset($_GET['date']) ? $_GET['date'] : '';

$sql = "
    SELECT r.*, 
    (SELECT COUNT(*) FROM receta_items ri WHERE ri.receta_id = r.id) as total_items,
    (SELECT SUM(ri.cantidad) FROM receta_items ri WHERE ri.receta_id = r.id) as total_unidades,
    u.nombre as creador_nombre,
    (SELECT GROUP_CONCAT(p.tracking_id SEPARATOR ', ') FROM paquetes p WHERE p.receta_id = r.id) as tracking_ids
    FROM recetas r 
    LEFT JOIN usuarios u ON r.usuario_creacion = u.id
    WHERE 1=1
";

$params = [];
// ... (Logic continues unchanged) ...

// ... IN THE HTML TABLE ...
// (I need to use another replacement chunk for the HTML)

$params = [];

if ($search_query) {
    $sql .= " AND (
        r.codigo_factura LIKE ? 
        OR r.cliente LIKE ?
        OR u.nombre LIKE ?
        OR EXISTS (SELECT 1 FROM paquetes p WHERE p.receta_id = r.id AND p.tracking_id LIKE ?)
        OR EXISTS (SELECT 1 FROM receta_items ri JOIN productos prod ON ri.producto_id = prod.id WHERE ri.receta_id = r.id AND (prod.nombre LIKE ? OR prod.codigo LIKE ?))
    )";
    $params[] = "%$search_query%"; // Factura
    $params[] = "%$search_query%"; // Cliente
    $params[] = "%$search_query%"; // Creador (Usuario Logistica)
    $params[] = "%$search_query%"; // Paquete
    $params[] = "%$search_query%"; // Prod Nombre
    $params[] = "%$search_query%"; // Prod Codigo
}

if ($search_date) {
    $sql .= " AND DATE(r.fecha_creacion) = ?";
    $params[] = $search_date;
}

$sql .= " ORDER BY FIELD(r.estado, 'pendiente', 'alistado', 'asignado', 'retirado', 'en_ruta', 'entregado'), r.fecha_creacion DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$recetas = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark">📜 Recetas (Facturas)</h2>
            <p class="text-secondary mb-0">Gestiona las órdenes de repuestos predefinidas</p>
        </div>
        <div>
            <a href="nueva_receta.php" class="btn btn-primary shadow-sm">
                <i class="bi bi-plus-lg me-2"></i>Nueva Receta
            </a>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="card glass-card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" class="row g-3 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" class="form-control" placeholder="Buscar por cliente o código..."
                            value="<?php echo htmlspecialchars($search_query); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="input-group">
                        <span class="input-group-text text-muted"><i class="bi bi-calendar-event"></i></span>
                        <input type="date" name="date" class="form-control"
                            value="<?php echo htmlspecialchars($search_date); ?>">
                    </div>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary px-4 fw-bold">Filtrar</button>
                    <?php if (!empty($search_query) || !empty($search_date)): ?>
                        <a href="recetas.php" class="btn btn-outline-secondary" title="Limpiar filtros">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="bi bi-shield-lock-fill me-2"></i>
            <?php echo $_SESSION['error_message'];
            unset($_SESSION['error_message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>


    <div class="card glass-card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="">
                        <tr>
                            <th class="ps-4">No. Factura / Código</th>
                            <th>Cliente</th>
                            <th>Tracking</th>
                            <th class="text-center">Items Diferentes</th>
                            <th class="text-center">Total Piezas</th>
                            <th class="text-center">Estado</th>
                            <th class="text-end pe-4">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recetas) > 0): ?>
                            <?php foreach ($recetas as $r): ?>
                                <tr onclick="openRecetaModal(<?php echo $r['id']; ?>)" style="cursor: pointer;">
                                    <td class="ps-4 fw-bold text-primary">
                                        <i class="bi bi-file-text me-2"></i>
                                        <?php echo htmlspecialchars($r['codigo_factura']); ?>
                                    </td>
                                    <td class="fw-semibold text-dark">
                                        <?php echo htmlspecialchars($r['cliente']); ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($r['tracking_ids'])): ?>
                                            <span class="badge bg-light text-primary border border-primary text-wrap"
                                                style="font-family: monospace;">
                                                <i class="bi bi-upc-scan me-1"></i>
                                                <?php echo htmlspecialchars(str_replace(',', "\n", $r['tracking_ids'])); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-light text-muted border fw-normal">
                                                <i class="bi bi-hourglass-split me-1"></i>Pendiente
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary bg-opacity-10 text-dark rounded-pill px-3">
                                            <?php echo $r['total_items']; ?> items
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-info bg-opacity-10 text-info rounded-pill px-3">
                                            <?php echo $r['total_unidades']; ?> uds
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php echo get_estado_badge($r['estado'] ?? 'pendiente'); ?>
                                    </td>
                                    <td class="text-end pe-4" onclick="event.stopPropagation();">
                                        <?php if (($r['estado'] ?? 'pendiente') === 'pendiente'): ?>
                                            <form method="POST" class="d-inline"
                                                onsubmit="return confirm('¿Eliminar esta receta?');"
                                                onclick="event.stopPropagation();">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-light text-danger" title="Eliminar">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-light text-muted" disabled
                                                title="No se puede eliminar (En proceso)">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="bi bi-clipboard-x display-4 text-muted opacity-25"></i>
                                    <p class="text-muted mt-3">No hay recetas registradas.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div class="modal fade" id="recetaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg visually-hidden" id="modalContent"
            style="border-radius: 20px; overflow: hidden;">
            <!-- Header Gradient -->
            <div class="modal-header border-0 text-white"
                style="background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); padding: 1.5rem 2rem;">
                <div>
                    <h5 class="modal-title fw-bold" id="modalTitle" style="font-family: 'Outfit', sans-serif;">Detalle
                        de Receta</h5>
                    <p class="mb-0 small opacity-75" id="modalSubtitle">Cargando...</p>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="row g-0">
                    <!-- Sidebar: Summary & Items -->
                    <div class="col-md-7 p-4 bg-light bg-opacity-50">
                        <h6 class="fw-bold text-uppercase text-muted small mb-3">Resumen</h6>

                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-6">
                                        <small class="text-muted d-block">Creado Por</small>
                                        <span class="fw-bold text-dark" id="modalCreator">...</span>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted d-block">Fecha Creación</small>
                                        <span class="fw-bold text-dark" id="modalDate">...</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <h6 class="fw-bold text-uppercase text-muted small mb-3">Items de la Receta</h6>
                        <div class="list-group shadow-sm" id="modalItemsList"
                            style="max-height: 300px; overflow-y: auto;">
                            <!-- Dynamic Items -->
                        </div>
                    </div>

                    <!-- Main: Timeline -->
                    <div class="col-md-5 p-4 border-start bg-white">
                        <h6 class="fw-bold text-uppercase text-muted small mb-3">Historial de Movimientos</h6>
                        <div class="timeline" id="modalTimeline">
                            <!-- Dynamic Timeline -->
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light p-3">
                <button type="button" class="btn btn-light border px-4 rounded-pill"
                    data-bs-dismiss="modal">Cerrar</button>
                <a href="#" id="btnEditReceta" class="btn btn-primary px-4 rounded-pill fw-bold shadow-sm">
                    <i class="bi bi-pencil me-2"></i> Editar Receta
                </a>
            </div>
        </div>
        <div class="text-center p-5" id="modalLoading">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Cargando...</span>
            </div>
        </div>
    </div>
</div>

<!-- Edit click event to open modal instead of navigation -->
<script>
    function openRecetaModal(id) {
        var modal = new bootstrap.Modal(document.getElementById('recetaModal'));
        document.getElementById('modalContent').classList.add('visually-hidden');
        document.getElementById('modalLoading').classList.remove('d-none');
        modal.show();

        fetch('ajax_get_receta.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                // Header
                document.getElementById('modalTitle').textContent = data.receta.codigo_factura + " - " + data.receta.cliente;
                document.getElementById('modalSubtitle').textContent = "Receta #" + data.receta.id;
                document.getElementById('modalCreator').textContent = data.receta.creador || 'Sistema';
                document.getElementById('modalDate').textContent = new Date(data.receta.fecha_creacion).toLocaleDateString();

                // Edit Button Logic
                const btnEdit = document.getElementById('btnEditReceta');
                if (data.receta.estado !== 'pendiente') {
                    btnEdit.classList.add('disabled');
                    btnEdit.classList.add('btn-secondary');
                    btnEdit.classList.remove('btn-primary');
                    btnEdit.removeAttribute('href');
                    btnEdit.innerHTML = '<i class="bi bi-lock me-2"></i> Receta en Proceso';
                } else {
                    btnEdit.classList.remove('disabled');
                    btnEdit.classList.remove('btn-secondary');
                    btnEdit.classList.add('btn-primary');
                    btnEdit.href = 'editar_receta.php?id=' + data.receta.id;
                    btnEdit.innerHTML = '<i class="bi bi-pencil me-2"></i> Editar Receta';
                }

                // Items
                const itemsList = document.getElementById('modalItemsList');
                itemsList.innerHTML = '';
                data.items.forEach(item => {
                    itemsList.innerHTML += `
                            <div class="list-group-item border-0 d-flex justify-content-between align-items-center mb-1 rounded bg-white">
                                <div>
                                    <span class="fw-bold text-dark d-block">${item.codigo}</span>
                                    <small class="text-secondary">${item.nombre}</small>
                                </div>
                                <span class="badge bg-light text-dark border rounded-pill">${item.cantidad} uds</span>
                            </div>
                        `;
                });

                // Timeline
                const timeline = document.getElementById('modalTimeline');
                timeline.innerHTML = '';

                if (data.timeline.length === 0) {
                    timeline.innerHTML = '<p class="text-muted small text-center">Sin movimientos registrados.</p>';
                } else {
                    data.timeline.forEach(event => {
                        timeline.innerHTML += `
                                <div class="d-flex mb-3 position-relative timeline-item">
                                    <div class="flex-shrink-0 me-3">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white bg-${event.color} shadow-sm" style="width: 32px; height: 32px; z-index: 2; position: relative;">
                                            <i class="bi ${event.icon} small"></i>
                                        </div>
                                        <div class="vr bg-secondary bg-opacity-25 position-absolute start-0 ms-3 top-0 h-100" style="width: 2px; left: 16px; top: 32px !important; height: calc(100% + 1rem) !important; z-index: 1;"></div>
                                    </div>
                                    <div>
                                        <p class="mb-0 fw-bold text-dark small">${event.title}</p>
                                        <p class="mb-1 text-muted small lh-sm">${event.desc}</p>
                                        <tiny class="text-uppercase fw-bold text-secondary opacity-50" style="font-size: 0.65rem;">
                                            ${new Date(event.date).toLocaleString()}
                                        </tiny>
                                    </div>
                                </div>
                             `;
                    });
                }

                // Cleanup last VR
                const vrs = timeline.querySelectorAll('.vr');
                if (vrs.length > 0) vrs[vrs.length - 1].classList.add('d-none');

                document.getElementById('modalLoading').classList.add('d-none');
                document.getElementById('modalContent').classList.remove('visually-hidden');
            })
            .catch(err => {
                console.error(err);
                alert("Error al cargar detalles");
            });
    }
</script>
<style>
    .timeline-item:last-child .vr {
        display: none !important;
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>