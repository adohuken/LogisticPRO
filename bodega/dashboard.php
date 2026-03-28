<?php
session_start();
require_once '../db/config.php';

require_once '../admin/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

require_permission('bodega');

// Obtener estadísticas
$bodega_id = $_SESSION['user_id'];
$today = date('Y-m-d');

// Paquetes pendientes de despacho (asignados a repartidores pero no despachados)
$stmt = $pdo->query("SELECT COUNT(*) FROM paquetes WHERE estado = 'pendiente' AND repartidor_id IS NOT NULL");
$pendientes_despacho = $stmt->fetchColumn();

// Paquetes despachados hoy
$stmt = $pdo->prepare("SELECT COUNT(*) FROM paquetes WHERE bodega_id = ? AND DATE(fecha_despacho) = ?");
$stmt->execute([$bodega_id, $today]);
$despachados_hoy = $stmt->fetchColumn();

// Total en ruta
$stmt = $pdo->query("SELECT COUNT(*) FROM paquetes WHERE estado = 'en_ruta'");
$en_ruta = $stmt->fetchColumn();

?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/navbar.php'; ?>

<!-- Main Content -->
<div class="main-content">
    <div class="container-fluid p-4">
        <!-- Welcome Section -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark">Hola, <?php echo explode(' ', $_SESSION['user_name'])[0]; ?> 📦</h2>
                <p class="text-secondary mb-0">Panel de control de bodega</p>
            </div>
            <div class="d-none d-md-block">
                <span class="badge bg-primary fs-6 px-3 py-2 rounded-pill"><?php echo date('d M, Y'); ?></span>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card glass-card border-0 shadow-sm h-100">
                    <div class="card-body p-4 text-center">
                        <div class="icon-box bg-warning bg-opacity-10 text-warning rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center"
                            style="width: 64px; height: 64px;">
                            <i class="bi bi-box-seam fs-2"></i>
                        </div>
                        <h3 class="fw-bold text-dark mb-0"><?php echo $pendientes_despacho; ?></h3>
                        <span class="text-muted small fw-semibold">Pendientes de Despacho</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card glass-card border-0 shadow-sm h-100">
                    <div class="card-body p-4 text-center">
                        <div class="icon-box bg-success bg-opacity-10 text-success rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center"
                            style="width: 64px; height: 64px;">
                            <i class="bi bi-check-lg fs-2"></i>
                        </div>
                        <h3 class="fw-bold text-dark mb-0"><?php echo $despachados_hoy; ?></h3>
                        <span class="text-muted small fw-semibold">Despachados Hoy</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card glass-card border-0 shadow-sm h-100">
                    <div class="card-body p-4 text-center">
                        <div class="icon-box bg-info bg-opacity-10 text-info rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center"
                            style="width: 64px; height: 64px;">
                            <i class="bi bi-truck fs-2"></i>
                        </div>
                        <h3 class="fw-bold text-dark mb-0"><?php echo $en_ruta; ?></h3>
                        <span class="text-muted small fw-semibold">En Ruta General</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Action -->
        <div class="d-grid gap-3">
            <a href="despacho.php" class="btn btn-primary btn-lg py-3 shadow-sm">
                <div class="d-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-box-seam"></i>
                    <span>Ir a Despacho</span>
                </div>
            </a>

            <?php if ($pendientes_despacho == 0): ?>
                <div class="alert alert-success border-0 bg-success bg-opacity-10 text-success d-flex align-items-center"
                    role="alert">
                    <i class="bi bi-check-circle-fill me-2 fs-4"></i>
                    <div>
                        <strong>¡Todo al día!</strong> No hay paquetes pendientes de despacho.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>