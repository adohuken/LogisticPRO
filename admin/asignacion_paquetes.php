<?php
session_start();
require_once '../db/config.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Permission Check
require_permission('preparacion-paquetes');

$message = '';
$error = '';

// Obtener lista de repartidores (Rol ID 2)
$stmt = $pdo->query("SELECT id, nombre FROM usuarios WHERE rol_id = 2");
$repartidores = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle confirmar empaque (preparación del paquete físico y creación de envío)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'confirmar_empaque') {
    $receta_id = $_POST['receta_id'] ?? 0;
    $codigo_paquete = $_POST['codigo_paquete'] ?? '';
    $repartidor_id = $_POST['repartidor_id'] ?? 0;
    $observaciones = $_POST['observaciones'] ?? '';

    if (empty($codigo_paquete)) {
        $error = "❌ Debes ingresar un código de paquete o tracking.";
    } else {
        try {
            $pdo->beginTransaction();

            // Verificar duplicados de tracking
            $stmt = $pdo->prepare("SELECT id FROM paquetes WHERE tracking_id = ?");
            $stmt->execute([$codigo_paquete]);
            if ($stmt->fetch()) {
                throw new Exception("El código de paquete '$codigo_paquete' ya existe.");
            }

            // Verificar que la receta esté alistada
            $stmt = $pdo->prepare("SELECT estado FROM recetas WHERE id = ?");
            $stmt->execute([$receta_id]);
            $receta = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$receta || $receta['estado'] !== 'alistado') {
                throw new Exception("La receta no está disponible para empaque.");
            }

            // 1. Crear Paquete
            // estado 'pendiente' porque no tiene repartidor aun
            $direccion_destino = trim($_POST['direccion_destino'] ?? '');
            $destinatario_nombre = trim($_POST['destinatario_nombre'] ?? '');

            if (empty($direccion_destino) || $direccion_destino === 'Dirección Cliente (Pendiente)') {
                throw new Exception("Debes especificar la dirección de destino para el reparto.");
            }
            if (empty($destinatario_nombre)) {
                throw new Exception("El nombre del destinatario es obligatorio.");
            }

            // 1. Crear Paquete
            // estado 'pendiente' porque no tiene repartidor aun
            $stmt = $pdo->prepare("
                INSERT INTO paquetes (
                    tracking_id, receta_id, repartidor_id, bodega_id, 
                    estado, descripcion, fecha_creacion, direccion_destino, destinatario_nombre
                ) VALUES (
                    ?, ?, ?, ?, 
                    'pendiente', ?, NOW(), ?, ? 
                )
            ");
            // Nota: La dirección y nombre deberían venir de la receta o cliente. 
            // Por ahora usamos placeholders o datos básicos si no tenemos columnas en receta.
            // Asumiremos que el repartidor verá los detalles de la receta asociada.

            $stmt->execute([
                $codigo_paquete,
                $receta_id,
                $repartidor_id,
                $_SESSION['user_id'],
                $observaciones,
                $direccion_destino,
                $destinatario_nombre
            ]);
            $stmt->execute([
                $codigo_paquete,
                $receta_id,
                $repartidor_id,
                $_SESSION['user_id'],
                $observaciones,
                $direccion_destino,
                $destinatario_nombre
            ]);

            // 2. Actualizar Receta -> 'asignado' (o 'empaquetado' si existiera, pero 'asignado' en receta suele significar que ya salió de alistamiento)
            // Para mantener coherencia con el flujo actual, dejaremos que indique que ya fue procesada en bodega.
            // Si 'asignado' en receta coflige con 'pendiente' en paquete, podriamos usar otro estado, pero por ahora...
            $stmt = $pdo->prepare("UPDATE recetas SET estado = 'asignado' WHERE id = ?");
            $stmt->execute([$receta_id]);

            $pdo->commit();
            $message = "✅ Paquete preparado en bodega. Tracking: <strong>$codigo_paquete</strong>. Pendiente de asignar repartidor en Logística.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "❌ Error: " . $e->getMessage();
        }
    }
}

// API: Obtener detalles de receta (AJAX)
if (isset($_GET['action']) && $_GET['action'] === 'get_receta_details') {
    header('Content-Type: application/json');
    $id = $_GET['id'] ?? 0;
    try {
        // Get recipe
        $stmt = $pdo->prepare("
            SELECT r.*, 
            (SELECT COUNT(*) FROM receta_items ri WHERE ri.receta_id = r.id) as total_items,
            (SELECT SUM(ri.cantidad) FROM receta_items ri WHERE ri.receta_id = r.id) as total_unidades
            FROM recetas r 
            WHERE r.id = ? AND r.estado = 'alistado'
        ");
        $stmt->execute([$id]);
        $receta = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$receta) {
            echo json_encode(['success' => false, 'message' => 'Receta no encontrada o no alistada']);
            exit;
        }

        // Get items
        $stmt = $pdo->prepare("
            SELECT ri.cantidad, p.codigo, p.nombre 
            FROM receta_items ri
            JOIN productos p ON ri.producto_id = p.id
            WHERE ri.receta_id = ?
        ");
        $stmt->execute([$id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $receta['items'] = $items;
        echo json_encode(['success' => true, 'receta' => $receta]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Obtener recetas alistadas (listas para empacar)
$stmt = $pdo->query("
    SELECT r.*, 
    (SELECT COUNT(*) FROM receta_items ri WHERE ri.receta_id = r.id) as total_items,
    (SELECT SUM(ri.cantidad) FROM receta_items ri WHERE ri.receta_id = r.id) as total_unidades,
    u.nombre as alistado_por
    FROM recetas r 
    LEFT JOIN usuarios u ON r.usuario_alistamiento = u.id
    WHERE r.estado = 'alistado' 
    ORDER BY r.fecha_creacion DESC
");
$recetas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Asignación de Paquetes";
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1">
                    <i class="bi bi-box-seam text-primary me-2"></i>
                    Asignación de Paquetes
                </h2>
                <p class="text-muted mb-0">Asigne repartidor a los paquetes alistados. Listo para crear envío.</p>
            </div>
            <div class="text-end">
                <a href="../bodega/historial_paquetes.php" class="btn btn-outline-primary me-2">
                    <i class="bi bi-clock-history me-1"></i> Ver Historial
                </a>
                <span class="badge bg-primary rounded-pill px-3 py-2" style="font-size: 1rem;">
                    <?php echo count($recetas); ?> Pendientes
                </span>
            </div>
        </div>

        <!-- Alerts -->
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

        <!-- Lista de Recetas Alistadas -->
        <?php if (count($recetas) > 0): ?>
            <div class="row">
                <?php foreach ($recetas as $r): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100 border-0 shadow-sm hover-lift">
                            <div class="card-header bg-transparent border-0 pt-4 pb-0">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0 fw-bold text-body">
                                        <i class="bi bi-receipt me-2 text-primary"></i>
                                        <?php echo htmlspecialchars($r['codigo_factura']); ?>
                                    </h5>
                                    <span class="badge bg-white text-primary">
                                        <i class="bi bi-check-circle"></i> Alistada
                                    </span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <div class="row">
                                        <div class="col-6">
                                            <small class="text-muted d-block mb-1">N° Factura</small>
                                            <p class="fw-bold mb-0 text-primary">
                                                <i class="bi bi-receipt me-1"></i>
                                                <?php echo htmlspecialchars($r['codigo_factura']); ?>
                                            </p>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted d-block mb-1">Cliente</small>
                                            <p class="fw-bold mb-0 text-truncate">
                                                <?php echo htmlspecialchars($r['cliente']); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between mb-3 bg-light p-2 rounded">
                                    <div>
                                        <small class="text-muted d-block" style="font-size: 0.75rem;">Alistado por</small>
                                        <span class="fw-semibold small text-dark">
                                            <i class="bi bi-person-check me-1"></i>
                                            <?php echo htmlspecialchars($r['alistado_por'] ?? 'Sin asignar'); ?>
                                        </span>
                                    </div>
                                    <div class="text-end">
                                        <small class="text-muted d-block" style="font-size: 0.75rem;">Fecha</small>
                                        <span class="fw-semibold small text-dark">
                                            <?php echo $r['fecha_alistamiento'] ? date('d/m H:i', strtotime($r['fecha_alistamiento'])) : '<span class="text-muted">Pendiente</span>'; ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-6">
                                        <small class="text-muted d-block mb-1">Items</small>
                                        <span class="badge bg-secondary bg-opacity-10 text-dark">
                                            <?php echo $r['total_items']; ?> diferentes
                                        </span>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted d-block mb-1">Unidades</small>
                                        <span class="badge bg-info bg-opacity-10 text-info">
                                            <?php echo $r['total_unidades']; ?> pzas
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent border-top-0">
                                <a href="nuevo_paquete.php?prefill_receta_id=<?php echo $r['id']; ?>&prefill_code=<?php echo urlencode($r['codigo_factura']); ?>"
                                    class="btn btn-primary w-100">
                                    <i class="bi bi-box-seam me-2"></i>Crear Envío y Despachar
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="bi bi-inbox display-1 text-muted opacity-25"></i>
                    <h4 class="mt-3 text-muted">No hay paquetes pendientes de preparar</h4>
                    <p class="text-secondary">Las recetas alistadas aparecerán aquí listas para empacar.</p>
                    <a href="alistamiento.php" class="btn btn-outline-primary mt-2">
                        <i class="bi bi-clipboard-check me-2"></i>Ir a Alistamiento
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal: Detalle de Receta y Confirmación de Empaque -->
<div class="modal fade" id="modalDetalle" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="bi bi-box-seam me-2"></i>
                    Asignar Paquete - <span id="modalCodigoFactura"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="modalLoading" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                </div>
                <div id="modalContent" style="display: none;">
                    <!-- Cliente Info -->
                    <div class="alert alert-info mb-4">
                        <strong>Cliente:</strong> <span id="modalCliente"></span>
                    </div>

                    <!-- Lista de Productos -->
                    <h6 class="mb-3">📋 Productos a Empacar:</h6>
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Código</th>
                                    <th>Producto</th>
                                    <th class="text-center">Cantidad</th>
                                </tr>
                            </thead>
                            <tbody id="listaProductos">
                                <!-- Se llena dinámicamente -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Datos de Entrega Editables -->
                    <h6 class="mb-3 text-primary"><i class="bi bi-geo-alt me-2"></i>Datos de Entrega</h6>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nombre Destinatario *</label>
                            <input type="text" name="destinatario_nombre" id="inputDestinatario" class="form-control"
                                required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Dirección de Entrega *</label>
                            <input type="text" name="direccion_destino" id="inputDireccion" class="form-control"
                                placeholder="Ej: Calle Principal #123, Ciudad" required>
                        </div>
                    </div>

                    <!-- Formulario de Confirmación -->
                    <form method="POST" id="formEmpaque">
                        <input type="hidden" name="action" value="confirmar_empaque">
                        <input type="hidden" name="receta_id" id="inputRecetaId">

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                <i class="bi bi-upc-scan me-2"></i>Código del Paquete (Tracking)
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-barcode"></i></span>
                                <input type="text" name="codigo_paquete" class="form-control" required readonly
                                    id="inputCodigoPaquete" placeholder="Generando..."
                                    style="font-size: 1.1rem; letter-spacing: 1px; background-color: #f8f9fa;">
                            </div>
                            <small class="text-muted">Código generado automáticamente por el sistema.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                <i class="bi bi-truck me-2"></i>Asignar Repartidor *
                            </label>
                            <select name="repartidor_id" class="form-select" required>
                                <option value="">-- Seleccionar Repartidor --</option>
                                <?php foreach ($repartidores as $rep): ?>
                                    <option value="<?php echo $rep['id']; ?>">
                                        <?php echo htmlspecialchars($rep['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Observaciones</label>
                            <textarea name="observaciones" class="form-control" rows="2"
                                placeholder="Fragil, hora específica, etc."></textarea>
                        </div>

                        <div class="text-end">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary px-4 fw-bold">
                                <i class="bi bi-check-lg me-2"></i>Confirmar Empaque
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let recetasData = <?php echo json_encode($recetas); ?>;

    function verDetalle(recetaId) {
        const receta = recetasData.find(r => r.id == recetaId);
        if (!receta) return;

        // Llenar datos básicos
        document.getElementById('modalCodigoFactura').textContent = receta.codigo_factura;
        document.getElementById('modalCliente').textContent = receta.cliente;
        document.getElementById('modalCliente').textContent = receta.cliente;
        document.getElementById('inputRecetaId').value = recetaId;

        // Pre-llenar datos de entrega (si la receta tuviera dirección, la usaríamos aquí)
        // Como 'cliente' en receta a veces es solo nombre, lo ponemos como default.
        document.getElementById('inputDestinatario').value = receta.cliente || '';
        document.getElementById('inputDireccion').value = ''; // Se fuerza a llenar manualmente

        // Generar código automáticamente: Factura + Fecha
        const fechaHoy = new Date();
        const dia = String(fechaHoy.getDate()).padStart(2, '0');
        const mes = String(fechaHoy.getMonth() + 1).padStart(2, '0');
        const anio = String(fechaHoy.getFullYear()).slice(-2);
        const codigoFactura = receta.codigo_factura.replace(/[^a-zA-Z0-9]/g, ''); // Quitar guiones
        const codigoAuto = `${codigoFactura}-${dia}${mes}${anio}`;
        document.getElementById('inputCodigoPaquete').value = codigoAuto;

        // Mostrar modal
        const modal = new bootstrap.Modal(document.getElementById('modalDetalle'));
        modal.show();

        // Cargar items de la receta
        document.getElementById('modalLoading').style.display = 'block';
        document.getElementById('modalLoading').style.display = 'block';
        document.getElementById('modalContent').style.display = 'none';

        fetch(`?action=get_receta_details&id=${recetaId}`)
            .then(res => {
                if (!res.ok) {
                    throw new Error(`HTTP error! status: ${res.status}`);
                }
                return res.json();
            })
            .then(data => {
                console.log('Respuesta recibida:', data);
                if (data.success && data.receta && data.receta.items) {
                    const tbody = document.getElementById('listaProductos');
                    tbody.innerHTML = '';

                    data.receta.items.forEach(item => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                        <td><code>${item.codigo || 'N/A'}</code></td>
                        <td>${item.nombre}</td>
                        <td class="text-center">
                            <span class="badge bg-primary">${item.cantidad}</span>
                        </td>
                    `;
                        tbody.appendChild(tr);
                    });

                    document.getElementById('modalLoading').style.display = 'none';
                    document.getElementById('modalContent').style.display = 'block';
                } else {
                    throw new Error(data.message || 'Formato de respuesta inválido');
                }
            })
            .catch(err => {
                console.error('Error completo:', err);
                alert('Error al cargar la receta: ' + err.message);
                document.getElementById('modalLoading').style.display = 'none';
            });
    }

    // Auto-focus en código al abrir modal
    document.getElementById('modalDetalle').addEventListener('shown.bs.modal', function () {
        document.getElementById('inputCodigoPaquete').focus();
        document.getElementById('inputCodigoPaquete').select();
    });
</script>

<style>
    .hover-lift {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .hover-lift:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15) !important;
    }

    .bg-gradient {
        background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
    }
</style>

<script>
    function generarTracking() {
        const randomId = 'PKG-' + Math.random().toString(36).substr(2, 9).toUpperCase();
        document.getElementById('inputCodigoPaquete').value = randomId;
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>