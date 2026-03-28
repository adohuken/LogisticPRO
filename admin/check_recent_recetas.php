<?php
require_once '../db/config.php';
$stmt = $pdo->query("
    SELECT 
        r.id, 
        r.codigo_factura, 
        r.estado, 
        r.fecha_alistamiento,
        p.tracking_id,
        p.repartidor_id
    FROM recetas r
    LEFT JOIN paquetes p ON p.receta_id = r.id
    WHERE r.codigo_factura IN ('REC-0008', 'REC-0010', 'REC-0014')
    ORDER BY r.id DESC
");
$recetas = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($recetas as $r) {
    echo "ID: {$r['id']} | Factura: {$r['codigo_factura']} | Estado: {$r['estado']} | Fecha Alist: {$r['fecha_alistamiento']} | Tracking: {$r['tracking_id']}\n";
}
?>