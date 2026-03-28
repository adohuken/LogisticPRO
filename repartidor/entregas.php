<?php
/**
 * Gestión de Entregas
 * 
 * Este archivo maneja el proceso de entrega final de los paquetes por parte del repartidor.
 * Proporciona la interfaz para capturar evidencias y confirmar la entrega.
 * 
 * Funcionalidades principales:
 * - Listado de paquetes en ruta o vista detallada de un paquete específico.
 * - Captura de evidencia fotográfica usando la cámara del dispositivo (WebRTC).
 * - Captura de firma digital del destinatario mediante un canvas táctil.
 * - Formulario para notas adicionales de entrega.
 * - Confirmación final que envía los datos al endpoint `actualizar_estado.php`.
 */
session_start();
require_once '../db/config.php';
require_once '../admin/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

require_permission('entregas');

$package_id = isset($_GET['id']) ? intval($_GET['id']) : null;

if ($package_id) {
    $stmt = $pdo->prepare("SELECT * FROM paquetes WHERE id = ? AND repartidor_id = ? AND estado IN ('asignado', 'en_ruta', 'retirado')");
    $stmt->execute([$package_id, $_SESSION['user_id']]);
    $paquetes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare("SELECT * FROM paquetes WHERE repartidor_id = ? AND estado IN ('asignado', 'en_ruta', 'retirado') ORDER BY fecha_creacion ASC");
    $stmt->execute([$_SESSION['user_id']]);
    $paquetes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<?php require_once 'includes/header.php'; ?>

<style>
    /* Entregas Specific Styles */
    .delivery-container {
        max-width: 800px;
        margin: 2rem auto;
        padding: 0 1rem;
    }

    .package-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
        border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .tracking-badge {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 25px;
        font-weight: 600;
    }

    .step-badge {
        background: #10b981;
        color: white;
        width: 35px;
        height: 35px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        margin-right: 0.5rem;
    }

    .delivery-step {
        background: #fff;
        border: 1px solid #e9ecef;
        padding: 1.5rem;
        border-radius: 10px;
        margin-bottom: 1.5rem;
    }

    .btn-deliver {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        border: none;
        color: white;
        padding: 0.75rem 2rem;
        border-radius: 25px;
        font-weight: 600;
    }

    .btn-deliver:hover {
        color: white;
    }

    .delivery-form {
        display: none;
    }

    .delivery-form.active {
        display: block;
    }
</style>

<?php require_once 'includes/navbar.php'; ?>

<div class="container-fluid p-0">
    <div class="delivery-container">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="fw-bold text-dark h3 mb-0"><i class="bi bi-box-seam me-2 text-primary"></i>Entregas</h1>
                <p class="text-secondary small mb-0">Gestiona tus entregas</p>
            </div>
            <a href="ruta.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>
        </div>

        <?php if (count($paquetes) > 0): ?>
            <?php foreach ($paquetes as $pkg): ?>
                <div class="package-card" id="package-<?php echo $pkg['id']; ?>">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                        <span class="tracking-badge">#<?php echo htmlspecialchars($pkg['tracking_id']); ?></span>
                        <button class="btn btn-sm btn-outline-primary"
                            onclick="window.open('https://www.google.com/maps/dir/?api=1&destination=<?php echo $pkg['lat_destino']; ?>,<?php echo $pkg['lon_destino']; ?>', '_blank')">
                            <i class="bi bi-map"></i> Navegar
                        </button>
                    </div>
                    <div class="mb-3">
                        <h5><i class="bi bi-person-circle text-primary"></i>
                            <?php echo htmlspecialchars($pkg['destinatario_nombre']); ?></h5>
                        <p class="text-muted mb-0"><i class="bi bi-geo-alt"></i>
                            <?php echo htmlspecialchars($pkg['direccion_destino']); ?></p>
                    </div>

                    <div class="delivery-form" id="form-<?php echo $pkg['id']; ?>">
                        <div class="delivery-step">
                            <h6 class="fw-bold mb-3"><span class="step-badge">1</span>Evidencia Fotográfica (Opcional)</h6>
                            <video id="camera-<?php echo $pkg['id']; ?>" autoplay playsinline class="w-100 rounded mb-2"
                                style="max-height:300px"></video>
                            <canvas id="canvas-<?php echo $pkg['id']; ?>" class="d-none"></canvas>
                            <img id="photo-<?php echo $pkg['id']; ?>" class="w-100 rounded mb-2 d-none"
                                style="max-height:300px" />
                            <div class="d-grid gap-2">
                                <button onclick="capturePhoto(<?php echo $pkg['id']; ?>)" class="btn btn-primary"
                                    id="capture-btn-<?php echo $pkg['id']; ?>"><i class="bi bi-camera"></i> Capturar
                                    Foto</button>
                                <button onclick="retakePhoto(<?php echo $pkg['id']; ?>)"
                                    class="btn btn-outline-secondary d-none" id="retake-btn-<?php echo $pkg['id']; ?>"><i
                                        class="bi bi-arrow-counterclockwise"></i> Tomar Otra Foto</button>
                            </div>
                        </div>
                        <div class="delivery-step">
                            <h6 class="fw-bold mb-3"><span class="step-badge">2</span>Firma del Destinatario</h6>
                            <canvas id="signature-<?php echo $pkg['id']; ?>" width="700" height="200" class="w-100 rounded"
                                style="border:2px dashed #ccc;cursor:crosshair;background:white"></canvas>
                            <button onclick="clearSignature(<?php echo $pkg['id']; ?>)"
                                class="btn btn-outline-secondary btn-sm mt-2"><i class="bi bi-eraser"></i> Limpiar
                                Firma</button>
                        </div>
                        <div class="delivery-step">
                            <h6 class="fw-bold mb-3"><span class="step-badge">3</span>Notas Adicionales (Opcional)</h6>
                            <textarea id="notes-<?php echo $pkg['id']; ?>" class="form-control" rows="3"
                                placeholder="Ej: Entregado a portero, dejado en recepción, etc."></textarea>
                        </div>
                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button onclick="cancelDelivery(<?php echo $pkg['id']; ?>)" class="btn btn-secondary"><i
                                    class="bi bi-x-circle"></i> Cancelar</button>
                            <button onclick="confirmDelivery(<?php echo $pkg['id']; ?>)" class="btn btn-deliver"
                                id="confirm-btn-<?php echo $pkg['id']; ?>"><i class="bi bi-check-circle"></i> Confirmar
                                Entrega</button>
                        </div>
                    </div>

                    <div id="start-btn-container-<?php echo $pkg['id']; ?>">
                        <div class="d-grid">
                            <button onclick="startDelivery(<?php echo $pkg['id']; ?>)" class="btn btn-deliver"><i
                                    class="bi bi-box-seam"></i> Iniciar Entrega</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-5 bg-white rounded" style="box-shadow:0 10px 30px rgba(0,0,0,0.2)">
                <i class="bi bi-check-circle-fill text-success" style="font-size:5rem"></i>
                <h3 class="fw-bold mt-3">¡Todo Entregado!</h3>
                <p class="text-muted">No tienes paquetes pendientes de entrega.</p>
                <a href="ruta.php" class="btn btn-primary mt-3"><i class="bi bi-map"></i> Ir a la Ruta</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    var streams = {}, photos = {}, currentLocation = { lat: 0, lon: 0 };

    if (navigator.geolocation) {
        navigator.geolocation.watchPosition(
            p => { currentLocation = { lat: p.coords.latitude, lon: p.coords.longitude }; },
            e => console.warn('Error GPS:', e)
        );
    }

    function startDelivery(id) {
        var btnContainer = document.getElementById('start-btn-container-' + id);
        var form = document.getElementById('form-' + id);

        if (btnContainer) btnContainer.style.display = 'none';
        if (form) form.classList.add('active');

        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
                .then(s => {
                    streams[id] = s;
                    var video = document.getElementById('camera-' + id);
                    if (video) video.srcObject = s;
                })
                .catch(e => {
                    console.warn("Error cámara:", e);
                    // No alertamos, es opcional
                });
        }

        setupSignaturePad(id);
    }

    function setupSignaturePad(id) {
        var canvas = document.getElementById('signature-' + id);
        if (!canvas) return;

        var ctx = canvas.getContext('2d'), isDrawing = false;

        function getPos(e) {
            var rect = canvas.getBoundingClientRect();
            var clientX = e.clientX || (e.touches ? e.touches[0].clientX : 0);
            var clientY = e.clientY || (e.touches ? e.touches[0].clientY : 0);
            return { x: clientX - rect.left, y: clientY - rect.top };
        }

        function start(e) {
            isDrawing = true;
            var pos = getPos(e);
            ctx.beginPath();
            ctx.moveTo(pos.x, pos.y);
        }

        function draw(e) {
            if (!isDrawing) return;
            e.preventDefault();
            var pos = getPos(e);
            ctx.lineTo(pos.x, pos.y);
            ctx.strokeStyle = '#000';
            ctx.lineWidth = 2;
            ctx.stroke();
        }

        function stop() { isDrawing = false; }

        canvas.addEventListener('mousedown', start);
        canvas.addEventListener('mousemove', draw);
        canvas.addEventListener('mouseup', stop);
        canvas.addEventListener('mouseout', stop);

        canvas.addEventListener('touchstart', start, { passive: false });
        canvas.addEventListener('touchmove', draw, { passive: false });
        canvas.addEventListener('touchend', stop);
    }

    function capturePhoto(id) {
        var video = document.getElementById('camera-' + id);
        var canvas = document.getElementById('canvas-' + id);
        var photo = document.getElementById('photo-' + id);

        if (video && canvas && photo) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            photos[id] = canvas.toDataURL('image/jpeg');
            photo.src = photos[id];
            photo.classList.remove('d-none');
            video.style.display = 'none';

            if (streams[id]) streams[id].getTracks().forEach(t => t.stop());

            document.getElementById('capture-btn-' + id).classList.add('d-none');
            document.getElementById('retake-btn-' + id).classList.remove('d-none');
        }
    }

    function retakePhoto(id) {
        var video = document.getElementById('camera-' + id);
        var photo = document.getElementById('photo-' + id);

        if (video && photo) {
            photo.classList.add('d-none');
            video.style.display = 'block';
            document.getElementById('capture-btn-' + id).classList.remove('d-none');
            document.getElementById('retake-btn-' + id).classList.add('d-none');

            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
                    .then(s => { streams[id] = s; video.srcObject = s; });
            }
        }
    }

    function clearSignature(id) {
        var canvas = document.getElementById('signature-' + id);
        if (canvas) canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
    }

    function cancelDelivery(id) {
        if (streams[id]) streams[id].getTracks().forEach(t => t.stop());
        document.getElementById('form-' + id).classList.remove('active');
        document.getElementById('start-btn-container-' + id).style.display = 'block';
    }

    function confirmDelivery(id) {
        // Foto es opcional
        var photoData = photos[id] || null;

        var canvas = document.getElementById('signature-' + id);
        var signature = null;

        if (canvas) {
            var ctx = canvas.getContext('2d');
            var signatureData = ctx.getImageData(0, 0, canvas.width, canvas.height).data;
            var isSignatureEmpty = !signatureData.some(c => c !== 0);
            if (!isSignatureEmpty) {
                signature = canvas.toDataURL('image/png');
            }
        }

        // Si no hay ni foto ni firma, pedir confirmación extra
        if (!photoData && !signature) {
            if (!confirm('No has capturado ni foto ni firma. ¿Estás seguro de confirmar la entrega sin evidencia?')) return;
        }

        var notes = document.getElementById('notes-' + id).value;
        var btn = document.getElementById('confirm-btn-' + id);

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Procesando...';

        fetch('actualizar_estado.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                paquete_id: id,
                estado: 'entregado',
                foto: photoData,
                firma: signature,
                notas: notes,
                lat: currentLocation.lat,
                lon: currentLocation.lon
            })
        }).then(r => r.json()).then(d => {
            if (d.success) {
                var card = document.getElementById('package-' + id);
                card.style.transition = 'all 0.5s ease';
                card.style.opacity = '0';
                setTimeout(() => {
                    card.remove();
                    if (document.querySelectorAll('.package-card').length <= 1) location.reload();
                }, 500);
            } else {
                alert('Error: ' + (d.message || 'Desconocido'));
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-check-circle"></i> Confirmar Entrega';
            }
        }).catch(e => {
            console.error(e);
            alert('Error de conexión');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle"></i> Confirmar Entrega';
        });
    }

    window.addEventListener('load', function () {
        const urlParams = new URLSearchParams(window.location.search);
        const packageId = urlParams.get('id');
        if (packageId) {
            setTimeout(() => {
                const packageElement = document.getElementById('package-' + packageId);
                if (packageElement) {
                    startDelivery(parseInt(packageId));
                    packageElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }, 500);
        }
    });
</script>
</body>

</html>