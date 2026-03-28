<?php
/**
 * Script para ejecutar la adición de módulos al sistema de permisos
 * LogisticPRO - Expansión de módulos
 */
require_once 'config.php';

echo "<h1>Agregar Módulos al Sistema de Permisos</h1>";

try {
    // Leer el archivo SQL
    $sql_file = __DIR__ . '/add_modules.sql';
    if (!file_exists($sql_file)) {
        die("<p style='color:red'>❌ No se encuentra el archivo add_modules.sql</p>");
    }

    $sql = file_get_contents($sql_file);

    // Remover comentarios de línea (-- comentario)
    $sql = preg_replace('/--[^\r\n]*/', '', $sql);

    // Dividir por punto y coma para ejecutar cada statement individualmente
    $statements = explode(';', $sql);

    $success_count = 0;
    $error_count = 0;

    echo "<h2>Ejecutando Statements SQL...</h2>";

    foreach ($statements as $statement) {
        // Limpiar espacios en blanco
        $statement = trim($statement);

        // Ignorar líneas vacías
        if (empty($statement)) {
            continue;
        }

        try {
            $pdo->exec($statement);
            $success_count++;
            echo "<p style='color:green'>✅ " . substr($statement, 0, 70) . "...</p>";
        } catch (PDOException $e) {
            // Si el error es por duplicado, no es crítico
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
    echo "<p>✅ Statements ejecutados exitosamente: $success_count</p>";
    if ($error_count > 0) {
        echo "<p style='color:red'>❌ Errores encontrados: $error_count</p>";
    }

    // Verificar módulos agregados
    echo "<h2>Módulos en el Sistema</h2>";
    $stmt = $pdo->query("SELECT * FROM modulos ORDER BY orden ASC");
    $modulos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Nombre</th><th>Slug</th><th>Icono</th><th>Orden</th></tr>";
    foreach ($modulos as $m) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($m['id']) . "</td>";
        echo "<td>" . htmlspecialchars($m['nombre']) . "</td>";
        echo "<td>" . htmlspecialchars($m['slug']) . "</td>";
        echo "<td><i class='bi " . htmlspecialchars($m['icono']) . "'></i> " . htmlspecialchars($m['icono']) . "</td>";
        echo "<td>" . htmlspecialchars($m['orden']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    echo "<p style='margin-top: 20px;'><a href='../admin/permisos.php'>→ Ir a Gestión de Permisos</a></p>";

} catch (Exception $e) {
    echo "<p style='color:red'>❌ Error general: " . $e->getMessage() . "</p>";
}
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">