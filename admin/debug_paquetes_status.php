<?php
require_once '../db/config.php';

echo "<h1>Debug Paquetes Status</h1>";

try {
    // Check packages with weird status
    $stmt = $pdo->query("SELECT id, tracking_id, estado, repartidor_id FROM paquetes");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Tracking</th><th>Estado</th><th>Repartidor ID</th></tr>";
    foreach ($rows as $r) {
        echo "<tr>";
        echo "<td>{$r['id']}</td>";
        echo "<td>{$r['tracking_id']}</td>";
        echo "<td>'{$r['estado']}'</td>"; // Quoted to see spaces or empty
        echo "<td>{$r['repartidor_id']}</td>";
        echo "</tr>";
    }
    echo "</table>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>