<?php
require_once 'admin/includes/functions.php';
$stmt = $pdo->query("SELECT id, nombre FROM roles");
$roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($roles, JSON_PRETTY_PRINT);
?>