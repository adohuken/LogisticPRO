<?php
session_start();
require_once '../db/config.php';
require_once 'includes/functions.php';
require_permission('paquetes', 'ver');

// Manejo de acciones (eliminar)
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    if (check_permission('paquetes', 'eliminar')) {
        $stmt = $pdo->prepare("DELETE FROM paquetes WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        header("Location: paquetes.php?msg=deleted");
        exit;
    }
}

// Actualización rápida de estado (Etiquetas Interactivas)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status' && check_permission('paquetes', 'editar')) {
        $id = $_POST['id'];
        $new_status = $_POST['status'];

        $stmt = $pdo->prepare("UPDATE paquetes SET estado = ? WHERE id = ?");
        if ($stmt->execute([$new_status, $id])) {
            header("Location: paquetes.php?msg=updated");
            exit;
        }
    }

    // Asignación rápida de repartidor
    if ($_POST['action'] === 'assign_repartidor' && check_permission('paquetes', 'editar')) {
        $id = $_POST['id'];
        $repartidor_id = !empty($_POST['repartidor_id']) ? $_POST['repartidor_id'] : null;

        $stmt = $pdo->prepare("UPDATE paquetes SET repartidor_id = ? WHERE id = ?");
        if ($stmt->execute([$repartidor_id, $id])) {
            header("Location: paquetes.php?msg=assigned");
            exit;
        }
    }
}

// Obtener lista de repartidores para el dropdown
$stmt_repartidores = $pdo->query("SELECT id, nombre FROM usuarios WHERE rol = 'repartidor' ORDER BY nombre ASC");
$repartidores = $stmt_repartidores->fetchAll(PDO::FETCH_ASSOC);

// Filtros
$estado_filter = isset($_GET['estado']) ? $_GET['estado'] : '';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

$sql = "SELECT p.*, u.nombre as repartidor_nombre
FROM paquetes p
LEFT JOIN usuarios u ON p.repartidor_id = u.id";

$conditions = [];
$params = [];

// Si es repartidor, filtrar solo sus paquetes asignados
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'repartidor') {
    $conditions[] = "p.repartidor_id = :repartidor_id";
    $params['repartidor_id'] = $_SESSION['user_id'];
}

if ($estado_filter) {
    if ($estado_filter === 'activos') {
        $conditions[] = "p.estado IN ('pendiente', 'en_ruta')";
    } else {
        $conditions[] = "p.estado = :estado";
        $params['estado'] = $estado_filter;
    }
}

if ($search_query) {
    $conditions[] = "(p.tracking_id LIKE :search OR p.destinatario_nombre LIKE :search OR p.direccion_destino LIKE :search)";
    $params['search'] = "%$search_query%";
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY CASE WHEN p.estado = 'entregado' THEN 1 ELSE 0 END ASC, p.fecha_creacion DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$paquetes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate Stats (Global or Filtered)
// Note: Ideally, stats should be calculated on the full dataset before filtering, 
// but for now we'll show stats based on current view or fetch global stats separately.
// Let's fetch global stats for the cards to be always useful.
$cancel_stmt = $pdo->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN estado = 'entregado' THEN 1 ELSE 0 END) as entregados,
    SUM(CASE WHEN estado IN ('pendiente', 'en_ruta') THEN 1 ELSE 0 END) as pendientes,
    SUM(CASE WHEN estado = 'cancelado' THEN 1 ELSE 0 END) as cancelados
FROM paquetes" . (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'repartidor' ? " WHERE repartidor_id = " . $_SESSION['user_id'] : ""));
$stats = $cancel_stmt->fetch(PDO::FETCH_ASSOC);

?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<div class="container-fluid py-4">
    <!-- Header & Title -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1" style="color: var(--text-primary);">Gestión de Paquetes</h2>
            <p class="text-muted mb-0">Administra y rastrea todos los envíos</p>
        </div>
        <?php if (check_permission('paquetes', 'crear')): ?>
            <a href="nuevo_paquete.php" class="btn btn-primary shadow-lg d-flex align-items-center gap-2 px-4 py-2">
                <i class="bi bi-plus-lg"></i>
                <span class="d-none d-md-inline">Nuevo Envío</span>
            </a>
        <?php endif; ?>
    </div>

    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <a href="paquetes.php" class="text-decoration-none">
                <div class="card solid-card h-100 p-3 <?php echo $estado_filter == '' ? 'border border-2 border-primary' : ''; ?>"
                    style="transition: transform 0.2s;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-box" style="background: rgba(67, 24, 255, 0.1); color: #4318FF;">
                            <i class="bi bi-box-seam"></i>
                        </div>
                        <div>
                            <h6 class="text-secondary small fw-bold mb-0 text-uppercase"
                                style="letter-spacing: 0.5px; opacity: 0.7;">Total Paquetes</h6>
                            <h3 class="fw-bold mb-0 text-primary"><?php echo $stats['total']; ?></h3>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="?estado=entregado" class="text-decoration-none">
                <div class="card solid-card h-100 p-3 <?php echo $estado_filter == 'entregado' ? 'border border-2 border-success' : ''; ?>"
                    style="transition: transform 0.2s;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-box" style="background: rgba(5, 205, 153, 0.1); color: #05CD99;">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <div>
                            <h6 class="text-secondary small fw-bold mb-0 text-uppercase"
                                style="letter-spacing: 0.5px; opacity: 0.7;">Entregados</h6>
                            <h3 class="fw-bold mb-0 text-primary"><?php echo $stats['entregados']; ?></h3>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="?estado=activos" class="text-decoration-none">
                <div class="card solid-card h-100 p-3 <?php echo ($estado_filter == 'activos' || $estado_filter == 'pendiente') ? 'border border-2 border-warning' : ''; ?>"
                    style="transition: transform 0.2s;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-box" style="background: rgba(255, 181, 71, 0.1); color: #FFB547;">
                            <i class="bi bi-clock"></i>
                        </div>
                        <div>
                            <h6 class="text-secondary small fw-bold mb-0 text-uppercase"
                                style="letter-spacing: 0.5px; opacity: 0.7;">Pendientes</h6>
                            <h3 class="fw-bold mb-0 text-primary"><?php echo $stats['pendientes']; ?></h3>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="?estado=cancelado" class="text-decoration-none">
                <div class="card solid-card h-100 p-3 <?php echo $estado_filter == 'cancelado' ? 'border border-2 border-danger' : ''; ?>"
                    style="transition: transform 0.2s;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-box" style="background: rgba(238, 93, 80, 0.1); color: #EE5D50;">
                            <i class="bi bi-x-circle"></i>
                        </div>
                        <div>
                            <h6 class="text-secondary small fw-bold mb-0 text-uppercase"
                                style="letter-spacing: 0.5px; opacity: 0.7;">Cancelados</h6>
                            <h3 class="fw-bold mb-0 text-primary"><?php echo $stats['cancelados']; ?></h3>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Filters & Toolbar -->
    <div class="card glass-card border-0 mb-4">
        <div class="card-body p-3">
            <form method="GET" class="row g-3 align-items-center">
                <div class="col-md-6 col-lg-8">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 text-muted"><i
                                class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control border-start-0 ps-0"
                            placeholder="Buscar por tracking, destinatario o dirección..."
                            value="<?php echo htmlspecialchars($search_query); ?>">
                    </div>
                </div>
                <div class="col-md-4 col-lg-3">
                    <select name="estado" class="form-select" onchange="this.form.submit()">
                        <option value="">📦 Todos los Estados</option>
                        <option value="pendiente" <?php echo $estado_filter == 'pendiente' ? 'selected' : ''; ?>>⏳
                            Pendiente</option>
                        <option value="en_ruta" <?php echo $estado_filter == 'en_ruta' ? 'selected' : ''; ?>>🚚 En Ruta
                        </option>
                        <option value="entregado" <?php echo $estado_filter == 'entregado' ? 'selected' : ''; ?>>✅
                            Entregado</option>
                        <option value="cancelado" <?php echo $estado_filter == 'cancelado' ? 'selected' : ''; ?>>❌
                            Cancelado</option>
                    </select>
                </div>
                <div class="col-md-2 col-lg-1 d-grid">
                    <button type="submit" class="btn btn-outline-primary"><i class="bi bi-arrow-right"></i></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card glass-card border-0 shadow-lg">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr class="text-secondary text-uppercase" style="font-size: 0.75rem;">
                            <th class="ps-4 py-3">Tracking</th>
                            <th class="py-3">Destinatario</th>
                            <th class="py-3">Repartidor</th>
                            <th class="py-3">Estado</th>
                            <th class="py-3">Fecha</th>
                            <th class="py-3 text-end pe-4">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($paquetes) > 0): ?>
                            <?php foreach ($paquetes as $pkg): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="rounded-circle bg-primary bg-opacity-10 p-2 d-flex align-items-center justify-content-center"
                                                style="width: 40px; height: 40px;">
                                                <i class="bi bi-box-seam text-primary"></i>
                                            </div>
                                            <div>
                                                <span
                                                    class="d-block fw-bold text-primary"><?php echo htmlspecialchars($pkg['tracking_id']); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="fw-bold"
                                                style="color: var(--text-primary);"><?php echo htmlspecialchars($pkg['destinatario_nombre']); ?></span>
                                            <small
                                                class="text-muted"><?php echo htmlspecialchars($pkg['direccion_destino']); ?></small>
                                        </div>
                                    </td>
                                    <td>

                                        <?php if (check_permission('paquetes', 'editar')): ?>
                                            <form method="POST">
                                                <input type="hidden" name="action" value="assign_repartidor">
                                                <input type="hidden" name="id" value="<?php echo $pkg['id']; ?>">
                                                <select name="repartidor_id"
                                                    class="form-select form-select-sm border-0 py-1 ps-3 pe-4 rounded-pill w-auto d-inline-block"
                                                    style="cursor: pointer; font-weight: 500; background-color: <?php echo $pkg['repartidor_id'] ? 'rgba(67, 24, 255, 0.1)' : 'rgba(163, 174, 208, 0.1)'; ?>; color: <?php echo $pkg['repartidor_id'] ? '#4318FF' : '#A3AED0'; ?>; box-shadow: none;"
                                                    onchange="this.form.submit()">
                                                    <option value="" class="text-muted">👤 Sin asignar</option>
                                                    <?php foreach ($repartidores as $rep): ?>
                                                        <option value="<?php echo $rep['id']; ?>" <?php echo $pkg['repartidor_id'] == $rep['id'] ? 'selected' : ''; ?>>
                                                            🛵 <?php echo htmlspecialchars($rep['nombre']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </form>
                                        <?php else: ?>
                                            <?php if ($pkg['repartidor_nombre']): ?>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="bg-gradient bg-primary text-white rounded-circle d-flex align-items-center justify-content-center"
                                                        style="width: 30px; height: 30px; font-size: 0.8rem;">
                                                        <?php echo strtoupper(substr($pkg['repartidor_nombre'], 0, 1)); ?>
                                                    </div>
                                                    <span
                                                        class="small fw-medium"><?php echo htmlspecialchars($pkg['repartidor_nombre']); ?></span>
                                                </div>
                                            <?php else: ?>
                                                <span
                                                    class="badge bg-secondary bg-opacity-10 text-secondary fw-normal px-3 py-2 rounded-pill">
                                                    <i class="bi bi-person-slash me-1"></i> Sin asignar
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $badge_class = 'bg-secondary';
                                        $icon = 'bi-circle';
                                        if ($pkg['estado'] == 'entregado') {
                                            $badge_class = 'bg-success bg-opacity-10 text-success';
                                            $icon = 'bi-check-circle-fill';
                                        } elseif ($pkg['estado'] == 'en_ruta') {
                                            $badge_class = 'bg-info bg-opacity-10 text-info';
                                            $icon = 'bi-truck';
                                        } elseif ($pkg['estado'] == 'pendiente') {
                                            $badge_class = 'bg-warning bg-opacity-10 text-warning';
                                            $icon = 'bi-clock';
                                        } elseif ($pkg['estado'] == 'cancelado') {
                                            $badge_class = 'bg-danger bg-opacity-10 text-danger';
                                            $icon = 'bi-x-circle';
                                        }
                                        ?>

                                        <span class="badge <?php echo $badge_class; ?> px-3 py-2 rounded-pill border-0">
                                            <i class="bi <?php echo $icon; ?> me-1"></i> <?php echo ucfirst($pkg['estado']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span
                                            class="text-muted small fw-medium"><?php echo date('d M, Y', strtotime($pkg['fecha_creacion'])); ?></span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group">

                                            <?php if (check_permission('paquetes', 'editar')): ?>
                                                <a href="editar_paquete.php?id=<?php echo $pkg['id']; ?>"
                                                    class="btn btn-sm btn-link text-muted hover-warning" title="Editar">
                                                    <i class="bi bi-pencil-square fs-6"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if (check_permission('paquetes', 'eliminar')): ?>
                                                <a href="paquetes.php?action=delete&id=<?php echo $pkg['id']; ?>"
                                                    onclick="return confirm('¿Eliminar paquete?');"
                                                    class="btn btn-sm btn-link text-muted hover-danger" title="Eliminar">
                                                    <i class="bi bi-trash3 fs-6"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <div class="py-4 opacity-50">
                                        <i class="bi bi-inbox fs-1 mb-3 d-block"></i>
                                        <h5>No se encontraron resultados</h5>
                                        <p class="small text-muted">Intenta ajustar tu búsqueda o crea un nuevo paquete</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>