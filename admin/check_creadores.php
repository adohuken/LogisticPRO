<?php
require_once '../db/config.php';

echo "=== Verificando campo usuario_creacion ===\n\n";

$stmt = $pdo->query("
    SELECT r.codigo_factura, r.usuario_creacion, u.nombre as creado_por
    FROM recetas r
    LEFT JOIN usuarios u ON r.usuario_creacion = u.id
    ORDER BY r.id DESC
    LIMIT 10
");

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $creador = $row['creado_por'] ?: '(sin asignar)';
    echo "{$row['codigo_factura']}: usuario_creacion={$row['usuario_creacion']} -> {$creador}\n";
}

echo "\n=== Recetas sin creador asignado ===\n";
$stmt2 = $pdo->query("SELECT COUNT(*) as total FROM recetas WHERE usuario_creacion IS NULL");
$result = $stmt2->fetch(PDO::FETCH_ASSOC);
echo "Total: {$result['total']} recetas\n";
?>