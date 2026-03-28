<?php
require_once '../db/config.php';
$stmt = $pdo->query("SELECT id, nombre FROM roles");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo "ID: " . $r['id'] . " - " . $r['nombre'] . "\n";
}
?>