<?php
session_start();
require_once '../db/config.php';
require_once 'includes/functions.php';
require_permission('optimizar', 'ver');

// -- AJAX Handler for Saving Order --
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (isset($input['action']) && $input['action'] === 'save_order') {
        header('Content-Type: application/json');
        try {
            if (!isset($input['order']) || !is_array($input['order'])) {
                throw new Exception('Datos inválidos');
            }

            $pdo->beginTransaction();
            foreach ($input['order'] as $index => $pkgId) {
                $stmt = $pdo->prepare("UPDATE paquetes SET orden_visita = ? WHERE id = ?");
                $stmt->execute([$index + 1, $pkgId]);
            }
            $pdo->commit();
            echo json_encode(['success' => true]);
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction())
                $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }
}

$repartidor_id = isset($_GET['repartidor_id']) ? $_GET['repartidor_id'] : '';

// Lógica de seguridad: Si es repartidor, forzar su ID
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'repartidor') {
    $repartidor_id = $_SESSION['user_id'];
    $stmt = $pdo->prepare("SELECT id, nombre FROM usuarios WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $repartidores = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Obtener todos los repartidores para admin
    $repartidores = $pdo->query("SELECT id, nombre FROM usuarios WHERE rol = 'repartidor'")->fetchAll(PDO::FETCH_ASSOC);
}

// Si se seleccionó un repartidor, obtener sus paquetes pendientes/en ruta
if ($repartidor_id) {
    // Intentar obtener paquetes ordenados por 'orden_visita' primero, si tienen (distinto de 9999 o 0)
    // Pero si es la página de "Optimizar", el usuario espera que se optimice AL ENTRAR?
    // Generalmente sí. Pero si ya guardó un orden, quizás quiera verlo.
    // Decisión: Obtener paquetes normales. El algoritmo correrá y propondrá.
    // El usuario puede guardar ese orden propuesto o modificarlo.

    $stmt = $pdo->prepare("SELECT * FROM paquetes WHERE repartidor_id = ? AND estado IN ('pendiente', 'en_ruta') ORDER BY fecha_creacion ASC");
    $stmt->execute([$repartidor_id]);
    $paquetes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Si hay paquetes, calcular ruta optimizada
    if (count($paquetes) > 0) {
        $ruta_optimizada = optimizarRutaMejorada($paquetes);
    }
}

/**
 * Algoritmo mejorado de optimización de rutas (Vecino más cercano)
 */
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

    // Paso 1: Matriz de distancias
    for ($i = 0; $i < $n; $i++) {
        for ($j = 0; $j < $n; $j++) {
            if ($i == $j) {
                $distancias[$i][$j] = 0;
            } else {
                $lat1 = $paquetes[$i]['lat_destino'];
                $lon1 = $paquetes[$i]['lon_destino'];
                $lat2 = $paquetes[$j]['lat_destino'];
                $lon2 = $paquetes[$j]['lon_destino'];
                $distancias[$i][$j] = calcularDistanciaHaversine($lat1, $lon1, $lat2, $lon2);
            }
        }
    }

    // Paso 2: Vecino más cercano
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
            // Fallback por si quedan islas
            for ($k = 0; $k < $n; $k++) {
                if (!isset($visitados[$k])) {
                    $orden[] = $k;
                    $visitados[$k] = true;
                    $actual = $k;
                    break;
                }
            }
        }
    }

    // Paso 3: Reordenar
    $paquetes_ordenados = [];
    foreach ($orden as $idx) {
        $paquetes_ordenados[] = $paquetes[$idx];
    }

    // Paso 4: OSRM
    $coords = [];
    foreach ($paquetes_ordenados as $pkg) {
        // Validación básica de coords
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

        $ctx = stream_context_create(['http' => ['timeout' => 5]]);
        $response = @file_get_contents($url, false, $ctx);

        if ($response !== false) {
            $data = json_decode($response, true);
            if (isset($data['code']) && $data['code'] === 'Ok') {
                $distancia = round($data['routes'][0]['distance'] / 1000, 2);
                $tiempo = round($data['routes'][0]['duration'] / 60, 0);
                $geometria = $data['routes'][0]['geometry'];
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
    if ($lat1 == 0 || $lon1 == 0 || $lat2 == 0 || $lon2 == 0)
        return 999999;
    $radioTierra = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $radioTierra * $c;
}
?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<div class="container pb-5">
    <div class="row mb-4">
        <div class="col-md-12">
            <h2>🗺️ Optimización de Rutas</h2>
            <p class="text-muted">Arrastra las filas para modificar el orden. <strong>No olvides pulsar "Guardar
                    Orden"</strong> para aplicar los cambios a la ruta del conductor.</p>
        </div>
    </div>

    <!-- Selector de Repartidor (Solo visible para Admin) -->
    <?php if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'repartidor'): ?>
        <div class="card shadow mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3 align-items-center">
                    <div class="col-auto">
                        <label class="col-form-label fw-bold">Seleccionar Repartidor:</label>
                    </div>
                    <div class="col-auto">
                        <select name="repartidor_id" class="form-select" style="color: #000 !important; background-color: #fff !important;" onchange="this.form.submit()">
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
    <?php endif; ?>

    <?php if ($repartidor_id && count($paquetes) > 0): ?>
        <?php if ($ruta_optimizada): ?>
            <!-- Resumen de la Ruta -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card shadow text-center h-100">
                        <div class="card-body">
                            <h5 class="text-primary">📦 Paquetes</h5>
                            <h2 id="totalPaquetes"><?php echo count($ruta_optimizada['paquetes_ordenados']); ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow text-center h-100">
                        <div class="card-body">
                            <h5 class="text-success">📏 Distancia Total</h5>
                            <h2 id="totalDistancia"><?php echo $ruta_optimizada['distancia_total']; ?> km</h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow text-center h-100">
                        <div class="card-body">
                            <h5 class="text-info">⏱️ Tiempo Estimado</h5>
                            <h2 id="totalTiempo"><?php echo $ruta_optimizada['tiempo_total']; ?> min</h2>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Secuencia de Entrega (Ordenable) -->
                <div class="col-lg-5 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header bg-light d-flex justify-content-between align-items-center sticky-top"
                            style="z-index: 5;">
                            <h5 class="mb-0">📋 Secuencia</h5>
                            <button class="btn btn-primary btn-sm" onclick="saveRouteOrder()">
                                <i class="bi bi-save me-1"></i> Guardar Orden
                            </button>
                        </div>
                        <div class="card-body p-0 table-responsive custom-scrollbar"
                            style="max-height: 600px; overflow-y: auto;">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th width="10%">#</th>
                                        <th>Paquete</th>
                                        <th class="d-none d-sm-table-cell">Dirección</th>
                                        <th width="5%"></th>
                                    </tr>
                                </thead>
                                <tbody id="routeTableBody">
                                    <?php foreach ($ruta_optimizada['paquetes_ordenados'] as $index => $pkg): ?>
                                        <tr class="draggable-row" data-id="<?php echo $pkg['id']; ?>"
                                            data-lat="<?php echo $pkg['lat_destino']; ?>"
                                            data-lon="<?php echo $pkg['lon_destino']; ?>"
                                            data-tracking="<?php echo htmlspecialchars($pkg['tracking_id']); ?>"
                                            data-destinatario="<?php echo htmlspecialchars($pkg['destinatario_nombre']); ?>"
                                            data-direccion="<?php echo htmlspecialchars($pkg['direccion_destino']); ?>">
                                            <td class="align-middle">
                                                <span class="badge bg-primary rounded-circle order-badge"
                                                    style="width: 28px; height: 28px; line-height: 28px; padding:0;">
                                                    <?php echo $index + 1; ?>
                                                </span>
                                            </td>
                                            <td class="align-middle">
                                                <strong><?php echo htmlspecialchars($pkg['tracking_id']); ?></strong><br>
                                                <small
                                                    class="text-muted"><?php echo htmlspecialchars($pkg['destinatario_nombre']); ?></small>
                                            </td>
                                            <td class="align-middle d-none d-sm-table-cell">
                                                <small class="text-truncate d-block" style="max-width: 150px;"
                                                    title="<?php echo htmlspecialchars($pkg['direccion_destino']); ?>">
                                                    <?php echo htmlspecialchars($pkg['direccion_destino']); ?>
                                                </small>
                                            </td>
                                            <td class="align-middle text-muted cursor-move handle">
                                                <i class="bi bi-grip-vertical fs-5"></i>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Mapa con Ruta Optimizada -->
                <div class="col-lg-7 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">🎯 Mapa en Vivo</h5>
                        </div>
                        <div class="card-body p-0">
                            <div id="map" style="height: 600px; width: 100%;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Scripts -->
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
            <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
            <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
            <script>
                // Variables Globales
                let map;
                let routeLayer = null;
                let markers = [];
                // Icono
                const createNumberedIcon = (number) => {
                    return L.divIcon({
                        className: 'custom-div-icon',
                        html: `<div style='background-color:#0d6efd;color:white;border-radius:50%;width:30px;height:30px;display:flex;align-items:center;justify-content:center;font-weight:bold;border:2px solid white;box-shadow:0 3px 5px rgba(0,0,0,0.3);'>${number}</div>`,
                        iconSize: [30, 30],
                        iconAnchor: [15, 15],
                        popupAnchor: [0, -15]
                    });
                };

                document.addEventListener('DOMContentLoaded', function () {
                    // 1. Inicializar Mapa
                    map = L.map('map').setView([12.1364, -86.2514], 12);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '© OpenStreetMap'
                    }).addTo(map);

                    // 2. Cargar ruta inicial (desde PHP)
                    const initialGeom = <?php echo json_encode($ruta_optimizada['geometria']); ?>;
                    if (initialGeom) drawRouteLayer(initialGeom);

                    refreshMarkersFromTable(); // Dibuja marcadores basados en la tabla actual

                    // 3. Inicializar SortableJS
                    const el = document.getElementById('routeTableBody');
                    Sortable.create(el, {
                        handle: '.handle',
                        animation: 150,
                        ghostClass: 'bg-light',
                        onEnd: function (evt) {
                            // Al soltar, recalcular todo
                            updateOrderBadges();
                            recalculateRoute();
                        }
                    });
                });

                // Función: Actualizar números visuales en la tabla
                function updateOrderBadges() {
                    const rows = document.querySelectorAll('#routeTableBody tr');
                    rows.forEach((row, index) => {
                        const badge = row.querySelector('.order-badge');
                        if (badge) badge.textContent = index + 1;
                    });
                }

                // Función: Redibujar marcadores en el mapa basados en el orden de la tabla
                function refreshMarkersFromTable() {
                    // Limpiar marcadores viejos
                    markers.forEach(m => map.removeLayer(m));
                    markers = [];

                    const rows = document.querySelectorAll('#routeTableBody tr');
                    const bounds = [];

                    rows.forEach((row, index) => {
                        const lat = parseFloat(row.dataset.lat);
                        const lon = parseFloat(row.dataset.lon);
                        const tracking = row.dataset.tracking;
                        const dest = row.dataset.destinatario;
                        const dir = row.dataset.direccion;

                        if (!isNaN(lat) && !isNaN(lon) && lat !== 0) {
                            const marker = L.marker([lat, lon], { icon: createNumberedIcon(index + 1) })
                                .addTo(map)
                                .bindPopup(`<b>#${index + 1} - ${tracking}</b><br>${dest}<br><small>${dir}</small>`);
                            markers.push(marker);
                            bounds.push([lat, lon]);
                        }
                    });

                    if (bounds.length > 0) {
                        map.fitBounds(bounds, { padding: [50, 50] });
                    }
                }

                // Función Principal: Recalcular Ruta (OSRM Client-Side)
                async function recalculateRoute() {
                    const rows = document.querySelectorAll('#routeTableBody tr');
                    const coords = [];

                    rows.forEach(row => {
                        const lat = row.dataset.lat;
                        const lon = row.dataset.lon;
                        if (lat && lon && lat != 0) {
                            coords.push(`${lon},${lat}`);
                        }
                    });

                    if (coords.length < 2) {
                        // If less than 2 points, clear route and update stats
                        if (routeLayer) map.removeLayer(routeLayer);
                        document.getElementById('totalDistancia').textContent = '0.00 km';
                        document.getElementById('totalTiempo').textContent = '0 min';
                        refreshMarkersFromTable(); // Still refresh markers for single point
                        return;
                    }

                    // OSRM API Call
                    const coordsString = coords.join(';');
                    const url = `https://router.project-osrm.org/route/v1/driving/${coordsString}?overview=full&geometries=geojson`;

                    try {
                        const response = await fetch(url);
                        const data = await response.json();

                        if (data.code === 'Ok' && data.routes && data.routes.length > 0) {
                            const route = data.routes[0];

                            // Actualizar Stats
                            document.getElementById('totalDistancia').textContent = (route.distance / 1000).toFixed(2) + ' km';
                            document.getElementById('totalTiempo').textContent = Math.round(route.duration / 60) + ' min';

                            // Actualizar Mapa
                            drawRouteLayer(route.geometry);
                            refreshMarkersFromTable(); // Re-sync markers numbering
                        } else {
                            console.error('OSRM API returned an error:', data.code);
                            if (routeLayer) map.removeLayer(routeLayer); // Clear route if error
                            // Optionally, show an alert or message
                        }
                    } catch (error) {
                        console.error('Error recalculando ruta:', error);
                        if (routeLayer) map.removeLayer(routeLayer); // Clear route if error
                        // alert('Error al conectar con el servicio de rutas. Revisa tu conexión.');
                    }
                }

                function drawRouteLayer(geometry) {
                    if (routeLayer) map.removeLayer(routeLayer);
                    routeLayer = L.geoJSON(geometry, {
                        style: { color: '#0d6efd', weight: 5, opacity: 0.7 }
                    }).addTo(map);
                }

                async function saveRouteOrder() {
                    const order = [];
                    document.querySelectorAll('#routeTableBody tr').forEach(row => {
                        order.push(row.dataset.id);
                    });

                    try {
                        const res = await fetch('optimizar_ruta.php?repartidor_id=<?php echo $repartidor_id; ?>', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ action: 'save_order', order: order })
                        });
                        const data = await res.json();
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Guardado!',
                                text: 'El orden de la ruta se ha actualizado.',
                                timer: 1500,
                                showConfirmButton: false
                            });
                        } else {
                            throw new Error(data.message || 'Error desconocido');
                        }
                    } catch (e) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'No se pudo guardar: ' + e.message
                        });
                    }
                }
            </script>

        <?php else: ?>
            <div class="alert alert-warning shadow-sm">
                <i class="bi bi-exclamation-triangle-fill"></i> No se pudo calcular la ruta inicial. Verifica las coordenadas de
                los paquetes o tu conexión.
            </div>
        <?php endif; ?>

    <?php elseif ($repartidor_id && count($paquetes) == 0): ?>
        <div class="alert alert-info shadow-sm">
            <i class="bi bi-info-circle-fill"></i> Este repartidor no tiene paquetes pendientes o en ruta para optimizar.
        </div>
    <?php endif; ?>
</div>

<style>
    .cursor-move {
        cursor: grab;
    }

    .cursor-move:active {
        cursor: grabbing;
    }

    .draggable-row {
        transition: background 0.2s;
    }

    .draggable-row:hover {
        background: #f8f9fa;
    }
</style>

</body>

</html>