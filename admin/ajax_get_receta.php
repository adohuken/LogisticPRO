<?php
require_once '../db/config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing ID']);
    exit;
}

$receta_id = $_GET['id'];

try {
    // 1. Fetch Basic Info
    $stmt = $pdo->prepare("
        SELECT r.*, u.nombre as creador 
        FROM recetas r 
        LEFT JOIN usuarios u ON r.usuario_creacion = u.id 
        WHERE r.id = ?
    ");
    $stmt->execute([$receta_id]);
    $receta = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$receta) {
        throw new Exception("Receta no encontrada");
    }

    // 2. Fetch Items
    $stmt_items = $pdo->prepare("
        SELECT ri.*, p.codigo, p.nombre 
        FROM receta_items ri 
        JOIN productos p ON ri.producto_id = p.id 
        WHERE ri.receta_id = ?
    ");
    $stmt_items->execute([$receta_id]);
    $items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

    // 3. Build Timeline
    $timeline = [];

    // Event: Creation
    $timeline[] = [
        'type' => 'creation',
        'icon' => 'bi-file-earmark-plus',
        'title' => 'Receta Creada',
        'desc' => 'Receta registrada en el sistema por ' . ($receta['creador'] ?? 'Sistema'),
        'date' => $receta['fecha_creacion'],
        'color' => 'primary'
    ];

    // Event: Packaging (Alistamiento) - Infer form paquetes linked to this recipe
    $stmt_pkgs = $pdo->prepare("
        SELECT p.*, u.nombre as repartidor_nombre 
        FROM paquetes p 
        LEFT JOIN usuarios u ON p.repartidor_id = u.id
        WHERE p.receta_id = ?
    ");
    $stmt_pkgs->execute([$receta_id]);
    $paquetes = $stmt_pkgs->fetchAll(PDO::FETCH_ASSOC);

    if (count($paquetes) > 0) {
        // Find earliest package creation
        $first_pkg_date = $paquetes[0]['fecha_creacion']; // Assuming this field exists or we look at history
        $timeline[] = [
            'type' => 'packaging',
            'icon' => 'bi-box-seam',
            'title' => 'Paquetes Generados',
            'desc' => 'Se generaron ' . count($paquetes) . ' paquetes para esta receta.',
            'date' => $first_pkg_date, // Setup fallback if needed
            'color' => 'info'
        ];

        foreach ($paquetes as $pkg) {
            // Check for Assignment
            if ($pkg['repartidor_id']) {
                // Use assignment date if available, else update date
                $timeline[] = [
                    'type' => 'assignment',
                    'icon' => 'bi-truck',
                    'title' => 'Asignado a Repartidor',
                    'desc' => 'Paquete ' . $pkg['tracking_id'] . ' asignado a ' . ($pkg['repartidor_nombre'] ?? 'Sin Asignar'),
                    'date' => $pkg['fecha_actualizacion'] ?? $pkg['fecha_creacion'] ?? date('Y-m-d H:i:s'),
                    'color' => 'warning'
                ];
            }

            // Link statuses from history
            try {
                $stmt_hist = $pdo->prepare("SELECT * FROM historial_paquetes WHERE paquete_id = ? ORDER BY fecha_cambio ASC");
                $stmt_hist->execute([$pkg['id']]);
                $histories = $stmt_hist->fetchAll(PDO::FETCH_ASSOC);

                foreach ($histories as $h) {
                    $icon = 'bi-circle';
                    $color = 'secondary';
                    $title = 'Cambio de Estado';

                    if ($h['nuevo_estado'] == 'asignado') {
                        $icon = 'bi-person-check';
                        $color = 'warning';
                        $title = 'Asignado';
                    }
                    if ($h['nuevo_estado'] == 'en_ruta') {
                        $icon = 'bi-speedometer';
                        $color = 'primary';
                        $title = 'En Ruta';
                    }
                    if ($h['nuevo_estado'] == 'entregado') {
                        $icon = 'bi-check-circle-fill';
                        $color = 'success';
                        $title = 'Entregado';
                    }

                    $details_json = json_decode($h['detalles'] ?? '{}', true);
                    $desc = "Estado actualizado a " . $h['nuevo_estado'];

                    if (isset($details_json['msg'])) {
                        $desc = $details_json['msg'];
                    }

                    // Append Signature if exists
                    if (!empty($details_json['firma_bodega'])) {
                        $desc .= '<br><div class="mt-2 text-center bg-light rounded p-1 border"><small class="d-block text-muted mb-1">Firma de Bodega</small><img src="../' . htmlspecialchars($details_json['firma_bodega']) . '" style="max-height: 80px; max-width: 100%; border-radius: 4px;"></div>';
                    }

                    $timeline[] = [
                        'type' => 'status_' . $h['nuevo_estado'],
                        'icon' => $icon,
                        'title' => $title . " (" . $pkg['tracking_id'] . ")",
                        'desc' => $desc,
                        'date' => $h['fecha_cambio'],
                        'color' => $color
                    ];
                }
            } catch (Exception $e) {
                // Ignore history errors to prevent crash
            }

            // Explicit Delivery Event (if not covered by history or to add more details)
            if (!empty($pkg['fecha_entrega'])) {
                $recibido_por = $pkg['nombre_recibe'] ? "Recibido por: " . $pkg['nombre_recibe'] : "Entregado en destino";

                // Check if we already added an 'entregado' event from history close to this time?
                // For simplicity, we add this as a 'Final Completion' event which might be duplicate but contains the POD info.
                // Better: Filter out the generic history 'entregado' if we have this detailed one, OR just add this as extra info.
                // Let's add it as "Confirmación de Entrega"
                $timeline[] = [
                    'type' => 'delivery_proof',
                    'icon' => 'bi-box-seam-fill',
                    'title' => 'Entrega Completada (' . $pkg['tracking_id'] . ')',
                    'desc' => $recibido_por,
                    'date' => $pkg['fecha_entrega'],
                    'color' => 'success'
                ];
            }
        }
    }

    // Sort timeline by date
    usort($timeline, function ($a, $b) {
        return strtotime($a['date']) - strtotime($b['date']);
    });

    echo json_encode(['receta' => $receta, 'items' => $items, 'timeline' => $timeline]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
