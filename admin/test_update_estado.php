<?php
require_once '../db/config.php';

// Intentar actualizar REC-0010 (ID 10) a 'enviada'
$stmt = $pdo->prepare("UPDATE recetas SET estado = 'enviada' WHERE id = ?");
$result = $stmt->execute([10]);
echo "Rows affected: " . $stmt->rowCount() . "\n";

// Verificar
$stmt2 = $pdo->prepare("SELECT id, codigo_factura, estado FROM recetas WHERE id = ?");
$stmt2->execute([10]);
$receta = $stmt2->fetch(PDO::FETCH_ASSOC);
echo "Después del UPDATE:\n";
echo "ID: {$receta['id']} | Factura: {$receta['codigo_factura']} | Estado: '{$receta['estado']}'\n";
?>