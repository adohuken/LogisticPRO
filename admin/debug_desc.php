<?php
require_once '../db/config.php';
$stmt = $pdo->query("DESCRIBE paquetes");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    echo $row['Field'] . " | " . $row['Type'] . "\n";
}
?>