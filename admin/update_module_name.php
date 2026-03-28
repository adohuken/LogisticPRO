<?php
require_once '../db/config.php';

try {
    echo "Actualizando nombre del módulo en la base de datos...\n\n";

    $stmt = $pdo->prepare("
        UPDATE modulos 
        SET nombre = 'Asignación de Paquetes' 
        WHERE slug = 'preparacion-paquetes'
    ");
    $stmt->execute();

    echo "✅ Módulo actualizado: " . $stmt->rowCount() . " fila(s)\n\n";

    // Verificar
    $stmt = $pdo->query("SELECT slug, nombre FROM modulos WHERE slug = 'preparacion-paquetes'");
    $modulo = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($modulo) {
        echo "Verificación:\n";
        echo "  Slug: {$modulo['slug']}\n";
        echo "  Nombre: {$modulo['nombre']}\n";
    }

    echo "\n✅ Completado!\n";

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>