<?php
require_once 'admin/includes/functions.php';
$stmt = $pdo->query("SELECT id, nombre, slug FROM modulos ORDER BY id");
$modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($modules, JSON_PRETTY_PRINT);
?>