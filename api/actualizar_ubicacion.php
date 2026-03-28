<?php
/**
 * API: Actualizar Ubicación del Repartidor
 * 
 * Endpoint para recibir la ubicación GPS del repartidor en tiempo real.
 * Se llama periódicamente desde el navegador del repartidor.
 */
session_start();
require_once '../db/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Solo repartidores pueden actualizar su ubicación
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'repartidor') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Obtener datos del body
$input = json_decode(file_get_contents('php://input'), true);

$lat = isset($input['lat']) ? floatval($input['lat']) : null;
$lon = isset($input['lon']) ? floatval($input['lon']) : null;
$precision = isset($input['precision']) ? floatval($input['precision']) : null;
$velocidad = isset($input['velocidad']) ? floatval($input['velocidad']) : null;
$heading = isset($input['heading']) ? floatval($input['heading']) : null;

// Validar coordenadas
if ($lat === null || $lon === null || $lat == 0 || $lon == 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Coordenadas inválidas']);
    exit;
}

$repartidor_id = $_SESSION['user_id'];

try {
    // UPSERT: Insertar o actualizar la ubicación
    $sql = "INSERT INTO ubicaciones_repartidor 
            (repartidor_id, latitud, longitud, precision_metros, velocidad, heading, fecha_actualizacion) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE 
            latitud = VALUES(latitud),
            longitud = VALUES(longitud),
            precision_metros = VALUES(precision_metros),
            velocidad = VALUES(velocidad),
            heading = VALUES(heading),
            fecha_actualizacion = NOW()";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$repartidor_id, $lat, $lon, $precision, $velocidad, $heading]);

    echo json_encode([
        'success' => true,
        'message' => 'Ubicación actualizada',
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()]);
}
?>