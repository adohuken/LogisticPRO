<?php
require_once '../db/config.php';

echo "<h1>Debug Paquetes Status (Raw)</h1>";

try {
    $stmt = $pdo->query("SELECT id, tracking_id, estado, repartidor_id FROM paquetes");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<pre>";
    print_r($rows);
    echo "</pre>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>