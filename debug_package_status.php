<?php
require_once 'db/config.php';

// Search by tracking like '310126%' or just list recent
$stmt = $pdo->query("SELECT id, tracking_id, estado, repartidor_id, fecha_actualizacion FROM paquetes ORDER BY id DESC LIMIT 10");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Recent Packages:\n";
print_r($rows);

// Search specific check
$search = '310126%';
$stmt2 = $pdo->prepare("SELECT id, tracking_id, estado, repartidor_id FROM paquetes WHERE tracking_id LIKE ?");
$stmt2->execute([$search]);
$found = $stmt2->fetchAll(PDO::FETCH_ASSOC);
echo "\nSearch Results for '$search':\n";
print_r($found);
?>