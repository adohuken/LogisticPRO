<?php
/**
 * Dashboard del Repartidor - V5 (Data Hub)
 * 
 * Concept: Command Center
 * - NO MAP (Map moved to ruta.php)
 * - Highlights: Stats, Current Task, Quick Actions
 */
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once '../admin/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

require_permission('dashboard');
$role_check_path = 'repartidor/dashboard.php';

$driver_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// 1. DATA: Current & Pending
$stmt = $pdo->prepare("
    SELECT * FROM paquetes 
    WHERE repartidor_id = ? 
    AND estado IN ('en_ruta', 'pendiente', 'asignado') 
    ORDER BY fecha_creacion ASC 
    LIMIT 50
");
$stmt->execute([$driver_id]);
$all_pkgs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$en_ruta = [];
$por_retirar = [];

foreach ($all_pkgs as $pkg) {
    if ($pkg['estado'] == 'en_ruta') {
        $en_ruta[] = $pkg;
    } else {
        $por_retirar[] = $pkg;
    }
}

// 2. DATA: Stats Today
// Entregados Hoy
$stmtDelivered = $pdo->prepare("SELECT COUNT(*) FROM paquetes WHERE repartidor_id = ? AND estado = 'entregado' AND DATE(fecha_actualizacion) = CURDATE()");
$stmtDelivered->execute([$driver_id]);
$cnt_delivered = $stmtDelivered->fetchColumn();

// Fallidos/Devueltos Hoy (Opcional)
$stmtFailed = $pdo->prepare("SELECT COUNT(*) FROM paquetes WHERE repartidor_id = ? AND estado IN ('fallido', 'devuelto') AND DATE(fecha_actualizacion) = CURDATE()");
$stmtFailed->execute([$driver_id]);
$cnt_failed = $stmtFailed->fetchColumn();

// Pendientes Total
$cnt_pending = count($all_pkgs);

?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/navbar.php'; ?>

<style>
    body {
        background-color: #f7f9fc;
    }

    .hub-header {
        background: white;
        padding-bottom: 20px;
        border-bottom: 1px solid #eef0f2;
    }

    /* KPI CARDS */
    .kpi-card {
        background: white;
        border-radius: 12px;
        border: 1px solid #edf2f7;
        padding: 15px;
        text-align: center;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
    }

    .kpi-num {
        font-size: 1.8rem;
        font-weight: 800;
        color: #2d3748;
        line-height: 1;
        margin-bottom: 5px;
    }

    .kpi-label {
        font-size: 0.75rem;
        color: #718096;
        text-transform: uppercase;
        font-weight: 600;
    }

    /* CURRENT TASK CARD */
    .task-card-active {
        background: linear-gradient(135deg, #4318FF 0%, #2B36C8 100%);
        color: white;
        border-radius: 20px;
        padding: 25px;
        box-shadow: 0 10px 25px rgba(67, 24, 255, 0.25);
        position: relative;
        overflow: hidden;
    }

    .task-badge {
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(5px);
        padding: 5px 12px;
        border-radius: 30px;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.5px;
    }

    .task-icon-bg {
        position: absolute;
        right: -20px;
        bottom: -20px;
        font-size: 8rem;
        opacity: 0.1;
        color: white;
    }

    /* SHORTCUTS */
    .shortcut-btn {
        background: white;
        border: none;
        border-radius: 12px;
        padding: 10px;
        width: 100%;
        text-align: center;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.03);
        transition: transform 0.2s;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
    }

    .shortcut-btn:active {
        transform: scale(0.97);
    }

    .shortcut-icon {
        width: 35px;
        height: 35px;
        border-radius: 10px;
        background: #f4f7fe;
        color: #4318FF;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        margin-bottom: 5px;
    }

    .shortcut-label {
        font-size: 0.75rem;
        font-weight: 700;
        color: #4a5568;
    }

    /* List Item Styles */
    .pkg-list-item {
        background: white;
        border-radius: 12px;
        padding: 15px;
        margin-bottom: 12px;
        border: 1px solid #edf2f7;
        transition: all 0.2s;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
    }

    .pkg-list-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        border-color: #cbd5e0;
    }

    .bg-soft-primary {
        background-color: #ebf8ff;
        color: #2b6cb0;
    }

    .bg-soft-warning {
        background-color: #fffff0;
        color: #d69e2e;
    }
</style>

<div class="container-fluid p-0">

    <!-- 1. HEADER section -->
    <div class="hub-header px-4 pt-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <small class="text-muted fw-bold">BIENVENIDO</small>
                <h2 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($user_name); ?></h2>
            </div>
            <div
                class="bg-success-subtle text-success px-3 py-1 rounded-pill fw-bold small border border-success-subtle">
                ● EN LÍNEA
            </div>
        </div>

        <!-- KPI Grid -->
        <div class="row g-3">
            <div class="col-4">
                <div class="kpi-card">
                    <div class="kpi-num text-success"><?php echo $cnt_delivered; ?></div>
                    <div class="kpi-label">Entregados</div>
                </div>
            </div>
            <div class="col-4">
                <div class="kpi-card">
                    <div class="kpi-num text-primary"><?php echo $cnt_pending; ?></div>
                    <div class="kpi-label">Pendientes</div>
                </div>
            </div>
            <div class="col-4">
                <div class="kpi-card">
                    <div class="kpi-num text-danger"><?php echo $cnt_failed; ?></div>
                    <div class="kpi-label">Fallidos</div>
                </div>
            </div>
        </div>
    </div>

    <div class="px-3 pb-5">

        <!-- 1.5 QUICK NAV (Top) -->
        <div class="row g-2 mb-4">
            <div class="col-3">
                <a href="ruta.php" class="text-decoration-none">
                    <div class="shortcut-btn">
                        <div class="shortcut-icon"><i class="bi bi-map"></i></div>
                        <div class="shortcut-label">Mapa</div>
                    </div>
                </a>
            </div>
            <div class="col-3">
                <a href="historial.php" class="text-decoration-none">
                    <div class="shortcut-btn">
                        <div class="shortcut-icon" style="background: #FFF4E5; color: #FF9800;"><i
                                class="bi bi-clock-history"></i></div>
                        <div class="shortcut-label">Historial</div>
                    </div>
                </a>
            </div>
            <div class="col-3">
                <a href="entregas.php" class="text-decoration-none">
                    <div class="shortcut-btn">
                        <div class="shortcut-icon" style="background: #E6FFFA; color: #38B2AC;"><i
                                class="bi bi-box-seam"></i></div>
                        <div class="shortcut-label">Paquetes</div>
                    </div>
                </a>
            </div>
            <div class="col-3">
                <a href="#" class="text-decoration-none">
                    <div class="shortcut-btn">
                        <div class="shortcut-icon" style="background: #F3E5F5; color: #9C27B0;"><i
                                class="bi bi-gear"></i></div>
                        <div class="shortcut-label">Ajustes</div>
                    </div>
                </a>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- COLUMNA 1: EN RUTA -->
            <div class="col-md-6">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="text-uppercase fw-bold text-primary small mb-0"><i class="bi bi-truck me-2"></i>En Ruta
                        (<?php echo count($en_ruta); ?>)</h6>
                    <a href="ruta.php" class="text-decoration-none small fw-bold">Ver Mapa <i
                            class="bi bi-arrow-right"></i></a>
                </div>

                <?php if (count($en_ruta) > 0): ?>
                    <?php foreach ($en_ruta as $pkg): ?>
                        <div class="pkg-list-item position-relative">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge bg-soft-primary px-2 py-1 rounded">EN CAMINO</span>
                                <div class="d-flex align-items-center gap-2">
                                    <small class="text-muted fw-bold">#<?php echo substr($pkg['tracking_id'], -6); ?></small>
                                    <?php if (!empty($pkg['telefono_destinatario'])): ?>
                                        <a href="tel:<?php echo htmlspecialchars($pkg['telefono_destinatario']); ?>"
                                            class="btn btn-sm btn-success rounded-circle p-0 d-flex align-items-center justify-content-center"
                                            style="width: 30px; height: 30px; z-index: 2; position: relative;"
                                            onclick="event.stopImmediatePropagation();">
                                            <i class="bi bi-telephone-fill small"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <a href="entregas.php?id=<?php echo $pkg['id']; ?>" class="stretched-link text-decoration-none">
                                <h6 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($pkg['destinatario_nombre']); ?>
                                </h6>
                            </a>

                            <p class="text-muted small mb-1 text-truncate text-secondary">
                                <i class="bi bi-geo-alt me-1 text-primary"></i>
                                <?php echo htmlspecialchars($pkg['direccion_destino']); ?>
                            </p>

                            <?php if (!empty($pkg['descripcion'])): ?>
                                <small class="d-block text-muted text-truncate border-top pt-1 mt-1">
                                    <i class="bi bi-box me-1 opacity-50"></i> <?php echo htmlspecialchars($pkg['descripcion']); ?>
                                </small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center p-4 border rounded-3 bg-white text-muted shadow-sm">
                        <i class="bi bi-check-circle fs-1 d-block mb-2 text-primary opacity-50"></i>
                        <small>No hay paquetes en ruta.</small>
                    </div>
                <?php endif; ?>
            </div>

            <!-- COLUMNA 2: POR RETIRAR -->
            <div class="col-md-6">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="text-uppercase fw-bold text-warning small mb-0"><i class="bi bi-box-seam me-2"></i>Por
                        Retirar (<?php echo count($por_retirar); ?>)</h6>
                </div>

                <?php if (count($por_retirar) > 0): ?>
                    <?php foreach ($por_retirar as $pkg): ?>
                        <div class="pkg-list-item position-relative">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge bg-soft-warning px-2 py-1 rounded text-warning-emphasis">PENDIENTE</span>
                                <div class="d-flex align-items-center gap-2">
                                    <small class="text-muted fw-bold">#<?php echo substr($pkg['tracking_id'], -6); ?></small>
                                    <?php if (!empty($pkg['telefono_destinatario'])): ?>
                                        <a href="tel:<?php echo htmlspecialchars($pkg['telefono_destinatario']); ?>"
                                            class="btn btn-sm btn-success rounded-circle p-0 d-flex align-items-center justify-content-center"
                                            style="width: 30px; height: 30px; z-index: 2; position: relative;"
                                            onclick="event.stopImmediatePropagation();">
                                            <i class="bi bi-telephone-fill small"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <a href="despacho.php" class="stretched-link text-decoration-none">
                                <h6 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($pkg['destinatario_nombre']); ?>
                                </h6>
                            </a>

                            <p class="text-muted small mb-1 text-truncate text-secondary">
                                <i class="bi bi-geo-alt me-1 text-warning"></i>
                                <?php echo htmlspecialchars($pkg['direccion_destino']); ?>
                            </p>

                            <?php if (!empty($pkg['descripcion'])): ?>
                                <small class="d-block text-muted text-truncate border-top pt-1 mt-1">
                                    <i class="bi bi-box me-1 opacity-50"></i> <?php echo htmlspecialchars($pkg['descripcion']); ?>
                                </small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center p-4 border rounded-3 bg-white text-muted shadow-sm">
                        <i class="bi bi-emoji-smile fs-1 d-block mb-2 text-warning opacity-50"></i>
                        <small>Nada pendiente de retiro.</small>
                    </div>
                <?php endif; ?>

            </div>
        </div>



    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>