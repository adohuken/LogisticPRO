<?php
require_once '../db/config.php';
$stmt = $pdo->query("SHOW CREATE TABLE recetas");
print_r($stmt->fetch(PDO::FETCH_ASSOC));
?>