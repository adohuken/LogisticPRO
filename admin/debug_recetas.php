<?php
header('Content-Type: application/json');
require_once '../db/config.php';

$response = [];

try {
    // 1. Stats
    $stmt = $pdo->query("SELECT estado, COUNT(*) as count FROM recetas GROUP BY estado");
    $response['stats'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Last 10
    $stmt = $pdo->query("SELECT id, codigo_factura, cliente, estado, fecha_creacion FROM recetas ORDER BY id DESC LIMIT 10");
    $response['recetas'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Structure
    $stmt = $pdo->query("DESCRIBE recetas");
    $response['columns'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response, JSON_PRETTY_PRINT);
?>