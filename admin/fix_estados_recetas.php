<?php
require_once '../db/config.php';

// Actualizar todas las recetas sin estado a 'borrador'
$stmt = $pdo->query("
    UPDATE recetas 
    SET estado = 'borrador' 
    WHERE estado IS NULL OR estado = ''
");

echo "Recetas actualizadas a 'borrador': " . $stmt->rowCount() . "\n\n";

// Verificar estados actuales
$stmt2 = $pdo->query("
    SELECT codigo_factura, estado, 
           CASE 
               WHEN estado = 'borrador' THEN 'Borrador'
               WHEN estado = 'alistado' THEN 'Alistado'
               WHEN estado = 'procesado' THEN 'Procesado'
               ELSE 'Desconocido'
           END as estado_legible
    FROM recetas 
    ORDER BY id DESC 
    LIMIT 15
");

echo "Estados actuales:\n";
while ($row = $stmt2->fetch(PDO::FETCH_ASSOC)) {
    echo "{$row['codigo_factura']}: '{$row['estado']}' ({$row['estado_legible']})\n";
}
?>