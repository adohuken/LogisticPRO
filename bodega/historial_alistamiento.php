<?php
session_start();
require_once '../admin/includes/functions.php';

// Verificación de permisos
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

require_permission('historial-alistamiento');

// API Endpoint for Items (Must be before any HTML)
if (isset($_GET['action']) && $_GET['action'] == 'get_items') {
    header('Content-Type: application/json');
    $id = $_GET['id'] ?? 0;
    try {
        $stmt = $pdo->prepare("SELECT ri.*, p.nombre, p.codigo FROM receta_items ri JOIN productos p ON ri.producto_id = p.id WHERE ri.receta_id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'items' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Filtros
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-d', strtotime('-30 days'));
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');
$search = $_GET['search'] ?? '';

// Construcción de la consulta
$sql = "
    SELECT 
        r.id as receta_id,
        r.codigo_factura,
        r.cliente,
        r.fecha_alistamiento,
        u_alist.nombre as alistado_por,
        p.tracking_id,
        p.estado as estado_paquete,
        p.fecha_entrega,
        p.nombre_recibe,
        u_repar.nombre as repartidor_nombre
    FROM recetas r
    LEFT JOIN usuarios u_alist ON r.usuario_alistamiento = u_alist.id
    LEFT JOIN paquetes p ON p.receta_id = r.id
    LEFT JOIN usuarios u_repar ON p.repartidor_id = u_repar.id
    WHERE r.estado IN ('alistado', 'asignado', 'retirado', 'entregado')
    AND DATE(r.fecha_alistamiento) BETWEEN ? AND ?
";

$params = [$fecha_inicio, $fecha_fin];

if ($search) {
    $sql .= " AND (r.codigo_factura LIKE ? OR r.cliente LIKE ? OR p.tracking_id LIKE ?)";
    $term = "%$search%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

$sql .= " ORDER BY r.fecha_alistamiento DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$historial = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Función auxiliar para estado
function getPackageStatusBadge($status)
{
    return match ($status) {
        'pendiente' => '<span class="badge bg-warning text-dark">Pendiente</span>',
        'listo' => '<span class="badge bg-info">Listo para Despacho</span>',
        'asignado' => '<span class="badge bg-primary">Asignado</span>',
        'retirado' => '<span class="badge bg-secondary">En Ruta (Retirado)</span>',
        'en_ruta' => '<span class="badge bg-secondary">En Ruta</span>',
        'entregado' => '<span class="badge bg-success">Entregado</span>',
        default => '<span class="badge bg-light text-dark">Sin Paquete</span>'
    };
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Alistamiento | Bodega</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/modern.css">
</head>

<body class="bg-light">

    <?php include 'includes/navbar.php'; ?>

    <div class="main-content">
        <div class="container-fluid">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-dark mb-1">
                        <i class="bi bi-clock-history text-primary me-2"></i>Historial de Alistamiento
                    </h2>
                    <p class="text-secondary mb-0">Registro completo de recetas procesadas, alistamiento y entregas.</p>
                </div>
            </div>

            <!-- Filtros -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label fw-bold small text-muted">Fecha Inicio</label>
                            <input type="date" name="fecha_inicio" class="form-control"
                                value="<?php echo $fecha_inicio; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold small text-muted">Fecha Fin</label>
                            <input type="date" name="fecha_fin" class="form-control" value="<?php echo $fecha_fin; ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small text-muted">Buscar</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" class="form-control"
                                    placeholder="Factura, Cliente, Tracking..."
                                    value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100 fw-bold">
                                <i class="bi bi-filter me-2"></i>Filtrar
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabla -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Receta / Factura</th>
                                    <th>Alistamiento Info</th>
                                    <th>Paquete / Estado</th>
                                    <th>Entrega</th>
                                    <th class="text-end pe-4">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($historial)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            <i class="bi bi-inbox fs-1 d-block mb-3 opacity-25"></i>
                                            No se encontraron registros en este periodo.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($historial as $row): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="fw-bold text-dark">
                                                    <?php echo htmlspecialchars($row['cliente']); ?>
                                                </div>
                                                <small class="text-primary font-monospace">
                                                    <i class="bi bi-receipt me-1"></i>
                                                    <?php echo htmlspecialchars($row['codigo_factura']); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column">
                                                    <small class="text-muted"><i class="bi bi-calendar3 me-1"></i>
                                                        <?php echo date('d M Y, H:i', strtotime($row['fecha_alistamiento'])); ?>
                                                    </small>
                                                    <span class="badge bg-light text-dark border mt-1 w-auto align-self-start">
                                                        <i class="bi bi-person me-1"></i>
                                                        <?php echo htmlspecialchars($row['alistado_por'] ?? 'Sistema'); ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($row['tracking_id']): ?>
                                                    <div class="mb-1 fw-bold font-monospace">
                                                        <?php echo htmlspecialchars($row['tracking_id']); ?>
                                                    </div>
                                                    <?php echo getPackageStatusBadge($row['estado_paquete']); ?>
                                                    <?php if ($row['repartidor_nombre']): ?>
                                                        <div class="small text-muted mt-1">
                                                            <i class="bi bi-truck me-1"></i>
                                                            <?php echo htmlspecialchars($row['repartidor_nombre']); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted small fst-italic">No asignado aún</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($row['estado_paquete'] === 'entregado'): ?>
                                                    <div class="text-success fw-bold small"><i
                                                            class="bi bi-check-circle-fill me-1"></i>Entregado</div>
                                                    <div class="small text-muted">
                                                        <?php echo $row['fecha_entrega'] ? date('d M, H:i', strtotime($row['fecha_entrega'])) : '-'; ?>
                                                    </div>
                                                    <?php if ($row['nombre_recibe']): ?>
                                                        <small class="text-secondary d-block mt-1">
                                                            Recibió: <strong>
                                                                <?php echo htmlspecialchars($row['nombre_recibe']); ?>
                                                            </strong>
                                                        </small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted small">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end pe-4">
                                                <button class="btn btn-sm btn-outline-secondary"
                                                    onclick="verItems(<?php echo $row['receta_id']; ?>, '<?php echo $row['codigo_factura']; ?>')">
                                                    <i class="bi bi-list-check me-1"></i>Items
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Paginación placeholder si se necesita -->
                <div class="card-footer bg-transparent border-top-0 py-3">
                    <small class="text-muted">Mostrando
                        <?php echo count($historial); ?> registros
                    </small>
                </div>
            </div>

        </div>
    </div>

    <!-- Modal Items -->
    <div class="modal fade" id="itemsModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Items de Receta <span id="modalFactura" class="fw-bold"></span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <div id="itemsList" class="list-group list-group-flush"></div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function verItems(id, codigo) {
            document.getElementById('modalFactura').textContent = codigo;
            const list = document.getElementById('itemsList');
            list.innerHTML = '<div class="text-center p-4"><div class="spinner-border text-primary"></div></div>';

            new bootstrap.Modal(document.getElementById('itemsModal')).show();

            // Reutilizamos la lógica de alistamiento.php para obtener items, 
            // pero como alistamiento.php maneja su propio endpoint ?action=get_items, 
            // podemos llamar a alistamiento.php con ese parametro o crear uno aqui.
            // Para simplicidad, llamaremos a alistamiento.php (asumiendo que devuelve JSON)
            // O mejor hacer un endpoint en este mismo archivo.

            fetch('?action=get_items&id=' + id)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        let html = '';
                        data.items.forEach(item => {
                            html += `
                                <div class="list-group-item p-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-bold text-dark">${item.nombre}</div>
                                            <small class="text-muted">SKU: ${item.codigo}</small>
                                        </div>
                                        <span class="badge bg-primary rounded-pill">${item.cantidad}</span>
                                    </div>
                                </div>
                            `;
                        });
                        list.innerHTML = html;
                    } else {
                        list.innerHTML = '<div class="p-3 text-danger">Error: ' + data.message + '</div>';
                    }
                })
                .catch(err => {
                    list.innerHTML = '<div class="p-3 text-danger">Error de conexión</div>';
                });
        }
    </script>
</body>

</html>