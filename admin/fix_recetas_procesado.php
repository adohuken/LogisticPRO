<?php
require_once '../db/config.php';

// Actualizar recetas que tienen paquetes pero estado vacío o 'alistado'
$stmt = $pdo->query("
    UPDATE recetas r
    INNER JOIN paquetes p ON p.receta_id = r.id
    SET r.estado = 'procesado'
    WHERE r.estado IN ('alistado', '') OR r.estado IS NULL
");

echo "Recetas actualizadas: " . $stmt->rowCount() . "\n";

// Verificar
$stmt2 = $pdo->query("
    SELECT r.id, r.codigo_factura, r.estado, p.tracking_id
    FROM recetas r
    LEFT JOIN paquetes p ON p.receta_id = r.id
    WHERE p.id IS NOT NULL
    ORDER BY r.id DESC
    LIMIT 5
");

echo "\nRecetas con paquetes:\n";
while ($row = $stmt2->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']} | Factura: {$row['codigo_factura']} | Estado: '{$row['estado']}' | Tracking: {$row['tracking_id']}\n";
}
?>