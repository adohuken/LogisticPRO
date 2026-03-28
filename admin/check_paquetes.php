<?php
require_once '../db/config.php';
$stmt = $pdo->query("SELECT * FROM paquetes WHERE tracking_id LIKE 'REC%' ORDER BY id DESC LIMIT 5");
$paquetes = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($paquetes as $p) {
    echo "ID: {$p['id']} | Tracking: {$p['tracking_id']} | Receta: {$p['receta_id']} | Repartidor: {$p['repartidor_id']} | Estado: {$p['estado']}\n";
}
?>