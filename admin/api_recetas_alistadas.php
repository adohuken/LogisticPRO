<?php
/**
 * API: Get Recetas Alistadas (Ready for Shipment)
 * Returns list of recipes in 'alistada' state with their items
 */

session_start();
require_once '../db/config.php';

header('Content-Type: application/json');

// Check permissions
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin', 'bodega'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

try {
    // Get specific receta if ID is provided
    if (isset($_GET['id'])) {
        $stmt = $pdo->prepare("
            SELECT r.*, 
            (SELECT COUNT(*) FROM receta_items ri WHERE ri.receta_id = r.id) as total_items,
            (SELECT SUM(ri.cantidad) FROM receta_items ri WHERE ri.receta_id = r.id) as total_unidades
            FROM recetas r 
            WHERE r.id = ? AND r.estado = 'alistada'
        ");
        $stmt->execute([$_GET['id']]);
        $receta = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$receta) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Receta no encontrada o no está alistada']);
            exit;
        }

        // Get items
        $stmt = $pdo->prepare("
            SELECT ri.cantidad, p.id as producto_id, p.nombre, p.codigo, p.stock_actual
            FROM receta_items ri
            JOIN productos p ON ri.producto_id = p.id
            WHERE ri.receta_id = ?
        ");
        $stmt->execute([$_GET['id']]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $receta['items'] = $items;

        echo json_encode(['success' => true, 'receta' => $receta]);
    } else {
        // Get all alistadas recetas
        $stmt = $pdo->query("
            SELECT r.*, 
            (SELECT COUNT(*) FROM receta_items ri WHERE ri.receta_id = r.id) as total_items,
            (SELECT SUM(ri.cantidad) FROM receta_items ri WHERE ri.receta_id = r.id) as total_unidades
            FROM recetas r 
            WHERE r.estado = 'alistada' 
            ORDER BY r.fecha_alistamiento DESC
        ");
        $recetas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'recetas' => $recetas]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
