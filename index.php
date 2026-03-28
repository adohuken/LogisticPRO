<?php
require_once 'db/config.php';

$error = null;
$tracking_info = null;

if (isset($_GET['tracking'])) {
    $tracking_id = trim($_GET['tracking']);

    $stmt = $pdo->prepare("
SELECT p.*, u.nombre as repartidor_nombre
FROM paquetes p
LEFT JOIN usuarios u ON p.repartidor_id = u.id
WHERE p.tracking_id = ?
");
    $stmt->execute([$tracking_id]);
    $paquete = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($paquete) {
        // Obtener historial
        $stmt_hist = $pdo->prepare("SELECT * FROM historial_seguimiento WHERE paquete_id = ? ORDER BY fecha_actualizacion
DESC");
        $stmt_hist->execute([$paquete['id']]);
        $historial = $stmt_hist->fetchAll(PDO::FETCH_ASSOC);

        // Obtener foto de entrega si existe
        $foto_entrega = null;
        foreach ($historial as $evento) {
            if ($evento['foto_entrega']) {
                $foto_entrega = $evento['foto_entrega'];
                break;
            }
        }

        $tracking_info = [
            'paquete' => $paquete,
            'historial' => $historial,
            'foto_entrega' => $foto_entrega
        ];
    } else {
        $error = "No se encontró ningún paquete con ese ID.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rastreo - LogisticPRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="assets/css/modern.css">
    <style>
        .hero-section {
            padding: 4rem 0;
            text-align: center;
        }

        .tracking-input {
            max-width: 500px;
            margin: 0 auto;
            position: relative;
        }

        .tracking-input input {
            padding-right: 60px;
            height: 60px;
            font-size: 1.2rem;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid var(--glass-border);
            color: white;
            border-radius: 30px;
            padding-left: 30px;
        }

        .tracking-input button {
            position: absolute;
            right: 5px;
            top: 5px;
            height: 50px;
            width: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .timeline {
            position: relative;
            padding-left: 30px;
            border-left: 2px solid rgba(255, 255, 255, 0.1);
        }

        .timeline-item {
            position: relative;
            margin-bottom: 2rem;
        }

        .timeline-dot {
            position: absolute;
            left: -36px;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: var(--primary-color);
            border: 2px solid var(--dark-bg);
        }

        .timeline-item:first-child .timeline-dot {
            background: var(--accent-color);
            box-shadow: 0 0 10px var(--accent-color);
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-dark glass-nav">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="bi bi-box-seam-fill text-accent"></i> LogisticPRO
            </a>
            <a href="login.php" class="btn btn-glass btn-sm">Acceso Personal</a>
        </div>
    </nav>

    <div class="container">
        <div class="hero-section">
            <h1 class="display-4 fw-bold text-white mb-3">Rastrea tu envío</h1>
            <p class="text-white-50 mb-4">Ingresa tu número de guía para ver el estado en tiempo real</p>

            <form action="" method="GET" class="tracking-input">
                <input type="text" name="tracking" class="form-control" placeholder="Ej: PKG-123456"
                    value="<?php echo isset($_GET['tracking']) ? htmlspecialchars($_GET['tracking']) : ''; ?>" required>
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
            </form>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger bg-danger bg-opacity-25 text-white border-0 text-center max-w-md mx-auto">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($tracking_info): ?>
            <div class="row g-4">
                <div class="col-md-8">
                    <div class="card glass-card h-100">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h4 class="text-white mb-0">Estado del Envío</h4>
                                <span class="badge bg-primary rounded-pill px-3 py-2">
                                    <?php echo ucfirst($tracking_info['paquete']['estado']); ?>
                                </span>
                            </div>

                            <div class="timeline mt-4">
                                <?php foreach ($tracking_info['historial'] as $evento): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-dot"></div>
                                        <h5 class="text-white mb-1"><?php echo ucfirst($evento['estado_nuevo']); ?></h5>
                                        <p class="text-white-50 small mb-0">
                                            <?php echo date('d M Y, h:i A', strtotime($evento['fecha_actualizacion'])); ?>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <?php if ($tracking_info['foto_entrega']): ?>
                                <div class="mt-4">
                                    <h5 class="text-white mb-3">📸 Evidencia de Entrega</h5>
                                    <img src="uploads/entregas/<?php echo htmlspecialchars($tracking_info['foto_entrega']); ?>"
                                        class="img-fluid rounded-3 border border-secondary" alt="Prueba de entrega">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card glass-card h-100">
                        <div class="card-body p-0">
                            <div id="map" style="height: 300px; border-radius: 16px 16px 0 0;"></div>
                            <div class="p-4">
                                <h5 class="text-white mb-3">Detalles</h5>
                                <div class="mb-3">
                                    <label class="text-white-50 small">Destinatario</label>
                                    <div class="text-white fw-bold">
                                        <?php echo htmlspecialchars($tracking_info['paquete']['destinatario_nombre']); ?>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="text-white-50 small">Dirección</label>
                                    <div class="text-white">
                                        <?php echo htmlspecialchars($tracking_info['paquete']['direccion_destino']); ?>
                                    </div>
                                </div>
                                <?php if ($tracking_info['paquete']['repartidor_nombre']): ?>
                                    <div>
                                        <label class="text-white-50 small">Repartidor</label>
                                        <div class="text-white">
                                            <i class="bi bi-truck text-accent me-1"></i>
                                            <?php echo htmlspecialchars($tracking_info['paquete']['repartidor_nombre']); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
            <script>
                var lat = <?php echo $tracking_info['paquete']['lat_destino']; ?>;
                var lon = <?php echo $tracking_info['paquete']['lon_destino']; ?>;

                var map = L.map('map').setView([lat, lon], 14);
                L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);

                L.marker([lat, lon]).addTo(map)
                    .bindPopup("Destino de Entrega")
                    .openPopup();
            </script>
        <?php endif; ?>
    </div>

</body>

</html>