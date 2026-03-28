<?php
session_start();
require_once '../db/config.php';
require_once 'includes/functions.php';
require_permission('rutas', 'ver');

$paquetes = [];
$paquetes_entregados = [];
$last_location = null;
$repartidor_info = null;
$ruta_optimizada = null;
$ruta_historial = null;

// Obtener lista de repartidores
$repartidores = $pdo->query("SELECT id, nombre FROM usuarios WHERE rol = 'repartidor'")->fetchAll(PDO::FETCH_ASSOC);

$repartidor_id = isset($_GET['repartidor_id']) ? $_GET['repartidor_id'] : null;

if ($repartidor_id) {
    // Obtener info del repartidor
    $stmt = $pdo->prepare("SELECT nombre, email FROM usuarios WHERE id = ? AND rol = 'repartidor'");
    $stmt->execute([$repartidor_id]);
    $repartidor_info = $stmt->fetch(PDO::FETCH_ASSOC);

    // Obtener paquetes pendientes o en ruta para optimizar
    $stmt = $pdo->prepare("SELECT * FROM paquetes WHERE repartidor_id = ? AND estado IN ('pendiente', 'en_ruta')");
    $stmt->execute([$repartidor_id]);
    $paquetes_para_optimizar = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calcular ruta optimizada si hay paquetes
    if (count($paquetes_para_optimizar) > 0) {
        $ruta_optimizada = optimizarRutaMejorada($paquetes_para_optimizar);
        if ($ruta_optimizada) {
            $paquetes = $ruta_optimizada['paquetes_ordenados'];
        } else {
            $paquetes = $paquetes_para_optimizar;
        }
    }

    // Obtener TODOS los paquetes entregados ordenados cronológicamente
    $stmt = $pdo->prepare("
SELECT p.*, h.fecha_actualizacion as fecha_entrega
FROM paquetes p
JOIN historial_seguimiento h ON p.id = h.paquete_id
WHERE p.repartidor_id = ? AND p.estado = 'entregado' AND h.estado_nuevo = 'entregado'
ORDER BY h.fecha_actualizacion ASC
");
    $stmt->execute([$repartidor_id]);
    $paquetes_entregados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calcular geometría de la ruta histórica
    if (count($paquetes_entregados) > 0) {
        $ruta_historial = obtenerGeometriaRuta($paquetes_entregados);
    }

    // Obtener última ubicación conocida
    $stmt = $pdo->prepare("
SELECT h.latitud, h.longitud, h.fecha_actualizacion
FROM historial_seguimiento h
JOIN paquetes p ON h.paquete_id = p.id
WHERE p.repartidor_id = ?
ORDER BY h.fecha_actualizacion DESC
LIMIT 1
");
    $stmt->execute([$repartidor_id]);
    $last_location = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Función para obtener geometría sin reordenar (para historial)
function obtenerGeometriaRuta($paquetes)
{
    $coords = [];
    foreach ($paquetes as $pkg) {
        if (floatval($pkg['lat_destino']) != 0 && floatval($pkg['lon_destino']) != 0) {
            $coords[] = $pkg['lon_destino'] . ',' . $pkg['lat_destino'];
        }
    }

    if (count($coords) < 2)
        return null;
    $coords_string = implode(';', $coords);
    $url = "https://router.project-osrm.org/route/v1/driving/{$coords_string}?overview=full&geometries=geojson";
    $ctx = stream_context_create(['http' => ['timeout' => 3]]);
    $response = @file_get_contents($url, false, $ctx);

    if ($response !== false) {
        $data = json_decode($response, true);
        if (isset($data['code']) && $data['code'] === 'Ok') {
            return $data['routes'][0]['geometry'];
        }
    }
    return null;
}

// Algoritmo de optimización
function optimizarRutaMejorada($paquetes)
{
    if (count($paquetes) == 0)
        return null;
    if (count($paquetes) == 1) {
        return [
            'paquetes_ordenados' => $paquetes,
            'distancia_total' => 0,
            'tiempo_total' => 0,
            'geometria' => null
        ];
    }

    $n = count($paquetes);
    $distancias = [];

    for ($i = 0; $i < $n; $i++) {
        for ($j = 0; $j < $n; $j++) {
            if ($i == $j) {
                $distancias[$i][$j] = 0;
            } else {
                $lat1 = floatval($paquetes[$i]['lat_destino']);
                $lon1 = floatval($paquetes[$i]['lon_destino']);
                $lat2 = floatval($paquetes[$j]['lat_destino']);
                $lon2 = floatval($paquetes[$j]['lon_destino']);
                if (
                    $lat1 == 0 ||
                    $lon1 == 0 || $lat2 == 0 || $lon2 == 0
                ) {
                    $distancias[$i][$j] = 999999;
                } else {
                    $distancias[$i][$j] = calcularDistanciaHaversine($lat1, $lon1, $lat2, $lon2);
                }
            }
        }
    }
    $visitados = [];
    $orden = [];
    $actual = 0;
    $orden[] = $actual;
    $visitados[$actual] = true;
    while (count($orden) < $n) {
        $minDist = PHP_FLOAT_MAX;
        $siguiente = -1;
        for ($i = 0; $i < $n; $i++) {
            if (!isset($visitados[$i]) && $distancias[$actual][$i] < $minDist) {
                $minDist = $distancias[$actual][$i];
                $siguiente = $i;
            }
        }
        if ($siguiente != -1) {
            $orden[] = $siguiente;
            $visitados[$siguiente] = true;
            $actual = $siguiente;
        } else {
            for ($k = 0; $k < $n; $k++) {
                if
                (!isset($visitados[$k])) {
                    $orden[] = $k;
                    $visitados[$k] = true;
                }
            }
        }
    }
    $paquetes_ordenados = [];
    foreach ($orden as
        $idx) {
        $paquetes_ordenados[] = $paquetes[$idx];
    }
    $coords = [];
    foreach ($paquetes_ordenados as $pkg) {
        if
        (floatval($pkg['lat_destino']) != 0 && floatval($pkg['lon_destino']) != 0) {
            $coords[] = $pkg['lon_destino'] . ',' .
                $pkg['lat_destino'];
        }
    }
    $geometria = null;
    $distancia = 0;
    $tiempo = 0;
    if (count($coords) >= 2) {
        $coords_string = implode(';', $coords);
        $url = "https://router.project-osrm.org/route/v1/driving/{$coords_string}?overview=full&geometries=geojson";

        $ctx = stream_context_create(['http' => ['timeout' => 3]]);
        $response = @file_get_contents($url, false, $ctx);

        if ($response !== false) {
            $data = json_decode($response, true);
            if (isset($data['code']) && $data['code'] === 'Ok') {
                $geometria = $data['routes'][0]['geometry'];
                $distancia = round($data['routes'][0]['distance'] / 1000, 2);
                $tiempo = round($data['routes'][0]['duration'] / 60, 0);
            }
        }
    }

    return [
        'paquetes_ordenados' => $paquetes_ordenados,
        'distancia_total' => $distancia,
        'tiempo_total' => $tiempo,
        'geometria' => $geometria
    ];
}

function calcularDistanciaHaversine($lat1, $lon1, $lat2, $lon2)
{
    $radioTierra = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon /
        2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $radioTierra * $c;
}

$total_paquetes = count($paquetes);
$total_entregados = count($paquetes_entregados);
$total_asignados = $total_paquetes + $total_entregados;
$progreso = $total_asignados > 0 ? round(($total_entregados / $total_asignados) * 100) : 0;

$paquetes_json = json_encode($paquetes);
$paquetes_entregados_json = json_encode($paquetes_entregados);
$last_location_json = json_encode($last_location);
$geometria_json = isset($ruta_optimizada['geometria']) ? json_encode($ruta_optimizada['geometria']) : 'null';
$geometria_historial_json = $ruta_historial ? json_encode($ruta_historial) : 'null';
?>
<?php include 'includes/header.php'; ?>

<!-- Custom Styles for Structured Tech Layout -->
<style>
    body {
        overflow: hidden;
        background: #f8f9fa;
    }

    .layout-container {
        height: 100vh;
        display: flex;
        flex-direction: column;
    }

    .main-area {
        flex: 1;
        display: flex;
        overflow: hidden;
        height: calc(100vh - 60px);
    }

    .sidebar-panel {
        width: 380px;
        background: white;
        border-right: 1px solid #e0e0e0;
        display: flex;
        flex-direction: column;
        z-index: 1000;
        box-shadow: 2px 0 5px rgba(0, 0, 0, 0.02);
    }

    /* Sidebar Header with Gradient */
    .sidebar-header {
        padding: 1.5rem;
        background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
    }

    /* Driver Name Emphasis */
    .driver-name-display {
        font-family: 'Outfit', sans-serif;
        font-weight: 800;
        font-size: 1.4rem;
        color: var(--primary-color, #6f42c1);
        display: block;
        margin-bottom: 0.25rem;
    }

    /* Custom Form Select */
    .form-select-driver {
        background-color: transparent;
        border: 1px solid #dee2e6;
        font-size: 0.9rem;
        border-radius: 8px;
        padding: 0.5rem 0.75rem;
        transition: all 0.2s;
        color: #212529; /* Explicitly dark text */
    }
    .form-select-driver:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem rgba(111, 66, 193, 0.15);
        color: #212529;
    }
    .form-select-driver option {
        color: #212529;
    }

    /* Stats Row Enhanced */
    .stat-row {
        background: white;
        padding: 1.25rem 1rem;
        margin: 1rem 1rem 0 1rem;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.03);
        border: 1px solid rgba(0,0,0,0.04);
        display: flex;
        justify-content: space-around;
        text-align: center;
    }
    
    .stat-item h5 {
        font-weight: 800;
        margin-bottom: 2px;
        color: var(--primary-color, #6f42c1); /* Solid color fallback */
        font-size: 1.3rem;
        margin: 0;
    }

    .stat-item small {
        font-size: 0.65rem;
        color: #6c757d;
        font-weight: 700;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }

    .sidebar-content {
        flex: 1;
        overflow-y: auto;
        padding-top: 1rem;
    }

    .package-card {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid #f0f0f0;
        cursor: pointer;
        transition: background 0.2s, border-left 0.2s;
        border-left: 4px solid transparent;
    }

    .package-card:hover {
        background: #f9fafb;
    }


    .package-card.active {
        background: linear-gradient(to right, rgba(16, 185, 129, 0.1), transparent);
        border-left: 4px solid #10b981;
    }

    .package-card.pendiente {
        border-left-color: #ffc107;
    }

    .package-card.en_ruta {
        border-left-color: #0dcaf0;
    }

    .package-card.entregado {
        border-left-color: #198754;
        opacity: 0.7;
    }

    .tracking-id {
        font-family: 'Courier New', monospace;
        font-weight: 700;
        letter-spacing: -0.5px;
    }

    /* Map Area */
    .map-wrapper {
        flex: 1;
        position: relative;
    }

    #map {
        height: 100%;
        width: 100%;
    }

    /* Responsive */
    @media (max-width: 992px) {
        .main-area {
            flex-direction: column;
        }

        .sidebar-panel {
            width: 100%;
            height: 40vh;
            order: 2;
        }

        .map-wrapper {
            height: 60vh;
            order: 1;
        }
    }
</style>

<!-- Navbar -->
<?php include 'includes/navbar.php'; ?>

<div class="container-fluid p-0">
    <div class="row g-0">

        <!-- Left Sidebar: Controls & List -->
        <div class="col-lg-3 col-xl-3 d-flex flex-column bg-white border-end vh-100 sidebar-panel-container"
            style="max-width: 400px; height: calc(100vh - 76px) !important;">

            <div class="sidebar-header">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="text-uppercase text-muted fw-bold small m-0 ls-1"><i
                            class="bi bi-map-fill text-primary me-2"></i>Monitor</h6>
                    <span class="badge bg-light text-primary border border-primary-subtle rounded-pill px-3">En
                        Vivo</span>
                </div>

                <?php if ($repartidor_id && $repartidor_info): ?>
                    <!-- Highlighted Driver Name -->
                    <div class="mb-3">
                        <span class="text-muted small d-block mb-1">Repartidor Activo</span>
                        <h2 class="driver-name-display mb-0">
                            <?php echo htmlspecialchars($repartidor_info['nombre']); ?>
                        </h2>
                    </div>
                <?php else: ?>
                    <div class="mb-3">
                        <h2 class="text-muted fw-light mb-0">Seleccionar...</h2>
                    </div>
                <?php endif; ?>

                <form method="GET" action="">
                    <select name="repartidor_id" class="form-select form-select-driver w-100"
                        onchange="this.form.submit()">
                        <option value="">Cambiar Repartidor...</option>
                        <?php foreach ($repartidores as $rep): ?>
                            <option value="<?php echo $rep['id']; ?>" <?php echo ($repartidor_id == $rep['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($rep['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <?php if ($repartidor_id && $repartidor_info): ?>
                <!-- Quick Stats (Floating Card Style) -->
                <div class="mx-3 mt-n2 position-relative" style="z-index: 10;">
                    <div class="stat-row">
                        <div class="stat-item">
                            <h5><?php echo $progreso; ?>%</h5>
                            <small>PROGRESO</small>
                        </div>
                        <div class="stat-item border-start border-end px-3">
                            <h5><?php echo $total_entregados; ?>/<?php echo $total_asignados; ?></h5>
                            <small>ENTREGAS</small>
                        </div>
                        <div class="stat-item">
                            <h5><?php echo count($paquetes); ?></h5>
                            <small>PENDIENTES</small>
                        </div>
                    </div>
                </div>

                <!-- Search/Tools -->
                <div class="px-3 pt-4 pb-2">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="searchRoute" class="form-control bg-light border-start-0 ps-0"
                            placeholder="Buscar paquete...">
                    </div>
                </div>

                <!-- Scrollable List -->
                <div class="sidebar-content custom-scrollbar px-0">

                    <?php if (count($paquetes) == 0 && count($paquetes_entregados) == 0): ?>
                        <div class="text-center p-5 text-muted opacity-50">
                            <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                            <span class="small fw-bold text-uppercase">Sin asignaciones</span>
                        </div>
                    <?php endif; ?>

                    <!-- Pendientes -->
                    <?php foreach ($paquetes as $index => $pkg): ?>
                        <div class="package-card <?php echo $pkg['estado']; ?> route-stop"
                            data-lat="<?php echo $pkg['lat_destino']; ?>" data-lon="<?php echo $pkg['lon_destino']; ?>">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="badge bg-primary rounded-circle"
                                    style="width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:0.75rem"><?php echo $index + 1; ?></span>
                                <span
                                    class="badge bg-light text-dark border tracking-id"><?php echo $pkg['tracking_id']; ?></span>
                            </div>
                            <h6 class="mb-0 text-dark fw-bold destinatario-nombre">
                                <?php echo htmlspecialchars($pkg['destinatario_nombre']); ?>
                            </h6>
                            <small class="text-muted d-block text-truncate direccion-destino"><i class="bi bi-geo-alt"></i>
                                <?php echo htmlspecialchars($pkg['direccion_destino']); ?></small>
                        </div>
                    <?php endforeach; ?>

                    <!-- Header Entregados -->
                    <?php if (count($paquetes_entregados) > 0): ?>
                        <div class="p-2 bg-light border-top border-bottom fw-bold text-success small text-uppercase mt-2 ps-3">
                            <i class="bi bi-check-all"></i> Completados
                        </div>
                        <?php foreach ($paquetes_entregados as $pkg): ?>
                            <div class="package-card entregado route-stop" data-lat="<?php echo $pkg['lat_destino']; ?>"
                                data-lon="<?php echo $pkg['lon_destino']; ?>">
                                <div class="d-flex justify-content-between mb-1">
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                    <span
                                        class="text-muted small"><?php echo date('H:i', strtotime($pkg['fecha_entrega'])); ?></span>
                                </div>
                                <h6 class="mb-0 text-muted text-decoration-line-through">
                                    <?php echo htmlspecialchars($pkg['destinatario_nombre']); ?>
                                </h6>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                </div>
            <?php else: ?>
                <div class="d-flex flex-column align-items-center justify-content-center h-100 text-muted p-4 text-center">
                    <img src="../assets/img/select-driver.svg" alt="" style="width: 120px; opacity: 0.5" class="mb-3">
                    <!-- Placeholder if exists, else icon -->
                    <i class="bi bi-cursor-fill display-4 mb-3 opacity-25"></i>
                    <p>Selecciona un repartidor del menú superior para cargar su ruta.</p>
                </div>
            <?php endif; ?>

        </div>

        <!-- Right Area: Map -->
        <div class="col-lg-9 col-xl-9 p-0 position-relative" style="height: calc(100vh - 76px) !important;">
            <div id="map"></div>

            <!-- Map Overlay Info (Optional) -->
            <?php if ($ruta_optimizada && $ruta_optimizada['distancia_total'] > 0): ?>
                <div class="position-absolute top-0 end-0 m-3 p-3 bg-white shadow-sm rounded-3"
                    style="z-index:900; min-width: 200px;">
                    <small class="text-muted d-block text-uppercase fw-bold" style="font-size:0.7rem">Estimación</small>
                    <div class="d-flex align-items-center justify-content-between mt-2">
                        <div>
                            <span
                                class="d-block h5 mb-0 fw-bold text-dark"><?php echo $ruta_optimizada['distancia_total']; ?>
                                km</span>
                            <small class="text-muted">Distancia</small>
                        </div>
                        <div class="text-end">
                            <span class="d-block h5 mb-0 fw-bold text-dark"><?php echo $ruta_optimizada['tiempo_total']; ?>
                                min</span>
                            <small class="text-muted">Tiempo</small>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    // Adjust layout for mobile
    function adjustLayout() {
        const sidebar = document.querySelector('.sidebar-panel-container');
        const mapContainer = document.querySelector('.col-lg-9');
        if (window.innerWidth < 992) {
            sidebar.style.height = 'auto';
            sidebar.style.maxHeight = '40vh';
            mapContainer.style.height = '60vh';
        } else {
            sidebar.style.height = 'calc(100vh - 76px)';
            mapContainer.style.height = 'calc(100vh - 76px)';
        }
    }
    window.addEventListener('resize', adjustLayout);
    adjustLayout();

    <?php if ($repartidor_id): ?>

        var paquetes = <?php echo $paquetes_json ?: '[]'; ?>;
        var paquetesEntregados = <?php echo $paquetes_entregados_json ?: '[]'; ?>;
        var lastLocation = <?php echo $last_location_json ?: 'null'; ?>;
        var geometria = <?php echo $geometria_json ?: 'null'; ?>;
        var geometriaHistorial = <?php echo $geometria_historial_json ?: 'null'; ?>;

        var map = L.map('map').setView([12.1364, -86.2514], 12);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        var truckIcon = L.divIcon({
            html: '<div style="background-color: #4f46e5; width: 35px; height: 35px; border-radius: 50%; border: 3px solid white; display: flex; align-items: center; justify-content: center; font-size: 18px; box-shadow: 0 3px 6px rgba(0,0,0,0.4);">🚛</div>',
            iconSize: [35, 35],
            className: ''
        });

        var pkgEntregadoIcon = L.divIcon({
            html: '<div style="background-color: #10b981; width: 25px; height: 25px; border-radius: 50%; border: 2px solid white; display: flex; align-items: center; justify-content: center; font-weight: bold; color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.3); opacity: 0.7;">✓</div>',
            iconSize: [25, 25],
            className: ''
        });

        // Ruta histórica (gris punteado)
        if (geometriaHistorial) {
            L.geoJSON(geometriaHistorial, {
                style: { color: '#6c757d', weight: 4, opacity: 0.6, dashArray: '5, 5' }
            }).addTo(map);
        }

        // Ruta futura (azul sólido)
        if (geometria) {
            L.geoJSON(geometria, {
                style: { color: '#0d6efd', weight: 5, opacity: 0.7 }
            }).addTo(map);
        }

        // Agregar marcadores numerados (Pendientes)
        paquetes.forEach(function (pkg, index) {
            var lat = parseFloat(pkg.lat_destino);
            var lon = parseFloat(pkg.lon_destino);

            if (isNaN(lat) || isNaN(lon) || lat === 0 || lon === 0) return;

            var icon = L.divIcon({
                className: 'custom-div-icon',
                html: "<div style='background-color:#0d6efd;color:white;border-radius:50%;width:30px;height:30px;display:flex;align-items:center;justify-content:center;font-weight:bold;border:2px solid white;'>" + (index + 1) + "</div>",
                iconSize: [30, 30],
                iconAnchor: [15, 15]
            });

            L.marker([lat, lon], { icon: icon })
                .addTo(map)
                .bindPopup(
                    "<b>#" + (index + 1) + " - " + pkg.tracking_id + "</b><br>" +
                    pkg.destinatario_nombre + "<br>" +
                    pkg.direccion_destino
                );
        });

        // Agregar paquetes entregados
        paquetesEntregados.forEach(function (pkg) {
            var lat = parseFloat(pkg.lat_destino);
            var lon = parseFloat(pkg.lon_destino);
            if (isNaN(lat) || isNaN(lon) || lat === 0 || lon === 0) return;

            L.marker([lat, lon], { icon: pkgEntregadoIcon })
                .addTo(map)
                .bindPopup("<b>✅ ENTREGADO</b><br>" + pkg.tracking_id + "<br><small>" + pkg.fecha_entrega + "</small>");
        });

        // Agregar última ubicación
        if (lastLocation) {
            L.marker([lastLocation.latitud, lastLocation.longitud], { icon: truckIcon })
                .addTo(map)
                .bindPopup("<b>🚛 Repartidor</b><br>" + lastLocation.fecha_actualizacion);
        }

        // Ajustar vista al contenido
        var allPoints = [];
        paquetes.forEach(p => {
            if (p.lat_destino && p.lon_destino) {
                var lat = parseFloat(p.lat_destino);
                var lon = parseFloat(p.lon_destino);
                if (!isNaN(lat) && !isNaN(lon) && lat !== 0 && lon !== 0) {
                    allPoints.push([lat, lon]);
                }
            }
        });
        paquetesEntregados.forEach(p => {
            if (p.lat_destino && p.lon_destino) {
                var lat = parseFloat(p.lat_destino);
                var lon = parseFloat(p.lon_destino);
                if (!isNaN(lat) && !isNaN(lon) && lat !== 0 && lon !== 0) {
                    allPoints.push([lat, lon]);
                }
            }
        });
        if (lastLocation && lastLocation.latitud && lastLocation.longitud) {
            var lat = parseFloat(lastLocation.latitud);
            var lon = parseFloat(lastLocation.longitud);
            if (!isNaN(lat) && !isNaN(lon) && lat !== 0 && lon !== 0) {
                allPoints.push([lat, lon]);
            }
        }

        console.log('Total points for fitBounds:', allPoints.length);
        console.log('Points:', allPoints);

        if (allPoints.length > 0) {
            map.fitBounds(allPoints, { padding: [50, 50] });
        }

        // Funcionalidad de búsqueda
        const searchInput = document.getElementById('searchRoute');
        if (searchInput) {
            searchInput.addEventListener('input', function (e) {
                const searchTerm = e.target.value.toLowerCase();
                const routeStops = document.querySelectorAll('.route-stop');
                let visibleCount = 0;

                routeStops.forEach(stop => {
                    const trackingId = stop.querySelector('.tracking-id').textContent.toLowerCase();
                    const destinatario = stop.querySelector('.destinatario-nombre').textContent.toLowerCase();
                    const direccion = stop.querySelector('.direccion-destino').textContent.toLowerCase();

                    if (trackingId.includes(searchTerm) || destinatario.includes(searchTerm) || direccion.includes(searchTerm)) {
                        stop.style.display = '';
                        visibleCount++;
                    } else {
                        stop.style.display = 'none';
                    }
                });

                document.getElementById('routeCounter').textContent = visibleCount;
            });
        }

        // Click en parada para centrar mapa
        document.querySelectorAll('.route-stop, .package-item.entregado').forEach(item => {
            item.addEventListener('click', function () {
                const lat = parseFloat(this.dataset.lat);
                const lon = parseFloat(this.dataset.lon);

                if (!isNaN(lat) && !isNaN(lon) && lat !== 0 && lon !== 0) {
                    map.setView([lat, lon], 16, {
                        animate: true,
                        duration: 0.5
                    });

                    // Highlight temporal
                    this.style.backgroundColor = 'rgba(13, 110, 253, 0.1)';
                    setTimeout(() => {
                        this.style.backgroundColor = '';
                    }, 1000);
                }
            });
        });

    <?php endif; ?>
</script>
</body>

</html>