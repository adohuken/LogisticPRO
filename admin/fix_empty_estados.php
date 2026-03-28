<?php
/**
 * Fix: Repoblar estados vacíos
 */

require_once '../db/config.php';

try {
    echo "Reparando estados vacíos...\n\n";

    // 1. Recetas con paquetes asignados -> 'asignado'
    $stmt = $pdo->query("
        UPDATE recetas r
        INNER JOIN paquetes p ON p.receta_id = r.id
        SET r.estado = 'asignado'
        WHERE r.estado = '' OR r.estado IS NULL
    ");
    echo "1. Recetas con paquetes → 'asignado': " . $stmt->rowCount() . " actualizadas\n";

    // 2. Recetas con fecha_alistamiento pero sin paquete -> 'alistado'
    $stmt = $pdo->query("
        UPDATE recetas r
        LEFT JOIN paquetes p ON p.receta_id = r.id
        SET r.estado = 'alistado'
        WHERE (r.estado = '' OR r.estado IS NULL)
        AND r.fecha_alistamiento IS NOT NULL
        AND p.id IS NULL
    ");
    echo "2. Recetas alistadas sin paquete → 'alistado': " . $stmt->rowCount() . " actualizadas\n";

    // 3. Todas las demás -> 'pendiente'
    $stmt = $pdo->query("
        UPDATE recetas 
        SET estado = 'pendiente'
        WHERE estado = '' OR estado IS NULL
    ");
    echo "3. Recetas sin procesar → 'pendiente': " . $stmt->rowCount() . " actualizadas\n";

    echo "\n=== Verificación final ===\n";
    $stmt = $pdo->query("
        SELECT estado, COUNT(*) as total
        FROM recetas
        GROUP BY estado
        ORDER BY 
            CASE estado
                WHEN 'pendiente' THEN 1
                WHEN 'alistado' THEN 2
                WHEN 'asignado' THEN 3
                WHEN 'retirado' THEN 4
                WHEN 'entregado' THEN 5
                ELSE 99
            END
    ");

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $estado = $row['estado'] ?: '(vacío)';
        echo "  {$estado}: {$row['total']} recetas\n";
    }

    echo "\n✅ Reparación completada!\n";

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>