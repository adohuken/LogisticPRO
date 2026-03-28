<?php
/**
 * Gestión de Despacho (Recepción de Paquetes)
 * 
 * Este archivo permite al repartidor confirmar la recepción de los paquetes
 * asignados desde la bodega antes de iniciar la ruta.
 * 
 * Funcionalidades principales:
 * - Listado de paquetes asignados con estado 'pendiente'.
 * - Selección múltiple de paquetes para confirmación masiva.
 * - Actualización del estado de los paquetes a 'en_ruta'.
 * - Registro en el historial de seguimiento al confirmar la recepción.
 */
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'repartidor') {
    header("Location: ../login.php");
    exit;
}

$repartidor_id = $_SESSION['user_id'];

$message = '';
$error = '';

require_once '../admin/includes/functions.php';

// Procesar confirmación de recepción
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirmar_recepcion'])) {
    if (isset($_POST['paquetes']) && !empty($_POST['paquetes'])) {
        $paquetes_ids = $_POST['paquetes'];
        $signature_data = $_POST['signature_data'] ?? null;
        $signature_path = null;

        // Guardar firma si existe
        if ($signature_data && strpos($signature_data, 'base64') !== false) {
            $upload_dir = '../uploads/firmas_bodega/';
            if (!file_exists($upload_dir))
                mkdir($upload_dir, 0777, true);

            $img_parts = explode(',', $signature_data);
            $img_decoded = base64_decode($img_parts[1]);
            $filename = 'recepcion_' . time() . '_' . $repartidor_id . '.png';

            if (file_put_contents($upload_dir . $filename, $img_decoded)) {
                $signature_path = 'uploads/firmas_bodega/' . $filename;
            }
        }

        try {
            $pdo->beginTransaction();

            foreach ($paquetes_ids as $pkg_id) {
                // Obtener estado actual antes de actualizar
                $stmt_check = $pdo->prepare("SELECT estado FROM paquetes WHERE id = ?");
                $stmt_check->execute([$pkg_id]);
                $estado_actual = $stmt_check->fetchColumn();

                // Cambiar estado a 'en_ruta'
                $stmt = $pdo->prepare("UPDATE paquetes SET estado = 'en_ruta' WHERE id = ? AND repartidor_id = ?");
                $stmt->execute([$pkg_id, $repartidor_id]);

                // Actualizar estado de la Receta padre
                $stmt_receta = $pdo->prepare("UPDATE recetas SET estado = 'en_ruta' WHERE id = (SELECT receta_id FROM paquetes WHERE id = ?)");
                $stmt_receta->execute([$pkg_id]);

                // Registrar en historial nuevo
                registrar_historial_paquete($pkg_id, 'en_ruta', $estado_actual, json_encode([
                    'msg' => 'Recibido de Bodega',
                    'firma_bodega' => $signature_path
                ]));

                // Keep legacy history just in case
                $stmt_hist = $pdo->prepare("INSERT INTO historial_seguimiento (paquete_id, estado_anterior, estado_nuevo, fecha_actualizacion, comentario) VALUES (?, ?, 'en_ruta', NOW(), 'Confirmado por Repartidor')");
                $stmt_hist->execute([$pkg_id, $estado_actual]);
            }

            $pdo->commit();
            $message = count($paquetes_ids) . " paquete(s) confirmado(s) como recibido(s).";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error al confirmar recepción: " . $e->getMessage();
        }
    } else {
        $error = "No has seleccionado ningún paquete.";
    }
}

// Obtener paquetes asignados pendientes de despacho (incluir 'asignado' y 'pendiente')
$stmt = $pdo->prepare("SELECT * FROM paquetes WHERE repartidor_id = ? AND estado IN ('pendiente', 'asignado') ORDER BY fecha_creacion ASC");
$stmt->execute([$repartidor_id]);
$paquetes_pendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Paquetes Asignados - LogisticPRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/modern.css?v=2.2">
</head>

<body>

    <?php include 'includes/navbar.php'; ?>

    <div class="container">
        <div class="row mb-4">
            <div class="col-md-12 text-center">
                <h2 class="display-5 fw-bold text-dark mb-3">
                    <i class="bi bi-box-seam text-primary"></i> Paquetes Asignados
                </h2>
                <p class="text-secondary lead">Paquetes pendientes de recoger en bodega</p>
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

        <?php if (count($paquetes_pendientes) > 0): ?>
            <form method="POST">
                <div class="card glass-card border-0 shadow-sm">
                    <div class="card-header bg-transparent border-bottom p-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 text-dark d-flex align-items-center">
                                <i class="bi bi-clock-history me-2"></i>
                                Pendientes de Recoger
                                <span
                                    class="badge bg-warning ms-3 rounded-pill"><?php echo count($paquetes_pendientes); ?></span>
                            </h5>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="selectAll"
                                    onclick="toggleSelectAll(this)">
                                <label class="form-check-label text-dark" for="selectAll">Seleccionar Todos</label>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead class="bg-light">
                                    <tr>
                                        <th width="5%" class="text-center"><i class="bi bi-check2-square"></i></th>
                                        <th>Tracking ID</th>
                                        <th>Destinatario</th>
                                        <th>Dirección</th>
                                        <th>Fecha Asignación</th>
                                        <th class="text-center">Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($paquetes_pendientes as $pkg): ?>
                                        <tr>
                                            <td class="text-center">
                                                <div class="form-check d-flex justify-content-center">
                                                    <input class="form-check-input pkg-checkbox" type="checkbox"
                                                        name="paquetes[]" value="<?php echo $pkg['id']; ?>">
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary text-white fw-bold">
                                                    <?php echo htmlspecialchars($pkg['tracking_id']); ?>
                                                </span>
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
                                            <td class="text-center">
                                                <span class="badge bg-warning text-dark">
                                                    <i class="bi bi-clock me-1"></i>Pendiente
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent border-top p-4">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <div class="alert alert-info bg-info bg-opacity-10 text-info border-0 mb-0">
                                    <i class="bi bi-info-circle-fill me-2"></i>
                                    <strong>Nota:</strong> Selecciona los paquetes que estás recibiendo de bodega.
                                </div>
                            </div>
                            <div class="col-md-4 text-end">
                                <button type="submit" name="confirmar_recepcion" class="btn btn-success btn-lg px-4">
                                    <i class="bi bi-check-circle me-2"></i>Confirmar Recepción
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Modal de Firma -->
            <div class="modal fade" id="signatureModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg">
                        <div class="modal-header bg-primary text-white border-0">
                            <h5 class="modal-title fw-bold"><i class="bi bi-pen-fill me-2"></i>Firma de Bodega</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4 bg-light">
                            <p class="text-muted small mb-3">Solicita al encargado de bodega que firme para confirmar la
                                entrega de los paquetes.</p>
                            <div class="bg-white border rounded p-2 text-center">
                                <canvas id="signature-pad" width="400" height="200"
                                    style="touch-action: none; border-bottom: 2px dashed #eee;"></canvas>
                                <div class="mt-2 d-flex justify-content-between">
                                    <small class="text-muted fst-italic">Espacio de firma</small>
                                    <button type="button" class="btn btn-sm btn-outline-secondary"
                                        onclick="clearSignature()"><i class="bi bi-eraser"></i> Limpiar</button>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0 bg-white">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                            <button type="button" class="btn btn-success px-4 fw-bold" onclick="submitWithSignature()">
                                <i class="bi bi-check-circle me-2"></i>Confirmar Recepción
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Boton Trigger (modificado) -->
            <script>
                document.querySelector('form').addEventListener('submit', function (e) {
                    e.preventDefault();

                    // Validar selección
                    const checked = document.querySelectorAll('.pkg-checkbox:checked');
                    if (checked.length === 0) {
                        alert('Debes seleccionar al menos un paquete.');
                        return;
                    }

                    // Abrir modal
                    const modal = new bootstrap.Modal(document.getElementById('signatureModal'));
                    modal.show();
                });

                // Signature Pad Logic
                const canvas = document.getElementById('signature-pad');
                const ctx = canvas.getContext('2d');
                let isDrawing = false;

                function getPos(e) {
                    const rect = canvas.getBoundingClientRect();
                    const clientX = e.clientX || (e.touches ? e.touches[0].clientX : 0);
                    const clientY = e.clientY || (e.touches ? e.touches[0].clientY : 0);
                    return { x: clientX - rect.left, y: clientY - rect.top };
                }

                canvas.addEventListener('mousedown', e => { isDrawing = true; ctx.beginPath(); ctx.moveTo(getPos(e).x, getPos(e).y); });
                canvas.addEventListener('mousemove', e => { if (isDrawing) { ctx.lineTo(getPos(e).x, getPos(e).y); ctx.stroke(); } });
                canvas.addEventListener('mouseup', () => isDrawing = false);
                canvas.addEventListener('touchstart', e => { e.preventDefault(); isDrawing = true; ctx.beginPath(); ctx.moveTo(getPos(e).x, getPos(e).y); });
                canvas.addEventListener('touchmove', e => { e.preventDefault(); if (isDrawing) { ctx.lineTo(getPos(e).x, getPos(e).y); ctx.stroke(); } });
                canvas.addEventListener('touchend', () => isDrawing = false);

                function clearSignature() {
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                }

                function submitWithSignature() {
                    // Check if hidden input exists
                    let form = document.querySelector('form');
                    let input = document.querySelector('input[name="signature_data"]');
                    if (!input) {
                        input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'signature_data';
                        form.appendChild(input);
                    }

                    input.value = canvas.toDataURL();

                    // Create hidden submit button to bypass listener
                    let btn = document.createElement('input');
                    btn.type = 'hidden';
                    btn.name = 'confirmar_recepcion';
                    btn.value = '1';
                    form.appendChild(btn);

                    form.submit();
                }
            </script>
        <?php else: ?>
            <div class="card glass-card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <div class="d-flex flex-column align-items-center">
                        <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
                        <h5 class="text-dark mt-3">¡Todo listo!</h5>
                        <p class="text-secondary">No tienes paquetes pendientes de recoger en bodega.</p>
                        <a href="ruta.php" class="btn btn-primary mt-3">
                            <i class="bi bi-map me-2"></i>Ver Mi Ruta
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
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