<?php
require_once '../db/config.php';

try {
    echo "Asignando creador a recetas existentes...\n\n";

    // Buscar el ID del administrador principal
    $stmt = $pdo->query("SELECT id, nombre FROM usuarios WHERE rol = 'admin' LIMIT 1");
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        echo "❌ No se encontró ningún usuario administrador\n";
        exit(1);
    }

    echo "Administrador encontrado: {$admin['nombre']} (ID: {$admin['id']})\n\n";

    // Actualizar todas las recetas sin creador
    $stmt = $pdo->prepare("
        UPDATE recetas 
        SET usuario_creacion = ? 
        WHERE usuario_creacion IS NULL
    ");
    $stmt->execute([$admin['id']]);

    $actualizadas = $stmt->rowCount();
    echo "✅ {$actualizadas} recetas actualizadas\n\n";

    // Verificar
    echo "=== Verificación ===\n";
    $stmt = $pdo->query("
        SELECT r.codigo_factura, u.nombre as creado_por
        FROM recetas r
        LEFT JOIN usuarios u ON r.usuario_creacion = u.id
        WHERE r.estado = 'pendiente'
        LIMIT 5
    ");

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "{$row['codigo_factura']}: {$row['creado_por']}\n";
    }

    echo "\n✅ Completado!\n";

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>