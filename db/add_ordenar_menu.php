<?php
/**
 * Agregar módulo "Ordenar Menú" al sistema
 */
require_once 'config.php';

try {
    // Verificar si ya existe
    $exists = $pdo->query("SELECT id FROM modulos WHERE slug = 'ordenar-menu'")->fetch();

    if (!$exists) {
        // Obtener el orden máximo actual
        $maxOrden = $pdo->query("SELECT MAX(orden) FROM modulos")->fetchColumn();
        $nuevoOrden = $maxOrden + 1;

        // Insertar nuevo módulo
        $stmt = $pdo->prepare("INSERT INTO modulos (nombre, slug, icono, orden) VALUES (?, ?, ?, ?)");
        $stmt->execute(['Ordenar Menú', 'ordenar-menu', 'bi-list-nested', $nuevoOrden]);
        $modulo_id = $pdo->lastInsertId();

        echo "✅ Módulo 'Ordenar Menú' creado con ID: $modulo_id\n";

        // Dar permiso al rol admin (rol_id = 1)
        $stmt = $pdo->prepare("INSERT INTO permisos (rol_id, modulo_id) VALUES (?, ?)");
        $stmt->execute([1, $modulo_id]);

        echo "✅ Permiso asignado al rol Administrador\n";
    } else {
        echo "ℹ️ El módulo 'Ordenar Menú' ya existe (ID: {$exists['id']})\n";
    }

    echo "\n📋 Ahora el módulo aparecerá en el menú del administrador.\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>