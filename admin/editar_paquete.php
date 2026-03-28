<?php
session_start();
require_once '../db/config.php';
require_once 'includes/functions.php';
require_permission('paquetes', 'editar');

if (!isset($_GET['id'])) {
    header("Location: paquetes.php");
    exit;
}

$message = '';
$error = '';

$paquete_id = $_GET['id'];

// Obtener datos del paquete
$stmt = $pdo->prepare("SELECT * FROM paquetes WHERE id = ?");
$stmt->execute([$paquete_id]);
$paquete = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$paquete) {
    header("Location: paquetes.php");
    exit;
}

// Procesar actualización
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $destinatario = trim($_POST['destinatario']);
    $email_destinatario = trim($_POST['email_destinatario']);
    $direccion = trim($_POST['direccion']);
    $descripcion = trim($_POST['descripcion']);
    $lat = $_POST['lat'];
    $lon = $_POST['lon'];
    $repartidor_id = $_POST['repartidor_id'] ?: null;
    $estado = $_POST['estado'];

    if (!empty($destinatario) && !empty($lat) && !empty($lon)) {
        $sql = "UPDATE paquetes SET
destinatario_nombre = ?,
email_destinatario = ?,
direccion_destino = ?,
descripcion = ?,
lat_destino = ?,
lon_destino = ?,
repartidor_id = ?,
estado = ?
WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        if (
            $stmt->execute([
                $destinatario,
                $email_destinatario,
                $direccion,
                $descripcion,
                $lat,
                $lon,
                $repartidor_id,
                $estado,
                $paquete_id
            ])
        ) {
            $message = "Paquete actualizado con éxito.";
            // Recargar datos actualizados
            $stmt = $pdo->prepare("SELECT * FROM paquetes WHERE id = ?");
            $stmt->execute([$paquete_id]);
            $paquete = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $message = "Error al actualizar el paquete.";
        }
    } else {
        $message = "Faltan datos obligatorios.";
    }
}

// Obtener repartidores
$repartidores = $pdo->query("SELECT id, nombre FROM usuarios WHERE rol = 'repartidor'")->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'includes/header.php'; ?>
<style>
    body {
        overflow-x: hidden;
    }

    /* FIX: Ensure input text is visible */
    .form-control,
    .form-select {
        color: #212529 !important;
        background-color: #ffffff !important;
    }

    .form-control:focus,
    .form-select:focus {
        color: #212529 !important;
        background-color: #ffffff !important;
    }

    #map {
        height: calc(100vh - 120px);
        width: 100%;
        cursor: crosshair;
    }

    .form-container {
        height: calc(100vh - 120px);
        overflow-y: auto;
        padding-right: 15px;
    }

    .sticky-header {
        position: sticky;
        top: 0;
        z-index: 1000;
        background: white;
        padding: 15px 0;
        border-bottom: 2px solid #0d6efd;
        margin-bottom: 20px;
    }

    /* Dark Mode Overrides */
    [data-theme="dark"] .bg-light {
        background-color: var(--dark-bg) !important;
        color: var(--text-primary) !important;
    }

    [data-theme="dark"] .sticky-header {
        background-color: var(--dark-bg) !important;
        border-bottom-color: var(--primary-color) !important;
    }

    [data-theme="dark"] .col-md-4.bg-light.border-end {
        background-color: rgba(30, 41, 59, 0.5) !important;
        border-right-color: var(--glass-border) !important;
    }
</style>

<?php include 'includes/navbar.php'; ?>

<div class="container-fluid">
    <div class="row">
        <!-- Formulario (Sidebar) -->
        <div class="col-md-4 bg-light border-end">
            <div class="form-container">
                <div class="sticky-header">
                    <h4>✏️ Editar Paquete</h4>
                    <p class="text-muted mb-0">Tracking ID:
                        <strong><?php echo htmlspecialchars($paquete['tracking_id']); ?></strong>
                    </p>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-info"><?php echo $message; ?></div>
                <?php endif; ?>

                <form method="POST" id="paqueteForm">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Destinatario *</label>
                        <input type="text" name="destinatario" class="form-control"
                            value="<?php echo htmlspecialchars($paquete['destinatario_nombre']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Email Destinatario</label>
                        <input type="email" name="email_destinatario" class="form-control"
                            value="<?php echo htmlspecialchars($paquete['email_destinatario'] ?? ''); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Dirección de Destino *</label>
                        <textarea name="direccion" class="form-control" rows="2"
                            required><?php echo htmlspecialchars($paquete['direccion_destino']); ?></textarea>
                        <small class="text-muted">Haz clic en el mapa para actualizar las coordenadas</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Descripción del Paquete</label>
                        <textarea name="descripcion" class="form-control"
                            rows="3"><?php echo htmlspecialchars($paquete['descripcion'] ?? ''); ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Latitud *</label>
                            <input type="text" name="lat" id="lat" class="form-control"
                                value="<?php echo htmlspecialchars($paquete['lat_destino']); ?>" readonly required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Longitud *</label>
                            <input type="text" name="lon" id="lon" class="form-control"
                                value="<?php echo htmlspecialchars($paquete['lon_destino']); ?>" readonly required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Asignar Repartidor</label>
                        <select name="repartidor_id" class="form-select">
                            <option value="">Sin asignar</option>
                            <?php foreach ($repartidores as $rep): ?>
                                <option value="<?php echo $rep['id']; ?>" <?php echo ($paquete['repartidor_id'] == $rep['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($rep['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Estado del Paquete</label>
                        <select name="estado" class="form-select">
                            <option value="pendiente" <?php echo ($paquete['estado'] == 'pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="en_ruta" <?php echo ($paquete['estado'] == 'en_ruta') ? 'selected' : ''; ?>>En
                                Ruta</option>
                            <option value="entregado" <?php echo ($paquete['estado'] == 'entregado') ? 'selected' : ''; ?>>Entregado</option>
                            <option value="cancelado" <?php echo ($paquete['estado'] == 'cancelado') ? 'selected' : ''; ?>>Cancelado</option>
                        </select>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-save"></i> Guardar Cambios
                        </button>
                        <a href="paquetes.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Volver a Paquetes
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Mapa -->
        <div class="col-md-8 p-0">
            <div id="map"></div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    // Inicializar mapa con las coordenadas actuales del paquete
    const initialLat = <?php echo $paquete['lat_destino']; ?>;
    const initialLon = <?php echo $paquete['lon_destino']; ?>;

    const map = L.map('map').setView([initialLat, initialLon], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    // Marcador inicial
    let marker = L.marker([initialLat, initialLon]).addTo(map);

    // Actualizar coordenadas al hacer clic en el mapa
    map.on('click', function (e) {
        const lat = e.latlng.lat;
        const lon = e.latlng.lng;

        document.getElementById('lat').value = lat.toFixed(6);
        document.getElementById('lon').value = lon.toFixed(6);

        if (marker) {
            map.removeLayer(marker);
        }
        marker = L.marker([lat, lon]).addTo(map);

        // Geocodificación Inversa (Nominatim)
        const feedback = document.querySelector('textarea[name="direccion"]');
        const originalText = feedback.value;
        feedback.value = "Buscando dirección...";
        feedback.disabled = true;

        fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lon}`)
            .then(response => response.json())
            .then(data => {
                if (data && data.display_name) {
                    feedback.value = data.display_name;
                } else {
                    feedback.value = originalText; // Revertir si falla
                    console.warn("No address found");
                }
            })
            .catch(err => {
                console.error("Error geocoding:", err);
                feedback.value = originalText;
            })
            .finally(() => {
                feedback.disabled = false;
            });
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>