<?php
session_start();
require_once '../db/config.php';
require_once 'includes/functions.php';
require_permission('paquetes', 'crear');

$message = '';

// Obtener recetas + paquetes asociados (Workflow Unificado)
// Incluimos estados: 'alistada' (pendiente), 'asignado' (bodega), 'enviada' (ruta), 'retirado' (finalizado?)
$stmt = $pdo->query("
    SELECT r.id as receta_id, r.codigo_factura, r.cliente, r.fecha_creacion, r.estado as estado_receta,
           p.id as paquete_id, p.tracking_id, p.estado as estado_paquete
    FROM recetas r 
    LEFT JOIN paquetes p ON p.receta_id = r.id 
    WHERE (r.estado = 'alistado' AND p.id IS NULL) -- Recetas sin paquete aun
       OR (p.estado = 'pendiente') -- Paquetes creados pero sin driver
    ORDER BY r.fecha_creacion DESC 
    LIMIT 300
");
// Use $paquetes_candidatos to match the view loop
$paquetes_candidatos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// For backwards compatibility if any other code uses $paquetes_pendientes (e.g. datalist)
$paquetes_pendientes = $paquetes_candidatos;

// Obtener repartidores
$stmt_repartidores = $pdo->query("SELECT id, nombre FROM usuarios WHERE rol = 'repartidor'");
$repartidores = $stmt_repartidores->fetchAll(PDO::FETCH_ASSOC);

// API: Get Package Details (AJAX) for Pre-filling
if (isset($_GET['action']) && $_GET['action'] === 'get_single_package_details') {
    header('Content-Type: application/json');
    $pid = $_GET['id'] ?? 0;
    // Find package directly
    $stmt = $pdo->prepare("SELECT * FROM paquetes WHERE id = ?");
    $stmt->execute([$pid]);
    $pkg = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode(['success' => (bool) $pkg, 'data' => $pkg]);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'get_receta_details_for_fill') {
    header('Content-Type: application/json');
    $rid = $_GET['id'] ?? 0;
    $stmt = $pdo->prepare("SELECT * FROM recetas WHERE id = ?");
    $stmt->execute([$rid]);
    $receta = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode(['success' => (bool) $receta, 'data' => $receta]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $destinatario = trim($_POST['destinatario']);
    $email_destinatario = trim($_POST['email_destinatario']);
    $direccion = trim($_POST['direccion']);
    $descripcion = trim($_POST['descripcion']);
    $lat = $_POST['lat'];
    $lon = $_POST['lon'];
    $repartidor_id = $_POST['repartidor_id'];
    $paquete_id = isset($_POST['paquete_id']) ? intval($_POST['paquete_id']) : 0;
    $receta_id = isset($_POST['receta_id']) ? intval($_POST['receta_id']) : 0;
    $telefono = trim($_POST['telefono']);

    if (!empty($destinatario) && !empty($lat) && !empty($lon)) {
        try {
            $pdo->beginTransaction();

            // SCENARIO 1: UPDATE EXISTING PACKAGE
            if ($paquete_id > 0) {
                // Verify Package Exists
                $stmt_check = $pdo->prepare("SELECT id, tracking_id, receta_id FROM paquetes WHERE id = ?");
                $stmt_check->execute([$paquete_id]);
                $pkg = $stmt_check->fetch(PDO::FETCH_ASSOC);

                if (!$pkg)
                    throw new Exception("El paquete seleccionado no existe.");
                $tracking_id = $pkg['tracking_id'];
                $receta_id = $pkg['receta_id'];

                $sql = "UPDATE paquetes SET 
                        destinatario_nombre = ?, telefono_destinatario = ?, email_destinatario = ?, 
                        direccion_destino = ?, descripcion = ?, lat_destino = ?, lon_destino = ?, 
                        repartidor_id = ?, estado = 'asignado', fecha_actualizacion = NOW()
                        WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $destinatario,
                    $telefono,
                    $email_destinatario,
                    $direccion,
                    $descripcion,
                    $lat,
                    $lon,
                    $repartidor_id ?: NULL,
                    $paquete_id
                ]);
                $action_log = "Actualizado (Logística)";
            }
            // SCENARIO 2: CREATE NEW FROM RECIPE (Skip Bodega step manually)
            elseif ($receta_id > 0) {
                // Verify Recipe
                $stmt_r = $pdo->prepare("SELECT codigo_factura FROM recetas WHERE id = ?");
                $stmt_r->execute([$receta_id]);
                $rec = $stmt_r->fetch();
                if (!$rec)
                    throw new Exception("Receta no válida.");

                // Generate Tracking ID based on Invoice (User preference?) or Random
                // Check if package already exists for this recipe to prevent duplicates
                $stmt_check_exist = $pdo->prepare("SELECT id, tracking_id FROM paquetes WHERE receta_id = ?");
                $stmt_check_exist->execute([$receta_id]);
                $existing_pkg = $stmt_check_exist->fetch(PDO::FETCH_ASSOC);

                if ($existing_pkg) {
                    // Update existing instead of inserting
                    $paquete_id = $existing_pkg['id'];
                    $tracking_id = $existing_pkg['tracking_id'];

                    $sql = "UPDATE paquetes SET 
                            destinatario_nombre = ?, telefono_destinatario = ?, email_destinatario = ?, 
                            direccion_destino = ?, descripcion = ?, lat_destino = ?, lon_destino = ?, 
                            repartidor_id = ?, estado = 'asignado', fecha_actualizacion = NOW()
                            WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        $destinatario,
                        $telefono,
                        $email_destinatario,
                        $direccion,
                        $descripcion,
                        $lat,
                        $lon,
                        $repartidor_id ?: NULL,
                        $paquete_id
                    ]);
                    $action_log = "Actualizado (Recuperado)";
                } else {
                    // Generate Tracking ID based on Invoice + Date + Time to avoid collisions
                    // User said: "Tracking ID basándose en la factura". Using Invoice + dmy + His (time)
                    $tracking_id = $rec['codigo_factura'] . '-' . date('dmyHis');

                    $sql = "INSERT INTO paquetes (receta_id, tracking_id, destinatario_nombre, telefono_destinatario, email_destinatario, direccion_destino, descripcion, lat_destino, lon_destino, repartidor_id, fecha_creacion, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'asignado')";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        $receta_id,
                        $tracking_id,
                        $destinatario,
                        $telefono,
                        $email_destinatario,
                        $direccion,
                        $descripcion,
                        $lat,
                        $lon,
                        $repartidor_id ?: NULL
                    ]);
                    $paquete_id = $pdo->lastInsertId();
                    $action_log = "Creado Directo";

                    // Move items logic (only if new)
                    $stmt_items = $pdo->prepare("SELECT producto_id, cantidad FROM receta_items WHERE receta_id = ?");
                    $stmt_items->execute([$receta_id]);
                    $items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

                    $stmt_ins_item = $pdo->prepare("INSERT INTO paquete_items (paquete_id, producto_id, cantidad) VALUES (?, ?, ?)");
                    $stmt_upd_stk = $pdo->prepare("UPDATE productos SET cantidad = cantidad - ? WHERE id = ?");

                    foreach ($items as $it) {
                        $stmt_ins_item->execute([$paquete_id, $it['producto_id'], $it['cantidad']]);
                        $stmt_upd_stk->execute([$it['cantidad'], $it['producto_id']]);
                    }
                }
            } else {
                throw new Exception("Debe seleccionar un Paquete o una Receta.");
            }

            // 3. Update Recipe Status (Optional, keeping it consistent)
            // If the recipe was 'asignado' (bodega finished), now it is being 'enviada' (logistics processed)
            $stmt_upd_receta = $pdo->prepare("UPDATE recetas SET estado = 'enviada' WHERE id = ?");
            $stmt_upd_receta->execute([$receta_id]);

            // 4. Log History
            $stmt_hist = $pdo->prepare("INSERT INTO historial_seguimiento (paquete_id, estado_anterior, estado_nuevo, latitud, longitud, fecha_actualizacion, comentario) VALUES (?, 'pendiente', 'asignado', ?, ?, NOW(), 'Logística - Datos de Envío Completados')");
            $stmt_hist->execute([$paquete_id, $lat, $lon]);

            $pdo->commit();
            $message = "<div class='alert alert-success'>Envío <strong>$tracking_id</strong> procesado correctamente de Bodega a Logística.<br>Listo para ruta.</div>";

            // Reload list
            // Reload list
            $stmt_refresh = $pdo->query("
                SELECT r.id as receta_id, r.codigo_factura, r.cliente, r.fecha_creacion, r.estado as estado_receta,
                       p.id as paquete_id, p.tracking_id, p.estado as estado_paquete
                FROM recetas r 
                LEFT JOIN paquetes p ON p.receta_id = r.id 
                WHERE (r.estado = 'alistado' AND p.id IS NULL) 
                   OR (p.estado = 'pendiente') 
                ORDER BY r.fecha_creacion DESC 
                LIMIT 300
            ");
            $paquetes_candidatos = $stmt_refresh->fetchAll(PDO::FETCH_ASSOC);
            $paquetes_pendientes = $paquetes_candidatos;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
        }
    } else {
        $message = "<div class='alert alert-warning'>Por favor seleccione un Paquete válido, destinatario y ubicación.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Envío | LogisticPRO</title>
    <!-- Dependencies -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <!-- Modern UI -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/modern.css">

    <style>
        /* Force full height layout */
        html,
        body {
            height: 100%;
            margin: 0;
            overflow: hidden;
            /* Main scroll handled inside containers */
        }

        .main-wrapper {
            height: 100vh;
            display: flex;
            flex-direction: column;
            margin-left: var(--sidebar-width);
            /* Respect Sidebar */
            width: calc(100% - var(--sidebar-width));
            transition: margin-left 0.3s ease;
        }

        /* The flex container for Sidebar + Map */
        .content-area {
            flex: 1;
            display: flex;
            overflow: hidden;
            position: relative;
        }

        /* 1. SIDEBAR (Fixed Title, Scrollable Form) */
        .sidebar {
            width: 450px;
            /* Slightly wider for better spacing */
            display: flex;
            flex-direction: column;
            background-color: var(--bg-main);
            border-right: 1px solid rgba(0, 0, 0, 0.05);
            z-index: 20;
            box-shadow: 4px 0 24px rgba(0, 0, 0, 0.02);
        }

        .sidebar-header {
            padding: 24px 32px;
            background-color: var(--bg-main);
            flex-shrink: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            /* Borderless header for cleaner look */
        }

        .sidebar-scroll {
            flex-grow: 1;
            overflow-y: auto;
            padding: 0 32px 32px 32px;
            /* More breathing room */
        }

        /* Premium Input Group */
        .premium-search {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 16px;
            padding: 4px;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
            transition: all 0.2s;
        }

        .premium-search:focus-within {
            border-color: var(--brand-primary);
            box-shadow: 0 4px 12px rgba(67, 24, 255, 0.1);
        }

        .premium-search .input-group-text {
            background: transparent !important;
            border: none;
            color: #a3aed0;
        }

        .premium-search input {
            border: none;
            background: transparent !important;
            box-shadow: none !important;
            font-weight: 600;
            padding-left: 0;
        }

        .premium-search .btn {
            border-radius: 12px !important;
            padding: 8px 16px;
            margin: 2px;
        }

        /* 2. MAP (Fill remaining space) */
        .map-wrapper {
            flex: 1;
            background-color: #e9ecef;
            position: relative;
        }

        #map {
            width: 100%;
            height: 100%;
        }

        /* Dark Mode Tweaks */
        [data-theme="dark"] .premium-search {
            background: var(--bg-card);
            border-color: rgba(255, 255, 255, 0.1);
        }

        [data-theme="dark"] .premium-search input {
            color: #fff;
        }

        .cursor-pointer {
            cursor: pointer;
        }
    </style>
</head>

<body>

    <div class="main-wrapper">
        <!-- NAVBAR (Assumed to be minimal height) -->
        <?php include 'includes/navbar.php'; ?>

        <!-- SPLIT VIEW -->
        <div class="content-area">

            <!-- SIDEBAR -->
            <div class="sidebar shadow-sm">
                <!-- FIXED HEADER -->
                <div class="sidebar-header">
                    <h4 class="mb-0 fw-bold">📦 Nuevo Envío</h4>
                    <a href="paquetes.php" class="btn btn-outline-secondary btn-sm">Volver</a>
                </div>

                <!-- SCROLLABLE FORM -->
                <div class="sidebar-scroll">
                    <?php echo $message; ?>

                    <form method="POST" action="" id="packageForm">

                        <!-- PACKAGE SEARCH -->
                        <div class="card mb-4 border-0 shadow-sm"
                            style="background: var(--bg-card); border-radius: 16px;">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="icon-box bg-primary text-white rounded-circle me-3"
                                        style="width: 32px; height: 32px; display:flex; align-items:center; justify-content:center;">
                                        <i class="bi bi-box-seam small"></i>
                                    </div>
                                    <h6 class="mb-0 fw-bold text-primary">Asignar Paquete de Bodega</h6>
                                </div>

                                <label class="form-label small text-muted text-uppercase fw-bold mb-2">Buscar por
                                    Tracking / Factura</label>

                                <div class="premium-search">
                                    <span class="input-group-text"> <i class="bi bi-qr-code"></i> </span>
                                    <input type="text" list="paquetes_list" id="paquete_input" class="form-control"
                                        placeholder="Escriba código..." autocomplete="off">
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                                        data-bs-target="#searchModal">
                                        <i class="bi bi-list-ul me-1"></i> Lista
                                    </button>
                                </div>
                                <input type="hidden" name="paquete_id" id="paquete_id_hidden">
                                <input type="hidden" name="receta_id" id="receta_id_hidden">

                                <datalist id="paquetes_list">
                                    <?php foreach ($paquetes_candidatos as $p): ?>
                                        <?php
                                        // Determine IDs and Display
                                        $pid = $p['paquete_id'] ?? 0;
                                        $rid = $p['receta_id'];
                                        $disp = $p['tracking_id'] ? $p['tracking_id'] : $p['codigo_factura'];
                                        $ref = $p['codigo_factura'];
                                        ?>
                                        <option data-pid="<?php echo $pid; ?>" data-rid="<?php echo $rid; ?>"
                                            value="<?php echo htmlspecialchars($disp); ?>">
                                            Ref: <?php echo htmlspecialchars($ref); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </datalist>

                                <div id="paquete_feedback"
                                    class="mt-3 small text-success fw-bold bg-success bg-opacity-10 p-2 rounded"
                                    style="display:none;">
                                    <i class="bi bi-check-circle-fill me-1"></i> Paquete seleccionado correctamente.
                                </div>
                            </div>
                        </div>

                        <!-- FIELDS -->
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-uppercase text-muted">Destinatario</label>
                            <input type="text" name="destinatario" class="form-control" placeholder="Nombre completo"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-uppercase text-muted">Teléfono de
                                Contacto</label>
                            <input type="tel" name="telefono" class="form-control" placeholder="Ej: 8888-8888" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-uppercase text-muted">Email
                                (Opcional)</label>
                            <input type="email" name="email_destinatario" class="form-control"
                                placeholder="correo@ejemplo.com">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-uppercase text-muted">Dirección</label>
                            <input type="text" name="direccion" class="form-control" placeholder="Dirección de entrega"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-uppercase text-muted">Descripción /
                                Notas</label>
                            <textarea name="descripcion" class="form-control" rows="2"
                                placeholder="Opcional."></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-uppercase text-muted">Repartidor
                                (Opcional)</label>
                            <select name="repartidor_id" class="form-select">
                                <option value="">-- Sin asignar --</option>
                                <?php foreach ($repartidores as $rep): ?>
                                    <option value="<?php echo $rep['id']; ?>">
                                        <?php echo htmlspecialchars($rep['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="alert alert-secondary p-2 mb-3 small">
                            <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                            Haga clic en el mapa para fijar el destino.
                        </div>

                        <div class="row mb-3 g-2">
                            <div class="col">
                                <input type="text" name="lat" id="lat" class="form-control form-control-sm"
                                    placeholder="Latitud" required readonly style="background-color: #e9ecef;">
                            </div>
                            <div class="col">
                                <input type="text" name="lon" id="lon" class="form-control form-control-sm"
                                    placeholder="Longitud" required readonly style="background-color: #e9ecef;">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-3 fw-bold shadow">
                            CREAR ENVÍO Y DESPACHAR
                        </button>

                        <!-- JS Logic -->
                        <script>
                            const inputPaquete = document.getElementById('paquete_input');
                            const hiddenPaquete = document.getElementById('paquete_id_hidden');
                            const feedbackPaquete = document.getElementById('paquete_feedback');
                            const options = document.getElementById('paquetes_list').options;

                            inputPaquete.addEventListener('input', function () {
                                const val = this.value;
                                hiddenPaquete.value = '';
                                feedbackPaquete.style.display = 'none';

                                for (let i = 0; i < options.length; i++) {
                                    if (options[i].value === val) {
                                        hiddenPaquete.value = options[i].getAttribute('data-id');
                                        feedbackPaquete.style.display = 'block';
                                        selectPackage(hiddenPaquete.value, val); // Trigger fetch
                                        break;
                                    }
                                }
                            });

                            document.getElementById('packageForm').addEventListener('submit', function (e) {
                                if (!hiddenPaquete.value) {
                                    e.preventDefault();
                                    alert('Por favor seleccione un Paquete válido.');
                                    inputPaquete.focus();
                                }
                            });
                        </script>
                    </form>
                </div>
            </div>

            <!-- MAP CONTAINER -->
            <!-- MAP CONTAINER -->
            <div class="map-wrapper" style="flex: 1; padding: 1rem;">
                <div id="map"
                    style="height: calc(100vh - 85px); width: 100%; border-radius: 1rem; cursor: crosshair; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                </div>
            </div>
        </div>
    </div>

    <!-- SEARCH MODAL (PREMIUM REDESIGN) -->
    <div class="modal fade" id="searchModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                <!-- Header Gradient -->
                <div class="modal-header border-0 text-white"
                    style="background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); padding: 1.5rem 2rem;">
                    <div>
                        <h5 class="modal-title fw-bold"
                            style="font-family: 'Outfit', sans-serif; letter-spacing: -0.5px;">Buscar Paquete</h5>
                        <p class="mb-0 small opacity-75">Selecciona un registro para continuar</p>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>

                <!-- Search & Content -->
                <div class="modal-body p-0 bg-light">
                    <div class="p-3 bg-white border-bottom shadow-sm position-relative" style="z-index: 10;">
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-light border-0 ps-3"><i
                                    class="bi bi-search text-muted"></i></span>
                            <input type="text" id="modalSearchInput" class="form-control bg-light border-0"
                                placeholder="Escriba código, cliente o tracking..." style="font-size: 0.95rem;">
                        </div>
                    </div>

                    <div class="table-responsive bg-white" style="max-height: 450px;">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="bg-light sticky-top">
                                <tr>
                                    <th class="ps-4 text-muted small text-uppercase py-3" style="font-weight: 600;">
                                        Código / Tracking</th>
                                    <th class="text-muted small text-uppercase py-3" style="font-weight: 600;">Cliente
                                    </th>
                                    <th class="text-muted small text-uppercase py-3" style="font-weight: 600;">Fecha
                                    </th>
                                    <th class="text-end pe-4 text-muted small text-uppercase py-3"
                                        style="font-weight: 600;">Acción</th>
                                </tr>
                            </thead>
                            <tbody id="modalTableBody">
                                <?php if (empty($paquetes_candidatos)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5">
                                            <div class="text-muted">
                                                <i class="bi bi-inbox fs-1 d-block mb-3 opacity-25"></i>
                                                <p>No hay paquetes pendientes</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($paquetes_candidatos as $item): ?>
                                        <?php
                                        // Determine display data
                                        $pid = $item['paquete_id'] ?? 0;
                                        $rid = $item['receta_id'];
                                        $display_code = $item['tracking_id'] ? $item['tracking_id'] : $item['codigo_factura'];
                                        ?>
                                        <tr class="cursor-pointer transition-hover"
                                            onclick="selectCandidate('<?php echo $pid; ?>', '<?php echo $rid; ?>', '<?php echo $display_code; ?>')"
                                            style="border-bottom: 1px solid #f0f0f0;">
                                            <td class="ps-4 py-3">
                                                <div class="d-flex align-items-center">
                                                    <div class="rounded-circle bg-primary bg-opacity-10 p-2 me-3 d-flex align-items-center justify-content-center"
                                                        style="width: 40px; height: 40px;">
                                                        <i class="bi bi-box-seam text-primary fs-5"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold text-dark"
                                                            style="font-family: 'Outfit', sans-serif;">
                                                            <?php echo htmlspecialchars($display_code); ?></div>
                                                        <?php if ($item['tracking_id']): ?>
                                                            <small class="text-muted d-block" style="font-size: 0.8rem;">Ref:
                                                                <?php echo htmlspecialchars($item['codigo_factura']); ?></small>
                                                        <?php else: ?>
                                                            <span
                                                                class="badge bg-secondary bg-opacity-10 text-secondary border-0 mt-1"
                                                                style="font-weight: 500; font-size: 0.7rem;">Pendiente Prep.</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span
                                                    class="fw-medium text-dark"><?php echo htmlspecialchars($item['cliente']); ?></span>
                                            </td>
                                            <td class="text-muted small">
                                                <i
                                                    class="bi bi-calendar-event me-1"></i><?php echo date('d/m/Y', strtotime($item['fecha_creacion'])); ?>
                                            </td>
                                            <td class="text-end pe-4">
                                                <button
                                                    class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold border-2"
                                                    style="font-size: 0.8rem;">
                                                    Seleccionar
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-top-0 bg-light p-2 justify-content-center">
                    <small class="text-muted">Mostrando últimos registros</small>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Initialize Map
            var map = null;
            if (document.getElementById('map')) {
                map = L.map('map').setView([12.1364, -86.2514], 12);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);

                // Fix Map Size on Load
                setTimeout(() => { map.invalidateSize(); }, 500);
            }

            // 2. Map Marker Logic
            var marker;
            window.updateMarker = function (lat, lng) {
                if (!map) return;
                if (!isNaN(lat) && !isNaN(lng)) {
                    var latlng = L.latLng(lat, lng);
                    if (marker) { marker.setLatLng(latlng); }
                    else { marker = L.marker(latlng).addTo(map); }
                    marker.bindPopup("<b>Destino</b>").openPopup();
                    map.setView(latlng, 15);
                }
            };

            if (map) {
                map.on('click', function (e) {
                    if (document.getElementById('lat')) document.getElementById('lat').value = e.latlng.lat.toFixed(6);
                    if (document.getElementById('lon')) document.getElementById('lon').value = e.latlng.lng.toFixed(6);
                    updateMarker(e.latlng.lat, e.latlng.lng);
                });
            }

            // 3. Modal & Selection Logic
            const modalElement = document.getElementById('searchModal');
            let modal = null;
            if (modalElement) {
                modal = new bootstrap.Modal(modalElement);
            }

            const inputPaquete = document.getElementById('paquete_input');
            const feedbackPaquete = document.getElementById('paquete_feedback');
            const hiddenPaquete = document.getElementById('paquete_id_hidden');
            const hiddenReceta = document.getElementById('receta_id_hidden');
            const options = document.getElementById('paquetes_list') ? document.getElementById('paquetes_list').options : [];

            if (inputPaquete) {
                inputPaquete.addEventListener('input', function () {
                    const val = this.value;
                    if (hiddenPaquete) hiddenPaquete.value = '';
                    if (hiddenReceta) hiddenReceta.value = '';
                    if (feedbackPaquete) feedbackPaquete.style.display = 'none';

                    for (let i = 0; i < options.length; i++) {
                        if (options[i].value === val) {
                            const pid = options[i].getAttribute('data-pid');
                            const rid = options[i].getAttribute('data-rid');
                            selectCandidate(pid, rid, val);
                            break;
                        }
                    }
                });
            }

            // Unified selection function
            // Unified selection function
            // Unified selection function
            window.selectCandidate = function (pid, rid, code) {
                // Set Hidden IDs
                if (document.getElementById('paquete_id_hidden')) document.getElementById('paquete_id_hidden').value = pid;
                if (document.getElementById('receta_id_hidden')) document.getElementById('receta_id_hidden').value = rid;

                // UI Feedback
                if (document.getElementById('paquete_input')) {
                    document.getElementById('paquete_input').value = code;
                }

                if (document.getElementById('paquete_feedback')) document.getElementById('paquete_feedback').style.display = 'block';
                if (modal) modal.hide();

                // Determine which ID to use for fetching details
                let fetchUrl = '';
                if (pid && pid != '0') {
                    fetchUrl = `?action=get_single_package_details&id=${pid}`;
                } else {
                    fetchUrl = `?action=get_receta_details_for_fill&id=${rid}`;
                }

                fetch(fetchUrl)
                    .then(r => r.json())
                    .then(res => {
                        if (res.success && res.data) {
                            const d = res.data;
                            const name = d.destinatario_nombre || d.cliente || '';
                            const addr = d.direccion_destino || '';

                            if (name && document.querySelector('input[name="destinatario"]'))
                                document.querySelector('input[name="destinatario"]').value = name;
                            if (addr && document.querySelector('input[name="direccion"]'))
                                document.querySelector('input[name="direccion"]').value = addr;

                            if (d.telefono_destinatario && document.querySelector('input[name="telefono"]'))
                                document.querySelector('input[name="telefono"]').value = d.telefono_destinatario;

                            if (d.email_destinatario && document.querySelector('input[name="email_destinatario"]'))
                                document.querySelector('input[name="email_destinatario"]').value = d.email_destinatario;

                            if (d.descripcion && document.querySelector('textarea[name="descripcion"]'))
                                document.querySelector('textarea[name="descripcion"]').value = d.descripcion;

                            if (d.lat_destino && d.lon_destino && d.lat_destino != 0) {
                                if (document.getElementById('lat')) document.getElementById('lat').value = d.lat_destino;
                                if (document.getElementById('lon')) document.getElementById('lon').value = d.lon_destino;
                                updateMarker(d.lat_destino, d.lon_destino);
                            }
                        } else {
                            // Silent fail or minimal user feedback if needed
                            // console.warn("No details found for item.");
                        }
                    })
                    .catch(e => {
                        console.error("Error fetching data:", e);
                    });
            };

            // ... (Search Filter omitted)

            // 4. Auto-Select from URL parameters
            const urlParams = new URLSearchParams(window.location.search);
            const prefillRid = urlParams.get('prefill_receta_id');
            const prefillCode = urlParams.get('prefill_code');

            if (prefillRid && prefillCode) {
                setTimeout(() => {
                    // Removed initial alert to avoid blocking
                    selectCandidate('0', prefillRid, prefillCode);
                }, 500);
            }
        });
    </script>
</body>

</html>