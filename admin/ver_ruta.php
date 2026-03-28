<?php
session_start();
require_once '../db/config.php';
require_once 'includes/functions.php';
require_permission('ver-ruta', 'ver');

$paquetes = [];
$paquetes_entregados = [];
$last_location = null;
$repartidor_info = null;
$ruta_optimizada = null;
$ruta_historial = null;

// Obtener lista de repartidores y ID seleccionado
$repartidor_id = null;

if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'repartidor') {
    // Si es repartidor, restricción forzada a sí mismo
    $stmt = $pdo->prepare("SELECT id, nombre FROM usuarios WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $repartidores = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $repartidor_id = $_SESSION['user_id'];
} else {
    // Si es admin, puede ver a todos y seleccionar
    $repartidores = $pdo->query("SELECT id, nombre FROM usuarios WHERE rol = 'repartidor'")->fetchAll(PDO::FETCH_ASSOC);
    $repartidor_id = isset($_GET['repartidor_id']) ? $_GET['repartidor_id'] : null;
}

if ($repartidor_id) {
    // Obtener info del repartidor
    $stmt = $pdo->prepare("SELECT nombre, email FROM usuarios WHERE id = ? AND rol = 'repartidor'");
    $stmt->execute([$repartidor_id]);
    $repartidor_info = $stmt->fetch(PDO::FETCH_ASSOC);

    // Obtener paquetes pendientes con orden
    $stmt = $pdo->prepare("SELECT * FROM paquetes WHERE repartidor_id = ? AND estado IN ('pendiente', 'en_ruta') ORDER BY orden_visita ASC, fecha_creacion ASC");
    $stmt->execute([$repartidor_id]);
    $paquetes_para_optimizar = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Detectar orden manual (si orden_visita es válido y bajo)
    $usar_orden_manual = false;
    if (count($paquetes_para_optimizar) > 0) {
        // Si el primero tiene orden < 9000, asumimos que se guardó
        if (isset($paquetes_para_optimizar[0]['orden_visita']) && $paquetes_para_optimizar[0]['orden_visita'] < 9000) {
            $usar_orden_manual = true;
        }
    }

    // Calcular ruta
    if (count($paquetes_para_optimizar) > 0) {
        if ($usar_orden_manual) {
            $ruta_optimizada = calcularRutaSinReordenar($paquetes_para_optimizar);
        } else {
            $ruta_optimizada = optimizarRutaMejorada($paquetes_para_optimizar);
        }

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

// Función para calcular ruta basada en el orden existente (Manual)
function calcularRutaSinReordenar($paquetes)
{
    if (count($paquetes) == 0)
        return null;

    $coords = [];
    foreach ($paquetes as $pkg) {
        if (floatval($pkg['lat_destino']) != 0 && floatval($pkg['lon_destino']) != 0) {
            $coords[] = $pkg['lon_destino'] . ',' . $pkg['lat_destino'];
        }
    }

    $distancia = 0;
    $tiempo = 0;
    $geometria = null;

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
        'paquetes_ordenados' => $paquetes,
        'distancia_total' => $distancia,
        'tiempo_total' => $tiempo,
        'geometria' => $geometria
    ];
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
        background: #f4f7fe;
        /* Light background for contrast */
    }

    /* Main Content Wrapper - Pushes content right of the Sidebar */
    .main-content-wrapper {
        margin-left: 290px;
        /* Increased to match sidebar exactly */
        width: calc(100% - 290px);
        height: 100vh;
        display: flex;
        flex-direction: column;
    }

    /* The 'Gap' the user wanted - Padding around the actual content modules */
    .module-container {
        padding: 30px;
        display: flex;
        gap: 25px;
        flex: 1;
        /* Robust flex filling */
        height: 100%;
        overflow: hidden;
        position: relative;
    }

    /* 1. Monitor Panel (Fixed Width) */
    .monitor-panel {
        width: 380px;
        min-width: 380px;
        background: white;
        border-radius: 20px !important;
        box-shadow: 0px 4px 20px rgba(0, 0, 0, 0.05);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        border: none;
        height: 100%;
        z-index: 10;
    }

    /* 2. Map Panel (Fills remaining space) */
    .map-panel {
        flex: 1;
        /* Grow to fill space */
        background: white;
        border-radius: 20px !important;
        box-shadow: 0px 4px 20px rgba(0, 0, 0, 0.05);
        overflow: hidden;
        position: relative;
        height: 100%;
        z-index: 5;
        /* Ensure it's below monitor if overlap, but visible */
    }

    /* Sidebar Header */
    .sidebar-header {
        padding: 1.5rem;
        background: white;
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
    }

    /* Mobile Responsive */
    @media (max-width: 992px) {
        .main-content-wrapper {
            margin-left: 0;
            width: 100%;
        }

        .module-container {
            flex-direction: column;
            padding: 10px;
        }

        .monitor-panel {
            width: 100%;
            height: 40vh;
        }

        .map-panel {
            width: 100%;
            height: 60vh;
        }
    }

    /* --- Existing Utility Styles Preserved --- */

    /* Driver Select */
    .driver-select-custom {
        background-color: transparent !important;
        background-image: none !important;
        border: none !important;
        box-shadow: none !important;
        font-family: 'Outfit', sans-serif;
        font-weight: 800;
        font-size: 1.6rem;
        color: #1b2559 !important;
        padding: 0;
        cursor: pointer;
        outline: none !important;
        width: 100%;
        display: block;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%231b2559' stroke-linecap='round' stroke-linejoin='round' stroke-width='3' d='m2 5 6 6 6-6'/%3e%3c/svg%3e") !important;
        background-repeat: no-repeat !important;
        background-position: right center !important;
        background-size: 16px 12px !important;
    }

    .driver-select-custom:focus {
        outline: none;
    }

    /* Stats Row */
    .stat-row {
        background: #F4F7FE;
        padding: 1rem;
        margin: 0.5rem 1.5rem 1rem 1.5rem;
        border-radius: 16px;
        display: flex;
        justify-content: space-around;
        align-items: center;
        text-align: center;
    }

    .stat-item h5 {
        font-weight: 800;
        margin: 0;
        color: #1b2559;
        font-size: 1.2rem;
    }

    .stat-item small {
        font-size: 0.65rem;
        color: #707EAE;
        font-weight: 700;
        text-transform: uppercase;
        margin-top: 4px;
        display: block;
    }

    /* Package List */
    .sidebar-content {
        flex: 1;
        overflow-y: auto;
        padding-top: 0.5rem;
    }

    .package-card {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid #f0f0f0;
        cursor: pointer;
        transition: 0.2s;
        background: white;
    }

    .package-card:hover {
        background: #F4F7FE;
    }

    .package-card.active {
        border-left: 44px solid #4318FF;
        background: linear-gradient(90deg, rgba(67, 24, 255, 0.05), transparent);
    }

    .package-card h6 {
        color: #1b2559;
        font-weight: 700;
    }

    .package-card small {
        color: #707EAE;
    }

    .tracking-id {
        font-family: monospace;
        letter-spacing: -0.5px;
        color: #2B3674;
        background: #F4F7FE;
        font-weight: 700;
    }

    /* Map Specifics */
    #map {
        width: 100%;
        height: 100%;
        border-radius: 20px;
        min-height: 400px;
        /* Fallback height */
        z-index: 1;
    }

    .leaflet-popup-content-wrapper {
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    }

    /* Scrollbar */
    .custom-scrollbar::-webkit-scrollbar {
        width: 6px;
    }

    .custom-scrollbar::-webkit-scrollbar-track {
        background: transparent;
    }

    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 10px;
    }
</style>

<!-- Navbar -->
<?php include 'includes/navbar.php'; ?>

<!-- MAIN LAYOUT WRAPPER -->
<div class="main-content-wrapper">

    <div class="module-container">

        <!-- 1. MONITOR PANEL -->
        <div class="monitor-panel">

            <div class="sidebar-header">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="text-uppercase text-muted fw-bold small m-0 ls-1" style="color: #a3aed0 !important;">
                        <i class="bi bi-map-fill text-primary me-2"></i>Monitor
                    </h6>
                    <span class="badge bg-white text-success shadow-sm border px-3 rounded-pill">En Vivo</span>
                </div>

                <div class="mt-2">
                    <span class="small d-block mb-1 fw-bold" style="color: #1b2559 !important;">Repartidor Activo</span>
                    <?php if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'repartidor'): ?>
                        <form method="GET" action="">
                            <select name="repartidor_id" class="driver-select-custom w-100" onchange="this.form.submit()">
                                <option value="">Seleccione Repartidor</option>
                                <?php foreach ($repartidores as $rep): ?>
                                    <option value="<?php echo $rep['id']; ?>" <?php echo ($repartidor_id == $rep['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($rep['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    <?php else: ?>
                        <h2 class="driver-name-display mb-0"><?php echo htmlspecialchars($repartidor_info['nombre']); ?>
                        </h2>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($repartidor_id && $repartidor_info): ?>
                <!-- Stats -->
                <div class="position-relative" style="z-index: 10;">
                    <div class="stat-row">
                        <div class="stat-item position-relative">
                            <h5><?php echo $progreso; ?>%</h5><small>PROGRESO</small>
                            <div class="position-absolute end-0 top-50 translate-middle-y bg-secondary opacity-25"
                                style="width:1px; height: 70%;"></div>
                        </div>
                        <div class="stat-item position-relative px-3">
                            <h5><?php echo $total_entregados; ?>/<?php echo $total_asignados; ?></h5><small>ENTREGAS</small>
                        </div>
                        <div class="stat-item">
                            <h5><?php echo count($paquetes); ?></h5><small>PENDIENTES</small>
                        </div>
                    </div>
                </div>

                <!-- Search -->
                <div class="px-3 pb-2">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="searchRoute" class="form-control bg-light border-start-0 ps-0"
                            placeholder="Buscar paquete...">
                    </div>
                </div>

                <!-- List Content -->
                <div class="sidebar-content custom-scrollbar px-0">
                    <?php if (count($paquetes) == 0 && count($paquetes_entregados) == 0): ?>
                        <div class="text-center p-5 text-muted opacity-50">
                            <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                            <span class="small fw-bold text-uppercase">Sin asignaciones</span>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($paquetes as $index => $pkg): ?>
                        <?php 
                        $has_coords = (floatval($pkg['lat_destino']) != 0 && floatval($pkg['lon_destino']) != 0);
                        ?>
                        <div class="package-card <?php echo $pkg['estado']; ?> route-stop" 
                            data-lat="<?php echo $pkg['lat_destino']; ?>" 
                            data-lon="<?php echo $pkg['lon_destino']; ?>"
                            style="<?php echo $has_coords ? '' : 'border-right: 3px solid #ffc107;'; ?>">
                            
                            <div class="d-flex justify-content-between mb-1">
                                <span class="badge bg-primary rounded-circle" style="width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:0.75rem"><?php echo $index + 1; ?></span>
                                <span class="badge bg-light text-dark border tracking-id"><?php echo $pkg['tracking_id']; ?></span>
                            </div>
                            
                            <h6 class="mb-0 text-dark fw-bold destinatario-nombre"><?php echo htmlspecialchars($pkg['destinatario_nombre']); ?></h6>
                            
                            <?php if ($has_coords): ?>
                                <small class="text-muted d-block text-truncate direccion-destino">
                                    <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($pkg['direccion_destino']); ?>
                                </small>
                            <?php else: ?>
                                <small class="text-warning fw-bold d-block mt-1">
                                    <i class="bi bi-exclamation-triangle-fill"></i> Sin coordenadas GPS
                                </small>
                                <small class="text-muted d-block text-truncate" style="opacity: 0.7;">
                                    <?php echo htmlspecialchars($pkg['direccion_destino']); ?>
                                </small>
                            <?php endif; ?>
                            
                        </div>
                    <?php endforeach; ?>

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
                    <i class="bi bi-cursor-fill display-4 mb-3 opacity-25"></i>
                    <p>Selecciona un repartidor para cargar ruta.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- 2. MAP PANEL -->
        <div class="map-panel">
            <div id="map"></div>
            <?php if ($ruta_optimizada && $ruta_optimizada['distancia_total'] > 0): ?>
                <div class="position-absolute top-0 end-0 m-3 p-3 bg-white shadow-sm rounded-3"
                    style="z-index:900; min-width: 200px;">
                    <small class="d-block text-uppercase fw-bold text-muted" style="font-size:0.7rem;">Estimación</small>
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
    // Adjust layout for mobile
    function adjustLayout() {
        const sidebar = document.querySelector('.monitor-panel');
        const mapContainer = document.querySelector('.map-panel');

        if (!sidebar || !mapContainer) return; // Safety check

        if (window.innerWidth < 992) {
            sidebar.style.height = 'auto'; // Let CSS handle it
            mapContainer.style.height = '60vh'; // Force height on mobile
        } else {
            // Desktop: Let CSS handle 100% height
            sidebar.style.height = '';
            mapContainer.style.height = '';
        }
    }
    window.addEventListener('resize', adjustLayout);
    // adjustLayout(); // CSS handles this better now, removing forced call or keeping it safe

    <?php if ($repartidor_id): ?>

        var paquetes = <?php echo $paquetes_json ?: '[]'; ?>;
        var paquetesEntregados = <?php echo $paquetes_entregados_json ?: '[]'; ?>;
        var lastLocation = <?php echo $last_location_json ?: 'null'; ?>;
        var geometria = <?php echo $geometria_json ?: 'null'; ?>;
        var geometriaHistorial = <?php echo $geometria_historial_json ?: 'null'; ?>;

        var map = L.map('map').setView([12.1364, -86.2514], 12);

        // Fix for Flexbox layout rendering
        setTimeout(function () {
            map.invalidateSize();
        }, 500);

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
            try {
                L.geoJSON(geometriaHistorial, {
                    style: { color: '#6c757d', weight: 4, opacity: 0.6, dashArray: '5, 5' }
                }).addTo(map);
            } catch (e) {
                console.warn('Error cargando geometría historial:', e);
            }
        }

        // Ruta futura (azul sólido)
        if (geometria) {
            try {
                L.geoJSON(geometria, {
                    style: { color: '#0d6efd', weight: 5, opacity: 0.7 }
                }).addTo(map);
            } catch (e) {
                console.warn('Error cargando geometría:', e);
            }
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
        if (lastLocation && lastLocation.latitud && lastLocation.longitud) {
            var lastLat = parseFloat(lastLocation.latitud);
            var lastLon = parseFloat(lastLocation.longitud);
            if (!isNaN(lastLat) && !isNaN(lastLon) && lastLat !== 0 && lastLon !== 0) {
                L.marker([lastLat, lastLon], { icon: truckIcon })
                    .addTo(map)
                    .bindPopup("<b>🚛 Repartidor</b><br>" + lastLocation.fecha_actualizacion);
            }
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
            try {
                map.fitBounds(allPoints, { padding: [50, 50] });
            } catch (e) {
                console.warn('Error en fitBounds:', e);
            }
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

        // ======== TRACKING EN TIEMPO REAL ========
        var repartidorMarker = null;
        var repartidorId = <?php echo $repartidor_id ?: 'null'; ?>;

        function actualizarUbicacionRepartidor() {
            if (!repartidorId) return;
            if (typeof map === 'undefined' || !map) return; // Verificar que el mapa existe

            fetch('../api/obtener_ubicacion.php?repartidor_id=' + repartidorId)
                .then(response => response.json())
                .then(data => {
                    console.log('[Tracking] Respuesta API:', data); // DEBUG

                    if (data.success && data.ubicacion) {
                        const ubi = data.ubicacion;
                        const lat = parseFloat(ubi.lat);
                        const lon = parseFloat(ubi.lon);

                        console.log('[Tracking] Coordenadas:', lat, lon); // DEBUG

                        if (!isNaN(lat) && !isNaN(lon) && lat !== 0 && lon !== 0) {
                            // Crear o actualizar marcador
                            if (repartidorMarker) {
                                repartidorMarker.setLatLng([lat, lon]);
                                console.log('[Tracking] Marcador actualizado'); // DEBUG
                            } else {
                                var liveIcon = L.divIcon({
                                    html: '<div style="background-color: #4f46e5; width: 40px; height: 40px; border-radius: 50%; border: 4px solid white; display: flex; align-items: center; justify-content: center; font-size: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.4); animation: pulse 2s infinite;">🚛</div>',
                                    iconSize: [40, 40],
                                    iconAnchor: [20, 20], // Centro del icono (mitad de 40x40)
                                    popupAnchor: [0, -20],
                                    className: 'live-driver-marker'
                                });
                                repartidorMarker = L.marker([lat, lon], { icon: liveIcon, zIndexOffset: 1000 }).addTo(map);
                                console.log('[Tracking] Marcador CREADO en:', lat, lon); // DEBUG
                            }

                            // Actualizar popup con info
                            const estado = ubi.activo ? '🟢 En línea' : '🔴 Desconectado';
                            const tiempoInactivo = ubi.segundos_inactivo < 60
                                ? ubi.segundos_inactivo + 's'
                                : Math.floor(ubi.segundos_inactivo / 60) + 'min';

                            repartidorMarker.bindPopup(
                                '<b>🚛 ' + ubi.nombre + '</b><br>' +
                                estado + '<br>' +
                                '<small>Última actualización: hace ' + tiempoInactivo + '</small>'
                            );

                            // Actualizar indicador de estado en UI
                            actualizarIndicadorEstado(ubi.activo);
                        } else {
                            console.warn('[Tracking] Coordenadas inválidas:', lat, lon); // DEBUG
                        }
                    } else {
                        console.warn('[Tracking] Sin ubicación en respuesta:', data); // DEBUG
                    }
                })
                .catch(err => console.warn('Error obteniendo ubicación:', err));
        }

        function actualizarIndicadorEstado(activo) {
            // Buscar o crear indicador
            let indicador = document.getElementById('live-status-badge');
            if (!indicador) {
                const header = document.querySelector('.sidebar-header h6');
                if (header) {
                    indicador = document.createElement('span');
                    indicador.id = 'live-status-badge';
                    indicador.className = 'badge ms-2';
                    header.appendChild(indicador);
                }
            }
            if (indicador) {
                indicador.textContent = activo ? '🟢 En Vivo' : '⚪ Sin señal';
                indicador.className = 'badge ms-2 ' + (activo ? 'bg-success' : 'bg-secondary');
            }
        }

        // Iniciar polling cada 10 segundos (con delay para esperar inicialización del mapa)
        setTimeout(function () {
            if (typeof map !== 'undefined' && map) {
                console.log('[Tracking] Iniciando tracking...');
                actualizarUbicacionRepartidor();
                setInterval(actualizarUbicacionRepartidor, 10000);
            } else {
                console.warn('[Tracking] Mapa no disponible, tracking desactivado');
            }
        }, 2000); // Esperar 2 segundos

        // Añadir estilo de animación y fix para marker
        var style = document.createElement('style');
        style.textContent = `
            @keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.1); } }
            .live-driver-marker {
                background: transparent !important;
                border: none !important;
            }
        `;
        document.head.appendChild(style);

    <?php endif; ?>
</script>
</body>

</html>