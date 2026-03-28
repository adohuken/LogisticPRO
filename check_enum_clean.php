<?php
require_once 'db/config.php';
$stmt = $pdo->query("SHOW COLUMNS FROM paquetes LIKE 'estado'");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
print_r($row['Type']);
?>