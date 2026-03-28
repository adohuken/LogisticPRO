<?php
/**
 * Visualización de Ruta
 * 
 * Este archivo presenta la ruta de entrega asignada al repartidor en un mapa interactivo.
 * Ayuda al repartidor a planificar su recorrido y navegar a los destinos.
 * 
 * Funcionalidades principales:
 * - Mapa interactivo (Leaflet) con marcadores para cada entrega pendiente.
 * - Listado lateral de paquetes ordenados por secuencia de entrega.
 * - Integración con Google Maps para navegación GPS paso a paso.
 * - Visualización de la ubicación actual del repartidor en tiempo real.
 */
session_start();
require_once '../db/config.php';
require_once '../admin/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

require_permission('mi-ruta');

$stmt = $pdo->prepare("SELECT * FROM paquetes WHERE repartidor_id = ? AND estado IN ('asignado', 'pendiente', 'en_ruta', 'retirado') ORDER BY fecha_creacion ASC");
$stmt->execute([$_SESSION['user_id']]);
$paquetes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// CONFIGURACIÓN DE LA EMPRESA (Desde BD)
$stmt_conf = $pdo->query("SELECT clave, valor FROM configuracion WHERE clave IN ('empresa_lat', 'empresa_lon', 'empresa_nombre')");
$config_empresa = $stmt_conf->fetchAll(PDO::FETCH_KEY_PAIR);

$empresa_lat = isset($config_empresa['empresa_lat']) ? floatval($config_empresa['empresa_lat']) : 12.136389;
$empresa_lon = isset($config_empresa['empresa_lon']) ? floatval($config_empresa['empresa_lon']) : -86.251389;
$empresa_nombre = $config_empresa['empresa_nombre'] ?? 'Central / Bodega';

function calculateDistance($lat1, $lon1, $lat2, $lon2)
{
    if (($lat1 == $lat2) && ($lon1 == $lon2)) {
        return 0;
    } else {
        $theta = $lon1 - $lon2;
        $dist = sin(deg2rad($lat1)) * sin(deg2rad($lat2)) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
        $dist = acos($dist);
        $dist = rad2deg($dist);
        $miles = $dist * 60 * 1.1515;
        return ($miles * 1.609344); // Kilometers
    }
}

foreach ($paquetes as $key => &$pkg) {
    $pkg['lat_destino'] = floatval($pkg['lat_destino']);
    $pkg['lon_destino'] = floatval($pkg['lon_destino']);
}
unset($pkg);

// --- ALGORITMO DE RUTA INTELIGENTE (Vecino Más Cercano) ---
// 1. Empezamos en la empresa
$current_lat = $empresa_lat;
$current_lon = $empresa_lon;

$ruta_optimizada = [];
$pendientes = $paquetes; // Copia de la lista original

while (count($pendientes) > 0) {
    $nearest_index = null;
    $min_dist = 999999;

    // Buscar el paquete más cercano al punto actual
    foreach ($pendientes as $index => $pkg) {
        if ($pkg['lat_destino'] && $pkg['lon_destino']) {
            $dist = calculateDistance($current_lat, $current_lon, $pkg['lat_destino'], $pkg['lon_destino']);
        } else {
            $dist = 999999; // Penalizar sin coordenadas
        }

        if ($dist < $min_dist) {
            $min_dist = $dist;
            $nearest_index = $index;
        }
    }

    if ($nearest_index !== null) {
        $next_pkg = $pendientes[$nearest_index];

        // Agregar a la ruta optimizada
        $ruta_optimizada[] = $next_pkg;

        // Actualizar punto actual (nos movemos a este paquete)
        if ($next_pkg['lat_destino'] && $next_pkg['lon_destino']) {
            $current_lat = $next_pkg['lat_destino'];
            $current_lon = $next_pkg['lon_destino'];
        }

        unset($pendientes[$nearest_index]);
    } else {
        // Fallback
        foreach ($pendientes as $p)
            $ruta_optimizada[] = $p;
        break;
    }
}

$paquetes = $ruta_optimizada;
// --- FIN ALGORITMO ---

$paquetes_json = json_encode($paquetes);
?>
<?php require_once 'includes/header.php'; ?>

<style>
    /* Ruta Specific Styles */
    body {
        overflow: hidden;
        /* Prevent global scroll for map app feel */
    }

    #map {
        height: 100vh;
        width: 100%;
    }

    .sidebar {
        height: 100vh;
        overflow-y: auto;
        background: #fafafa;
    }

    /* Mobile Adjustment for Fixed Header */
    @media (max-width: 991.98px) {
        body {
            padding-top: 56px;
            /* Bootstrap navbar height */
            overflow: auto;
            /* Allow scroll on mobile if needed */
        }

        #map {
            height: 50vh;
        }

        .sidebar {
            height: auto;
            max-height: 40vh;
        }
    }

    .pkg-item {
        padding: 1.25rem;
        border-bottom: 1px solid #e0e0e0;
        background: white;
        margin-bottom: 0.5rem;
    }

    .pkg-num {
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1.1rem;
        margin-right: 1rem;
        flex-shrink: 0;
    }

    .btn-entregar {
        background: linear-gradient(135deg, #10b981, #059669);
        border: none;
        color: white;
        font-weight: 600;
        padding: 0.65rem;
        border-radius: 8px;
        text-decoration: none;
        display: block;
        text-align: center;
    }

    .btn-entregar:hover {
        background: linear-gradient(135deg, #059669, #047857);
        color: white;
    }

    .btn-nav {
        background: white;
        border: 2px solid #667eea;
        color: #667eea;
        font-weight: 600;
        padding: 0.65rem;
        border-radius: 8px;
        text-decoration: none;
        display: block;
        text-align: center;
    }

    .btn-nav:hover {
        background: #667eea;
        color: white;
    }

    .custom-marker {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .pkg-marker {
        background-color: #4f46e5;
        color: white;
        border-radius: 50%;
        border: 2px solid white;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        font-weight: bold;
    }

    .truck-marker {
        color: #2563eb;
        font-size: 24px;
        filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.3));
    }

    .marker-pulse {
        position: absolute;
        width: 100%;
        height: 100%;
        background: rgba(37, 99, 235, 0.4);
        border-radius: 50%;
        animation: pulse 2s infinite;
        z-index: -1;
    }

    @keyframes pulse {
        0% {
            transform: scale(1);
            opacity: 1;
        }

        100% {
            transform: scale(2);
            opacity: 0;
        }
    }
</style>

<?php require_once 'includes/navbar.php'; ?>

<div class="container-fluid p-0">
    <div class="row g-0">
        <!-- Package Sidebar -->
        <div class="col-lg-3 d-none d-lg-block sidebar">

            <div class="p-3 bg-white border-bottom">
                <h5 class="mb-0"><i class="bi bi-box-seam me-2"></i>Paquetes en Ruta <span
                        class="badge bg-primary ms-2"><?php echo count($paquetes); ?></span></h5>
            </div>
            <div class="p-2">
                <?php if (count($paquetes) > 0): ?>
                    <?php foreach ($paquetes as $i => $p): ?>
                        <div class="pkg-item">
                            <div class="d-flex mb-3">
                                <div class="pkg-num"><?php echo $i + 1; ?></div>
                                <div class="flex-grow-1" onclick="focus(<?php echo $p['id']; ?>)" style="cursor:pointer">
                                    <h6 class="fw-bold mb-1">#<?php echo htmlspecialchars($p['tracking_id']); ?></h6>
                                    <p class="mb-1 small"><i class="bi bi-person"></i>
                                        <?php echo htmlspecialchars($p['destinatario_nombre']); ?></p>
                                    <p class="mb-0 small text-muted"><i class="bi bi-geo-alt"></i>
                                        <?php echo htmlspecialchars($p['direccion_destino']); ?></p>
                                </div>
                            </div>
                            <div class="d-grid gap-2">
                                <a href="entregas.php?id=<?php echo $p['id']; ?>" class="btn-entregar"><i
                                        class="bi bi-check-circle"></i> Marcar como Entregado</a>
                                <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo $p['lat_destino']; ?>,<?php echo $p['lon_destino']; ?>"
                                    target="_blank" class="btn-nav"><i class="bi bi-map"></i> Navegar</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-5"><i class="bi bi-check-circle text-success" style="font-size:3rem"></i>
                        <h5 class="mt-3">¡Todo entregado!</h5>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-8 col-lg-9">
            <div id="map"></div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@latest/dist/leaflet-routing-machine.css" />
<script src="https://unpkg.com/leaflet-routing-machine@latest/dist/leaflet-routing-machine.js"></script>
<script>
    var map = L.map('map').setView([12.1364, -86.2514], 12);
    L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', { attribution: '&copy; OpenStreetMap contributors &copy; CARTO' }).addTo(map);
    var paquetes = <?php echo $paquetes_json; ?>;
    var markers = {};

    // Empresa Config
    var empresaLat = <?php echo $empresa_lat; ?>;
    var empresaLon = <?php echo $empresa_lon; ?>;
    var empresaNombre = "<?php echo htmlspecialchars($empresa_nombre); ?>";

    var truckIcon = L.divIcon({ className: 'custom-marker truck-marker', html: '<div class="marker-pulse"></div><i class="bi bi-truck"></i>', iconSize: [40, 40], iconAnchor: [20, 20] });
    var companyIcon = L.divIcon({ className: 'custom-marker', html: '<div class="bg-dark text-white rounded-circle d-flex align-items-center justify-content-center border border-white border-2 shadow-sm" style="width:36px;height:36px;"><i class="bi bi-building-fill"></i></div>', iconSize: [36, 36], iconAnchor: [18, 36] });

    var bounds = [];
    var waypoints = []; // For Routing Machine

    // Add Company Marker FIRST
    var empresaLatLng = [empresaLat, empresaLon];
    L.marker(empresaLatLng, { icon: companyIcon }).addTo(map).bindPopup(`<b>${empresaNombre}</b><br><small>Punto de Partida</small>`);
    bounds.push(empresaLatLng);
    waypoints.push(L.latLng(empresaLat, empresaLon));

    paquetes.forEach((p, i) => {
        var lat = parseFloat(p.lat_destino), lon = parseFloat(p.lon_destino);
        if (!isNaN(lat) && !isNaN(lon)) {
            var latLng = [lat, lon];
            var pkgIcon = L.divIcon({ className: 'custom-marker pkg-marker', html: '<span>' + (i + 1) + '</span>', iconSize: [30, 30], iconAnchor: [15, 15] });
            // Labels are optional here, but good for context
            var m = L.marker(latLng, { icon: pkgIcon }).addTo(map).bindPopup(`<b>#${p.tracking_id}</b><br>${p.destinatario_nombre}<br><small>${p.direccion_destino}</small>`);
            markers[p.id] = m;
            bounds.push(latLng);
            waypoints.push(L.latLng(lat, lon));
        }
    });

    // Initialize Routing Machine
    var routingControl = L.Routing.control({
        waypoints: waypoints,
        routeWhileDragging: false,
        show: false, // Hide turn-by-turn instructions text container
        addWaypoints: false,
        draggableWaypoints: false,
        fitSelectedRoutes: true,
        lineOptions: {
            styles: [{ color: '#6366f1', opacity: 0.8, weight: 6 }]
        },
        createMarker: function () { return null; } // We use our own markers
    }).addTo(map);

    // Hide the container explicitly just in case 'show:false' isn't enough for some versions
    // or if we want to ensure it doesn't take up space.
    // L.Routing.control usually creates a container. We can hide it via CSS if needed.
    // Custom Control for "Locate Me"
    L.Control.Locate = L.Control.extend({
        onAdd: function (map) {
            var btn = L.DomUtil.create('button', 'btn btn-light border shadow-sm');
            btn.innerHTML = '<i class="bi bi-crosshair"></i>';
            btn.style.width = '34px';
            btn.style.height = '34px';
            btn.style.padding = '0';
            btn.style.borderRadius = '4px';
            btn.title = "Mi Ubicación";
            btn.onclick = function () {
                if (window.truckMarker) {
                    map.setView(window.truckMarker.getLatLng(), 16);
                } else {
                    alert("Ubicación no disponible aún.");
                }
            };
            return btn;
        },
        onRemove: function (map) { }
    });
    L.control.locate = function (opts) { return new L.Control.Locate(opts); }
    L.control.locate({ position: 'topleft' }).addTo(map);

    // Geolocation Logic
    if (navigator.geolocation) {
        navigator.geolocation.watchPosition(pos => {
            var latLng = [pos.coords.latitude, pos.coords.longitude];

            if (window.truckMarker) {
                window.truckMarker.setLatLng(latLng);
            } else {
                window.truckMarker = L.marker(latLng, { icon: truckIcon }).addTo(map).bindPopup("<b>Yo (Repartidor)</b>");
                // Auto-center on first fix if no packages
                if (paquetes.length === 0) map.setView(latLng, 15);
            }
        }, err => {
            console.error("Geo Error:", err);
            // Optional: Show toast error
        }, {
            enableHighAccuracy: true,
            maximumAge: 10000,
            timeout: 10000
        });
    } else {
        console.log("Geolocation not supported");
    }

    function focus(id) {
        if (markers[id]) {
            markers[id].openPopup();
            map.setView(markers[id].getLatLng(), 17);
        }
    }
</script>
</body>

</html>