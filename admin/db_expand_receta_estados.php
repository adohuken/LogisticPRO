<?php
/**
 * Migración: Expandir estados de recetas
 * 
 * Estados anteriores: borrador, alistado, procesado
 * Estados nuevos: pendiente, alistado, asignado, retirado, entregado
 */

require_once '../db/config.php';

try {
    echo "Iniciando migración de estados de recetas...\n\n";

    // 1. Primero, mapear estados antiguos a nuevos
    echo "1. Mapeando estados existentes...\n";

    // borrador -> pendiente
    $stmt = $pdo->query("UPDATE recetas SET estado = 'pendiente' WHERE estado = 'borrador'");
    echo "   - Convertidos " . $stmt->rowCount() . " registros de 'borrador' a 'pendiente'\n";

    // procesado -> asignado (los que tienen paquete)
    $stmt = $pdo->query("UPDATE recetas SET estado = 'asignado' WHERE estado = 'procesado'");
    echo "   - Convertidos " . $stmt->rowCount() . " registros de 'procesado' a 'asignado'\n";

    echo "\n2. Modificando estructura de la tabla...\n";

    // 2. Modificar el ENUM para incluir todos los estados
    $pdo->exec("
        ALTER TABLE recetas 
        MODIFY COLUMN estado ENUM('pendiente', 'alistado', 'asignado', 'retirado', 'entregado') 
        DEFAULT 'pendiente'
    ");

    echo "   ✅ ENUM actualizado con nuevos estados\n";

    echo "\n3. Verificando cambios...\n";
    $stmt = $pdo->query("
        SELECT estado, COUNT(*) as total 
        FROM recetas 
        GROUP BY estado
    ");

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "   - Estado '{$row['estado']}': {$row['total']} recetas\n";
    }

    echo "\n✅ Migración completada exitosamente!\n";

} catch (PDOException $e) {
    echo "❌ Error en migración: " . $e->getMessage() . "\n";
    exit(1);
}
?>