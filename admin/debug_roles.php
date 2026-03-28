<?php
require_once '../db/config.php';
$stmt = $pdo->query("SELECT * FROM roles");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);
?>