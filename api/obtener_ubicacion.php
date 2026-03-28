<?php
/**
 * API: Obtener Ubicación del Repartidor
 * 
 * Endpoint para que el admin consulte la ubicación actual de un repartidor.
 */
session_start();
require_once '../db/config.php';
require_once '../admin/includes/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Verificar que el usuario esté autenticado
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Obtener ID del repartidor
$repartidor_id = isset($_GET['repartidor_id']) ? intval($_GET['repartidor_id']) : null;

// Si es repartidor, solo puede consultar su propia ubicación
if ($_SESSION['user_role'] === 'repartidor') {
    $repartidor_id = $_SESSION['user_id'];
}

if (!$repartidor_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de repartidor requerido']);
    exit;
}

try {
    // Obtener ubicación actual
    $stmt = $pdo->prepare("
        SELECT 
            u.latitud,
            u.longitud,
            u.precision_metros,
            u.velocidad,
            u.heading,
            u.fecha_actualizacion,
            r.nombre as repartidor_nombre,
            TIMESTAMPDIFF(SECOND, u.fecha_actualizacion, NOW()) as segundos_desde_actualizacion
        FROM ubicaciones_repartidor u
        JOIN usuarios r ON u.repartidor_id = r.id
        WHERE u.repartidor_id = ?
    ");
    $stmt->execute([$repartidor_id]);
    $ubicacion = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($ubicacion) {
        // Considerar "activo" si la última actualización fue hace menos de 2 minutos
        $activo = $ubicacion['segundos_desde_actualizacion'] < 120;

        echo json_encode([
            'success' => true,
            'ubicacion' => [
                'lat' => floatval($ubicacion['latitud']),
                'lon' => floatval($ubicacion['longitud']),
                'precision' => $ubicacion['precision_metros'],
                'velocidad' => $ubicacion['velocidad'],
                'heading' => $ubicacion['heading'],
                'fecha' => $ubicacion['fecha_actualizacion'],
                'nombre' => $ubicacion['repartidor_nombre'],
                'activo' => $activo,
                'segundos_inactivo' => intval($ubicacion['segundos_desde_actualizacion'])
            ]
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'ubicacion' => null,
            'message' => 'Sin ubicación registrada'
        ]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error de base de datos']);
}
?>