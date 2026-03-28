<?php
/**
 * Elimina la duplicación de módulos para el repartidor
 * - Elimina el permiso de 'rutas' (modulo_id 4) para que solo use 'ver-ruta' (modulo_id 8)
 */
require_once 'config.php';

try {
    // Eliminar el permiso duplicado para 'rutas' (modulo_id=4) del rol repartidor (rol_id=2)
    $stmt = $pdo->prepare("DELETE FROM permisos WHERE rol_id = 2 AND modulo_id = 4");
    $stmt->execute();

    echo "✅ Se eliminó el permiso duplicado de 'Rutas' para el repartidor.\n";
    echo "El repartidor ahora solo verá 'Ver Ruta' (que apunta al mismo archivo).\n";

    // Verificar permisos restantes
    echo "\nPermisos actuales del repartidor:\n";
    $permisos = $pdo->query("SELECT p.id, m.nombre, m.slug FROM permisos p JOIN modulos m ON p.modulo_id = m.id WHERE p.rol_id = 2 ORDER BY m.orden")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($permisos as $p) {
        echo "  - {$p['nombre']} ({$p['slug']})\n";
    }

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>