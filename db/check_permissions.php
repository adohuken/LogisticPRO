<?php
/**
 * Script para verificar las asignaciones de módulos a roles
 */
require_once 'config.php';

echo "<h1>Asignaciones de Módulos a Roles</h1>";

try {
    // Obtener todos los roles
    $roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

    // Obtener todos los módulos
    $modulos = $pdo->query("SELECT * FROM modulos ORDER BY orden ASC")->fetchAll(PDO::FETCH_ASSOC);

    echo "<h2>Módulos en el Sistema (" . count($modulos) . ")</h2>";
    echo "<ul>";
    foreach ($modulos as $mod) {
        echo "<li><strong>" . htmlspecialchars($mod['nombre']) . "</strong> (ID: " . $mod['id'] . ", Slug: " . htmlspecialchars($mod['slug']) . ")</li>";
    }
    echo "</ul>";

    echo "<h2>Permisos por Rol</h2>";

    foreach ($roles as $rol) {
        echo "<h3>" . htmlspecialchars($rol['nombre']) . " (ID: " . $rol['id'] . ")</h3>";

        // Obtener permisos de este rol
        $stmt = $pdo->prepare("SELECT p.*, m.nombre as modulo_nombre, m.slug 
                               FROM permisos p 
                               JOIN modulos m ON p.modulo_id = m.id 
                               WHERE p.rol_id = ? 
                               ORDER BY m.orden ASC");
        $stmt->execute([$rol['id']]);
        $permisos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($permisos)) {
            echo "<p style='color:orange'>⚠️ No tiene permisos asignados</p>";
        } else {
            echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
            echo "<tr style='background: #f0f0f0;'><th>Módulo</th><th>Slug</th><th>Acciones</th></tr>";
            foreach ($permisos as $p) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($p['modulo_nombre']) . "</td>";
                echo "<td>" . htmlspecialchars($p['slug']) . "</td>";
                echo "<td>" . htmlspecialchars($p['acciones']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }

        echo "<hr>";
    }

    // Verificar si hay módulos sin permisos asignados a ningún rol
    echo "<h2>Módulos sin Permisos Asignados</h2>";
    $stmt = $pdo->query("SELECT m.* FROM modulos m 
                        LEFT JOIN permisos p ON m.id = p.modulo_id 
                        WHERE p.id IS NULL 
                        ORDER BY m.orden ASC");
    $sin_permisos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($sin_permisos)) {
        echo "<p style='color:green'>✅ Todos los módulos tienen al menos un permiso asignado</p>";
    } else {
        echo "<p style='color:red'>❌ Los siguientes módulos NO tienen permisos asignados a ningún rol:</p>";
        echo "<ul>";
        foreach ($sin_permisos as $mod) {
            echo "<li><strong>" . htmlspecialchars($mod['nombre']) . "</strong> (ID: " . $mod['id'] . ")</li>";
        }
        echo "</ul>";
    }

} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
<style>
    body {
        font-family: Arial, sans-serif;
        padding: 20px;
    }

    table {
        margin: 10px 0;
    }
</style>