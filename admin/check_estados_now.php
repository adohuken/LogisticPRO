<?php
require_once '../db/config.php';

echo "=== Estado actual de las recetas ===\n\n";

$stmt = $pdo->query("
    SELECT codigo_factura, estado, 
           CASE 
               WHEN estado IS NULL THEN 'NULL'
               WHEN estado = '' THEN 'VACÍO'
               ELSE estado
           END as estado_real
    FROM recetas 
    ORDER BY id DESC 
    LIMIT 20
");

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "{$row['codigo_factura']}: '{$row['estado']}' ({$row['estado_real']})\n";
}

echo "\n=== Conteo por estado ===\n";
$stmt2 = $pdo->query("
    SELECT 
        CASE 
            WHEN estado IS NULL THEN 'NULL'
            WHEN estado = '' THEN 'VACÍO'
            ELSE estado
        END as estado_grupo,
        COUNT(*) as total
    FROM recetas
    GROUP BY estado_grupo
");

while ($row = $stmt2->fetch(PDO::FETCH_ASSOC)) {
    echo "{$row['estado_grupo']}: {$row['total']} recetas\n";
}
?>