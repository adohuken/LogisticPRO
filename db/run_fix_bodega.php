<?php
/**
 * Script para ejecutar la corrección de permisos de Bodega
 */
require_once 'config.php';

echo "<h1>Corregir Permisos del Rol Bodega</h1>";

try {
    // Leer el archivo SQL
    $sql_file = __DIR__ . '/fix_bodega_permissions.sql';
    if (!file_exists($sql_file)) {
        die("<p style='color:red'>❌ No se encuentra el archivo fix_bodega_permissions.sql</p>");
    }

    $sql = file_get_contents($sql_file);

    // Remover comentarios de línea
    $sql = preg_replace('/--[^\r\n]*/', '', $sql);

    // Dividir por punto y coma
    $statements = explode(';', $sql);

    $success_count = 0;
    $error_count = 0;

    echo "<h2>Ejecutando Statements SQL...</h2>";

    foreach ($statements as $statement) {
        $statement = trim($statement);

        if (empty($statement)) {
            continue;
        }

        try {
            $pdo->exec($statement);
            $success_count++;
            echo "<p style='color:green'>✅ " . substr($statement, 0, 70) . "...</p>";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                echo "<p style='color:orange'>⚠️ Ya existe: " . substr($statement, 0, 50) . "...</p>";
            } else {
                echo "<p style='color:red'>❌ Error: " . $e->getMessage() . "</p>";
                echo "<p style='color:gray'>SQL: " . substr($statement, 0, 100) . "...</p>";
                $error_count++;
            }
        }
    }

    echo "<p style='color:green; font-weight:bold'>✅ Proceso completado!</p>";
    echo "<p>✅ Statements ejecutados: $success_count</p>";
    if ($error_count > 0) {
        echo "<p style='color:red'>❌ Errores: $error_count</p>";
    }

    // Verificar permisos de Bodega
    echo "<h2>Permisos del Rol Bodega</h2>";
    $stmt = $pdo->prepare("SELECT p.*, m.nombre as modulo_nombre, m.slug 
                           FROM permisos p 
                           JOIN modulos m ON p.modulo_id = m.id 
                           WHERE p.rol_id = 4 
                           ORDER BY m.orden ASC");
    $stmt->execute();
    $permisos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($permisos)) {
        echo "<p style='color:red'>❌ El rol Bodega aún no tiene permisos</p>";
    } else {
        echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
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

    echo "<p style='margin-top: 20px;'><a href='../admin/permisos.php'>→ Ir a Gestión de Permisos</a></p>";

} catch (Exception $e) {
    echo "<p style='color:red'>❌ Error general: " . $e->getMessage() . "</p>";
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