<?php
session_start();
require_once '../db/config.php';
require_once '../admin/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Reusing permission
require_permission('preparacion-paquetes');

// --- API: Get Package Details ---
if (isset($_GET['action']) && $_GET['action'] === 'get_details') {
    header('Content-Type: application/json');
    $id = $_GET['id'] ?? 0;
    try {
        // 1. Get Package + Recipe Info
        $stmt = $pdo->prepare("
            SELECT p.*, r.codigo_factura, r.cliente, 
                   u.nombre as repartidor_nombre,
                   (SELECT COUNT(*) FROM receta_items ri WHERE ri.receta_id = p.receta_id) as total_items
            FROM paquetes p 
            LEFT JOIN recetas r ON p.receta_id = r.id
            LEFT JOIN usuarios u ON p.repartidor_id = u.id
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        $pkg = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$pkg)
            throw new Exception("Paquete no encontrado");

        // 2. Get Items from Recipe
        $stmtItems = $pdo->prepare("
            SELECT ri.cantidad, prod.codigo, prod.nombre 
            FROM receta_items ri
            JOIN productos prod ON ri.producto_id = prod.id
            WHERE ri.receta_id = ?
        ");
        $stmtItems->execute([$pkg['receta_id']]);
        $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'pkg' => $pkg, 'items' => $items]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// --- FILTERS & SEARCH ---
$search = $_GET['search'] ?? '';
$estado_filter = $_GET['estado'] ?? '';
$order_filter = $_GET['order'] ?? 'desc'; // Default: Newest first
$date_start = $_GET['date_start'] ?? '';
$date_end = $_GET['date_end'] ?? '';
$repartidor_filter = $_GET['repartidor'] ?? ''; // New filter

$whereClause = "";
$params = [];

// Get Drivers for Filter
$stmt_drivers = $pdo->query("SELECT id, nombre FROM usuarios WHERE rol = 'repartidor' ORDER BY nombre ASC");
$drivers_list = $stmt_drivers->fetchAll(PDO::FETCH_ASSOC);


// 1. Search Logic (Tracking, Name, Invoice)
if ($search) {
    $whereClause .= " AND (p.tracking_id LIKE ? OR p.destinatario_nombre LIKE ? OR rec.codigo_factura LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// 2. Status Filter
if ($estado_filter) {
    $whereClause .= " AND p.estado = ?";
    $params[] = $estado_filter;
}

// 3. Date Range Filter
if ($date_start) {
    $whereClause .= " AND DATE(p.fecha_creacion) >= ?";
    $params[] = $date_start;
}
if ($date_end) {
    $whereClause .= " AND DATE(p.fecha_creacion) <= ?";
    $params[] = $date_end;
}

// 4. Repartidor Filter
if ($repartidor_filter) {
    $whereClause .= " AND p.repartidor_id = ?";
    $params[] = $repartidor_filter;
}


// 3. Ordering
$orderSql = "p.fecha_creacion DESC";
if ($order_filter === 'asc') {
    $orderSql = "p.fecha_creacion ASC";
}

// Fetch Packages
$sql = "
    SELECT p.*, r.nombre as repartidor_nombre, rec.codigo_factura
    FROM paquetes p
    LEFT JOIN usuarios r ON p.repartidor_id = r.id
    LEFT JOIN recetas rec ON p.receta_id = rec.id
    WHERE 1=1 $whereClause
    ORDER BY 
        CASE WHEN p.estado = 'entregado' THEN 1 ELSE 0 END ASC,
        $orderSql
    LIMIT 50
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$paquetes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Historial de Paquetes Asignados";
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <!-- Header -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
            <div>
                <a href="../admin/asignacion_paquetes.php"
                    class="text-decoration-none text-muted small mb-2 d-inline-block">
                    <i class="bi bi-arrow-left me-1"></i> Volver a Asignación
                </a>
                <h2 class="mb-0 fw-bold text-dark">
                    <i class="bi bi-clock-history text-primary me-2"></i>Historial de Paquetes
                </h2>
            </div>

            <!-- Filters Form -->
            <form class="d-flex flex-wrap gap-2 align-items-center" method="GET">
                <!-- Status Filter -->
                <select name="estado" class="form-select form-select-sm w-auto bg-white shadow-sm"
                    onchange="this.form.submit()">
                    <option value="">Estado: Todos</option>
                    <option value="pendiente" <?php echo $estado_filter === 'pendiente' ? 'selected' : ''; ?>>Pendiente
                    </option>
                    <option value="en_ruta" <?php echo $estado_filter === 'en_ruta' ? 'selected' : ''; ?>>En Ruta</option>
                    <option value="entregado" <?php echo $estado_filter === 'entregado' ? 'selected' : ''; ?>>Entregado
                    </option>
                    <option value="fallido" <?php echo $estado_filter === 'fallido' ? 'selected' : ''; ?>>Fallido</option>
                </select>

                <!-- Repartidor Filter -->
                <select name="repartidor" class="form-select form-select-sm w-auto bg-white shadow-sm"
                    onchange="this.form.submit()">
                    <option value="">Repartidor: Todos</option>
                    <?php foreach ($drivers_list as $driver): ?>
                        <option value="<?php echo $driver['id']; ?>" <?php echo $repartidor_filter == $driver['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($driver['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- Date Range -->
                <div class="input-group input-group-sm w-auto shadow-sm">
                    <span class="input-group-text bg-white">Desde</span>
                    <input type="date" name="date_start" class="form-control" value="<?php echo $date_start; ?>"
                        onchange="this.form.submit()">
                </div>
                <div class="input-group input-group-sm w-auto shadow-sm">
                    <span class="input-group-text bg-white">Hasta</span>
                    <input type="date" name="date_end" class="form-control" value="<?php echo $date_end; ?>"
                        onchange="this.form.submit()">
                </div>

                <!-- Search -->
                <div class="input-group input-group-sm w-auto shadow-sm">
                    <input class="form-control" type="search" name="search" placeholder="Buscar..."
                        value="<?php echo htmlspecialchars($search); ?>">
                    <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button>
                    <?php if ($search || $estado_filter || $order_filter !== 'desc' || $date_start || $date_end || $repartidor_filter): ?>
                        <a href="historial_paquetes.php" class="btn btn-outline-secondary" title="Limpiar Filtros"><i
                                class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Tracking</th>
                                <th>Destinatario</th>
                                <th class="text-center">Estado</th>
                                <th>Repartidor</th>
                                <th>Fecha Creación</th>
                                <th class="text-end pe-4">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($paquetes) > 0): ?>
                                <?php foreach ($paquetes as $pkg): ?>
                                    <tr onclick="verDetalles(<?php echo $pkg['id']; ?>)" style="cursor: pointer;">
                                        <td class="ps-4 fw-bold text-primary">
                                            #<?php echo htmlspecialchars($pkg['tracking_id']); ?>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark">
                                                <?php echo htmlspecialchars($pkg['destinatario_nombre']); ?>
                                            </div>
                                            <small
                                                class="text-secondary"><?php echo htmlspecialchars(substr($pkg['direccion_destino'], 0, 30)) . '...'; ?></small>
                                        </td>
                                        <td class="text-center">
                                            <?php
                                            // Badges
                                            $badges = [
                                                'pendiente' => 'bg-warning text-dark',
                                                'en_ruta' => 'bg-info text-white',
                                                'entregado' => 'bg-success',
                                                'fallido' => 'bg-danger'
                                            ];
                                            $class = $badges[$pkg['estado']] ?? 'bg-secondary';
                                            ?>
                                            <span
                                                class="badge <?php echo $class; ?> rounded-pill px-3 shadow-sm border border-light">
                                                <?php echo ucfirst(str_replace('_', ' ', $pkg['estado'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($pkg['repartidor_nombre']): ?>
                                                <div class="d-flex align-items-center">
                                                    <div class="bg-light rounded-circle p-1 me-2 text-primary">
                                                        <i class="bi bi-person-fill"></i>
                                                    </div>
                                                    <span
                                                        class="small fw-semibold"><?php echo htmlspecialchars($pkg['repartidor_nombre']); ?></span>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted small fst-italic">Sin asignar</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span
                                                    class="fw-semibold text-dark"><?php echo date('d/m/Y', strtotime($pkg['fecha_creacion'])); ?></span>
                                                <small
                                                    class="text-muted"><?php echo date('H:i', strtotime($pkg['fecha_creacion'])); ?></small>
                                            </div>
                                        </td>
                                        <td class="text-end pe-4">
                                            <button class="btn btn-sm btn-light border text-secondary hover-shadow"
                                                title="Imprimir Etiqueta" onclick="event.stopPropagation()">
                                                <i class="bi bi-printer-fill"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="text-muted opacity-50 mb-2">
                                            <i class="bi bi-inbox-fill display-4"></i>
                                        </div>
                                        <h6 class="text-muted fw-bold">No se encontraron paquetes</h6>
                                        <p class="small text-secondary">Intenta cambiar los filtros de búsqueda.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Footer Info -->
            <div class="card-footer bg-light text-muted small text-center py-2">
                Mostrando los últimos 50 registros
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

<!-- PREMIUM MODERN MODAL -->
<style>
    /* Premium Modal Styles */
    .modal-premium .modal-content {
        border: none;
        border-radius: 16px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
        overflow: hidden;
    }

    .modal-hero {
        background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
        padding: 2rem;
        color: white;
        position: relative;
    }

    .modal-hero::after {
        content: '';
        position: absolute;
        bottom: -20px;
        left: 0;
        right: 0;
        height: 40px;
        background: white;
        border-top-left-radius: 20px;
        border-top-right-radius: 20px;
    }

    .info-card {
        background: #f8fafc;
        border-radius: 12px;
        padding: 1.25rem;
        border: 1px solid #e2e8f0;
        transition: all 0.2s;
    }

    .info-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }

    .info-label {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        font-weight: 600;
        margin-bottom: 0.25rem;
        display: block;
    }

    .info-value {
        font-size: 0.95rem;
        color: #1e293b;
        font-weight: 500;
        word-break: break-word;
    }

    .status-badge-lg {
        padding: 0.5rem 1rem;
        border-radius: 9999px;
        font-weight: 700;
        font-size: 0.85rem;
        letter-spacing: 0.025em;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }
</style>

<div class="modal fade" id="modalDetallePaquete" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-premium">
        <div class="modal-content">
            <div id="modalLoading" class="text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
            </div>

            <div id="modalContent" style="display:none;">
                <!-- Hero Header -->
                <div class="modal-hero">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3"
                        data-bs-dismiss="modal"></button>
                    <div class="d-flex justify-content-between align-items-start position-relative z-index-1">
                        <div>
                            <div class="opacity-75 small fw-bold mb-1">TRACKING NUMBER</div>
                            <h2 class="fw-black mb-2 tracking-wide" id="mTracking" style="font-family: monospace;">
                                #PKG-0000</h2>
                            <div class="d-flex align-items-center gap-3 opacity-90">
                                <span><i class="bi bi-receipt me-1"></i> <span id="mFactura">REC-000</span></span>
                                <span><i class="bi bi-person me-1"></i> <span id="mCliente">Cliente Demo</span></span>
                            </div>
                        </div>
                        <span class="status-badge-lg bg-white text-primary" id="mEstado">PENDIENTE</span>
                    </div>
                </div>

                <div class="modal-body p-4 pt-4">
                    <!-- Date & Driver Row -->
                    <div class="d-flex justify-content-between align-items-end mb-4 px-2">
                        <div>
                            <span class="text-muted small">Repartidor Asignado</span>
                            <div class="d-flex align-items-center mt-1">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-2 me-2">
                                    <i class="bi bi-person-fill"></i>
                                </div>
                                <span class="fw-bold fs-6" id="mRepartidor">Sin Asignar</span>
                            </div>
                        </div>
                        <div class="text-end">
                            <small class="text-muted d-block">Fecha de Creación</small>
                            <span class="fw-bold text-dark" id="mFecha">-</span>
                        </div>
                    </div>

                    <div class="row g-4">
                        <!-- Left Col: Shipping Info -->
                        <div class="col-lg-7">
                            <h6 class="fw-bold text-dark mb-3 ps-1"><i
                                    class="bi bi-geo-alt-fill text-primary me-2"></i>Información de Entrega</h6>

                            <div class="info-card mb-3">
                                <span class="info-label">Destinatario</span>
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="info-value fs-6" id="mDestinatario">Nombre Apellido</div>
                                    <div class="d-flex gap-2">
                                        <a href="#" id="mTelefonoLink"
                                            class="btn btn-sm btn-light border text-primary rounded-circle"
                                            title="Llamar"><i class="bi bi-telephone-fill"></i></a>
                                    </div>
                                </div>

                                <span class="info-label mt-3">Email</span>
                                <div class="info-value" id="mEmail">correo@ejemplo.com</div>
                            </div>

                            <div class="info-card">
                                <span class="info-label">Dirección de Entrega</span>
                                <div class="info-value mb-2" id="mDireccion">Calle Falsa 123</div>
                                <a href="#" target="_blank" id="mMapaBtn"
                                    class="btn btn-sm btn-outline-primary rounded-pill w-100 mt-2">
                                    <i class="bi bi-map-fill me-1"></i> Abrir en Google Maps
                                </a>
                            </div>
                        </div>

                        <!-- Right Col: Package Content -->
                        <div class="col-lg-5">
                            <h6 class="fw-bold text-dark mb-3 ps-1"><i
                                    class="bi bi-box-seam-fill text-primary me-2"></i>Contenido</h6>

                            <div class="info-card h-100">
                                <span class="info-label">Descripción General</span>
                                <div class="p-2 bg-white rounded border mb-3 text-secondary small" id="mDescripcion">
                                    <em>Sin descripción</em>
                                </div>

                                <span class="info-label mb-2">Items Detallados</span>
                                <div class="table-responsive rounded border bg-white" style="max-height: 150px;">
                                    <table class="table table-sm table-borderless mb-0 small">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-3">Producto</th>
                                                <th class="text-end pe-3">Cant.</th>
                                            </tr>
                                        </thead>
                                        <tbody id="mItemsList">
                                            <!-- Items populated by JS -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Action -->
                    <div class="d-grid mt-4 pt-2">
                        <button type="button" class="btn btn-light text-muted rounded-pill py-2"
                            data-bs-dismiss="modal">Cerrar Detalle</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function verDetalles(id) {
        const modal = new bootstrap.Modal(document.getElementById('modalDetallePaquete'));
        modal.show();

        document.getElementById('modalLoading').style.display = 'block';
        document.getElementById('modalContent').style.display = 'none';

        fetch(`?action=get_details&id=${id}`)
            .then(res => res.json())
            .then(data => {
                if (!data.success) throw new Error(data.message);

                const p = data.pkg;

                // Fill Header
                document.getElementById('mTracking').textContent = '#' + p.tracking_id;
                document.getElementById('mFactura').textContent = p.codigo_factura || 'N/A';
                document.getElementById('mCliente').textContent = p.cliente || 'N/A';

                // Status Badge
                const badge = document.getElementById('mEstado');
                badge.textContent = p.estado.toUpperCase();
                badge.className = 'status-badge-lg ' +
                    (p.estado === 'entregado' ? 'bg-white text-success' :
                        (p.estado === 'en_ruta' ? 'bg-white text-info' :
                            (p.estado === 'fallido' ? 'bg-white text-danger' : 'bg-white text-warning')));

                // Fill Body
                document.getElementById('mDestinatario').textContent = p.destinatario_nombre;
                document.getElementById('mDireccion').textContent = p.direccion_destino;
                document.getElementById('mRepartidor').textContent = p.repartidor_nombre || 'Sin Asignar';
                document.getElementById('mFecha').textContent = new Date(p.fecha_creacion).toLocaleDateString() + ' ' + new Date(p.fecha_creacion).toLocaleTimeString();

                // Fill New Fields
                const telLink = document.getElementById('mTelefonoLink');
                if (p.telefono_destinatario) {
                    telLink.href = 'tel:' + p.telefono_destinatario;
                    telLink.classList.remove('disabled', 'opacity-50');
                } else {
                    telLink.href = '#';
                    telLink.classList.add('disabled', 'opacity-50');
                }

                const emailEl = document.getElementById('mEmail');
                emailEl.textContent = p.email_destinatario || 'No registrado';
                if (!p.email_destinatario) emailEl.classList.add('text-muted', 'fst-italic');
                else emailEl.classList.remove('text-muted', 'fst-italic');


                const descEl = document.getElementById('mDescripcion');
                descEl.textContent = p.descripcion || 'Sin descripción';
                if (!p.descripcion) descEl.innerHTML = '<em>Sin descripción</em>';

                // Map Button
                const mapBtn = document.getElementById('mMapaBtn');
                if (p.lat_destino && p.lon_destino && p.lat_destino != 0) {
                    mapBtn.href = `https://www.google.com/maps/dir/?api=1&destination=${p.lat_destino},${p.lon_destino}`;
                    mapBtn.classList.remove('disabled');
                    mapBtn.innerHTML = '<i class="bi bi-map-fill me-1"></i> Abrir en Google Maps';
                } else {
                    mapBtn.removeAttribute('href');
                    mapBtn.classList.add('disabled');
                    mapBtn.innerHTML = '<i class="bi bi-slash-circle me-1"></i> Sin Coordenadas';
                }

                // Fill Items
                const tbody = document.getElementById('mItemsList');
                tbody.innerHTML = '';
                if (data.items.length > 0) {
                    data.items.forEach(i => {
                        tbody.innerHTML += `
                        <tr>
                            <td class="ps-3">
                                <div class="fw-bold text-dark">${i.nombre}</div>
                                <small class="text-muted font-monospace">${i.codigo}</small>
                            </td>
                            <td class="text-end pe-3 fw-bold align-middle">${i.cantidad}</td>
                        </tr>
                    `;
                    });
                } else {
                    tbody.innerHTML = '<tr><td colspan="2" class="text-center py-3 small text-muted">Sin items asociados</td></tr>';
                }

                document.getElementById('modalLoading').style.display = 'none';
                document.getElementById('modalContent').style.display = 'block';
            })
            .catch(err => {
                alert('Error: ' + err.message);
                modal.hide();
            });
    }
</script>

</html>