<?php
/**
 * Debug: Verificar estado del tracking GPS
 */
require_once 'config.php';

echo "=== DEBUG TRACKING GPS ===\n\n";

// 1. Verificar tabla existe
echo "1. Verificando tabla ubicaciones_repartidor...\n";
try {
    $result = $pdo->query("SHOW TABLES LIKE 'ubicaciones_repartidor'");
    if ($result->rowCount() > 0) {
        echo "   ✅ Tabla existe\n";
    } else {
        echo "   ❌ Tabla NO existe\n";
    }
} catch (Exception $e) {
    echo "   ❌ Error: " . $e->getMessage() . "\n";
}

// 2. Ver registros actuales
echo "\n2. Registros en ubicaciones_repartidor:\n";
try {
    $ubicaciones = $pdo->query("
        SELECT u.*, us.nombre as repartidor_nombre 
        FROM ubicaciones_repartidor u 
        LEFT JOIN usuarios us ON u.repartidor_id = us.id
    ")->fetchAll(PDO::FETCH_ASSOC);

    if (count($ubicaciones) > 0) {
        foreach ($ubicaciones as $ubi) {
            echo "   - Repartidor: {$ubi['repartidor_nombre']} (ID: {$ubi['repartidor_id']})\n";
            echo "     Lat: {$ubi['latitud']}, Lon: {$ubi['longitud']}\n";
            echo "     Última actualización: {$ubi['fecha_actualizacion']}\n\n";
        }
    } else {
        echo "   ⚠️ No hay ubicaciones registradas aún.\n";
        echo "   El repartidor debe navegar por la app para que se envíe su ubicación.\n";
    }
} catch (Exception $e) {
    echo "   ❌ Error: " . $e->getMessage() . "\n";
}

// 3. Verificar repartidores existentes
echo "\n3. Repartidores en el sistema:\n";
try {
    $repartidores = $pdo->query("SELECT id, nombre, email FROM usuarios WHERE rol = 'repartidor'")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($repartidores as $rep) {
        echo "   - ID: {$rep['id']} | {$rep['nombre']} | {$rep['email']}\n";
    }
} catch (Exception $e) {
    echo "   ❌ Error: " . $e->getMessage() . "\n";
}

echo "\n=== FIN DEBUG ===\n";
?>