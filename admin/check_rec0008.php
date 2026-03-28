<?php
require_once '../db/config.php';
$stmt = $pdo->prepare("SELECT id, codigo_factura, estado FROM recetas WHERE codigo_factura = ?");
$stmt->execute(['REC-0008']);
$receta = $stmt->fetch(PDO::FETCH_ASSOC);
echo "ID: {$receta['id']}\n";
echo "Factura: {$receta['codigo_factura']}\n";
echo "Estado: {$receta['estado']}\n";
?>