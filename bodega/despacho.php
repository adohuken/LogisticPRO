<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['bodega', 'admin'])) {
    header("Location: ../login.php");
    exit;
}

$message = '';
$error = '';

// Procesar despacho
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['despachar'])) {
    if (isset($_POST['paquetes']) && !empty($_POST['paquetes'])) {
        $paquetes_ids = $_POST['paquetes'];
        $bodega_id = $_SESSION['user_id'];

        try {
            $pdo->beginTransaction();

            foreach ($paquetes_ids as $pkg_id) {
                // Actualizar paquete
                $stmt = $pdo->prepare("UPDATE paquetes SET estado = 'en_ruta', bodega_id = ?, fecha_despacho = NOW() WHERE id = ?");
                $stmt->execute([$bodega_id, $pkg_id]);

                // Registrar en historial
                $stmt_hist = $pdo->prepare("INSERT INTO historial_seguimiento (paquete_id, estado_anterior, estado_nuevo, fecha_actualizacion) VALUES (?, 'pendiente', 'en_ruta', NOW())");
                $stmt_hist->execute([$pkg_id]);

                // Sincronizar estado de receta
                $stmt_receta = $pdo->prepare("UPDATE recetas SET estado = 'retirado' WHERE id = (SELECT receta_id FROM paquetes WHERE id = ?)");
                $stmt_receta->execute([$pkg_id]);
            }

            $pdo->commit();
            $message = count($paquetes_ids) . " paquetes han sido despachados correctamente.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error al despachar paquetes: " . $e->getMessage();
        }
    } else {
        $error = "No has seleccionado ningún paquete para despachar.";
}

// Procesar RETIRO de paquete
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirmar_retiro'])) {
    $paquete_id = $_POST['paquete_id'] ?? 0;
    $repartidor_id = $_SESSION['user_id'];
    
    try {
        $pdo->beginTransaction();
        
        // Verificar que el paquete esté asignado a este repartidor
        $stmt_check = $pdo->prepare("SELECT repartidor_id FROM paquetes WHERE id = ? AND estado = 'asignado'");
        $stmt_check->execute([$paquete_id]);
        $paquete = $stmt_check->fetch(PDO::FETCH_ASSOC);
        
        if (!$paquete) {
            throw new Exception("Paquete no encontrado o ya fue retirado.");
        }
        
        // Actualizar paquete a 'retirado'
        $stmt = $pdo->prepare("UPDATE paquetes SET estado = 'retirado', fecha_retiro = NOW(), usuario_retiro = ? WHERE id = ?");
        $stmt->execute([$repartidor_id, $paquete_id]);
        
        // Registrar en historial
        $stmt_hist = $pdo->prepare("INSERT INTO historial_seguimiento (paquete_id, estado_anterior, estado_nuevo, fecha_actualizacion, ubicacion) VALUES (?, 'asignado', 'retirado', NOW(), 'Bodega - Retirado por Repartidor')");
        $stmt_hist->execute([$paquete_id]);

        // Sincronizar estado de receta
        $stmt_receta = $pdo->prepare("UPDATE recetas SET estado = 'retirado' WHERE id = (SELECT receta_id FROM paquetes WHERE id = ?)");
        $stmt_receta->execute([$paquete_id]);
        
        $pdo->commit();
        $message = "Paquete retirado correctamente. Listo para entrega.";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error al confirmar retiro: " . $e->getMessage();
    }
}

$repartidor_id = isset($_GET['repartidor_id']) ? $_GET['repartidor_id'] : null;
$paquetes_pendientes = [];

// Obtener repartidores
$repartidores = $pdo->query("SELECT id, nombre FROM usuarios WHERE rol = 'repartidor'")->fetchAll(PDO::FETCH_ASSOC);

// Obtener paquetes asignados al repartidor (listos para retiro)
$sql_paquetes = "SELECT p.*, r.codigo_factura, u.nombre as repartidor_nombre 
                 FROM paquetes p 
                 LEFT JOIN recetas r ON p.receta_id = r.id 
                 LEFT JOIN usuarios u ON p.repartidor_id = u.id 
                 WHERE p.estado = 'asignado'";
$params_paquetes = [];

if ($repartidor_id) {
    $sql_paquetes .= " AND p.repartidor_id = ?";
    $params_paquetes[] = $repartidor_id;
}

$sql_paquetes .= " ORDER BY p.fecha_creacion ASC";

$stmt = $pdo->prepare($sql_paquetes);
$stmt->execute($params_paquetes);
$paquetes_pendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);


?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/navbar.php'; ?>

<div class="main-content">
    <div class="container-fluid">
    <div class="row mb-5">
        <div class="col-md-12 text-center">
            <h2 class="display-5 fw-bold text-dark mb-3">
                <i class="bi bi-truck text-primary"></i> Despacho de Paquetes
            </h2>
            <p class="text-secondary lead">Entrega física de paquetes al repartidor</p>
        </div>
    </div>



    <?php if ($message): ?>
        <div class="alert alert-success bg-success bg-opacity-10 text-success border-0 alert-dismissible fade show"
            role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger bg-danger bg-opacity-10 text-danger border-0 alert-dismissible fade show"
            role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Selector de Repartidor -->
    <div class="card glass-card mb-5 border-0 shadow-sm">
        <div class="card-body p-4">
            <form method="GET" class="row g-3 align-items-center justify-content-center">
                <div class="col-auto">
                    <label class="col-form-label fw-bold text-dark">
                        <span class="step-number d-inline-flex me-2">1</span> Seleccionar Repartidor:
                    </label>
                </div>
                <div class="col-md-4">
                    <select name="repartidor_id" class="form-select form-select-lg text-dark fw-bold"
                        style="color: #000 !important; background-color: #fff !important;"
                        onchange="this.form.submit()">
                        <option value="">Seleccione Repartidor</option>
                        <?php foreach ($repartidores as $rep): ?>
                            <option value="<?php echo $rep['id']; ?>" <?php echo ($repartidor_id == $rep['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($rep['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <?php if (true): // Mostrar siempre la lista ?>
        <form method="POST">
            <div class="card glass-card border-0 shadow-sm">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center p-4">
                    <h5 class="mb-0 text-dark d-flex align-items-center">
                        <span class="step-number d-inline-flex me-3">2</span>
                        Paquetes Asignados
                        <span class="badge bg-primary ms-3 rounded-pill"><?php echo count($paquetes_pendientes); ?></span>
                    </h5>
                    <?php if (count($paquetes_pendientes) > 0): ?>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="selectAll" onclick="toggleSelectAll(this)">
                            <label class="form-check-label text-dark" for="selectAll">Seleccionar Todos</label>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th width="5%" class="text-center">
                                        <i class="bi bi-check2-square"></i>
                                    </th>
                                    <th>Tracking ID</th>
                                    <th>Repartidor</th>
                                    <th>Destinatario</th>
                                    <th>Dirección</th>
                                    <th>Fecha Creación</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($paquetes_pendientes) > 0): ?>
                                    <?php foreach ($paquetes_pendientes as $pkg): ?>
                                        <tr>
                                            <td class="text-center">
                                                <div class="form-check d-flex justify-content-center">
                                                    <input class="form-check-input pkg-checkbox" type="checkbox" name="paquetes[]"
                                                        value="<?php echo $pkg['id']; ?>">
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-dark text-white">
                                                    <?php echo htmlspecialchars($pkg['tracking_id']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <i class="bi bi-truck text-muted me-2"></i>
                                                    <span class="fw-semibold text-dark"><?php echo htmlspecialchars($pkg['repartidor_nombre'] ?? 'Sin asignar'); ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-circle me-2 bg-primary bg-opacity-10 text-primary">
                                                        <?php echo strtoupper(substr($pkg['destinatario_nombre'], 0, 1)); ?>
                                                    </div>
                                                    <span><?php echo htmlspecialchars($pkg['destinatario_nombre']); ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <small class="text-secondary">
                                                    <i class="bi bi-geo-alt me-1"></i>
                                                    <?php echo htmlspecialchars($pkg['direccion_destino']); ?>
                                                </small>
                                            </td>
                                            <td class="text-secondary">
                                                <?php echo date('d M, H:i', strtotime($pkg['fecha_creacion'])); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-5">
                                            <div class="d-flex flex-column align-items-center">
                                                <div class="mb-3 p-4 rounded-circle bg-success bg-opacity-10">
                                                    <i class="bi bi-check-lg fs-1 text-success"></i>
                                                </div>
                                                <h5 class="text-dark">¡Todo al día!</h5>
                                                <p class="text-secondary">No hay paquetes pendientes de despacho<?php echo $repartidor_id ? ' para este repartidor' : ''; ?>.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php if (count($paquetes_pendientes) > 0): ?>
                    <div class="card-footer bg-transparent border-top p-4 text-end">
                        <button type="submit" name="despachar" class="btn btn-primary btn-lg px-5">
                            <i class="bi bi-box-seam me-2"></i> Confirmar Entrega a Repartidor
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleSelectAll(source) {
        checkboxes = document.getElementsByClassName('pkg-checkbox');
        for (var i = 0, n = checkboxes.length; i < n; i++) {
            checkboxes[i].checked = source.checked;
        }
    }
</script>
<style>
    .avatar-circle {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 14px;
    }
</style>
</body>

</html>