<?php
/**
 * Register Module: Preparación de Paquetes (Simplified)
 */

require_once '../db/config.php';

try {
    // Check if module already exists
    $stmt = $pdo->prepare("SELECT id FROM modulos WHERE slug = ?");
    $stmt->execute(['preparacion-paquetes']);

    if ($stmt->fetch()) {
        echo "✅ El módulo 'Preparación de Paquetes' ya existe en la base de datos.<br>";
        echo "<a href='../bodega/preparacion_paquetes.php' class='btn'>Ir al módulo →</a>";
        exit;
    }

    // Insert new module
    $stmt = $pdo->prepare("
        INSERT INTO modulos (nombre, slug, icono, orden) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        'Preparación de Paquetes',
        'preparacion-paquetes',
        'bi-box-seam',
        6
    ]);

    $module_id = $pdo->lastInsertId();

    echo "<div style='background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 600px; margin: 40px auto;'>";
    echo "<h2 style='color: #10b981; margin-bottom: 20px;'>✅ Módulo Registrado</h2>";
    echo "<p><strong>Nombre:</strong> Preparación de Paquetes</p>";
    echo "<p><strong>ID:</strong> $module_id</p>";
    echo "<p><strong>Slug:</strong> preparacion-paquetes</p>";
    echo "<p><strong>Icono:</strong> bi-box-seam 📦</p>";
    echo "<hr style='margin: 20px 0;'>";
    echo "<p>El módulo ahora está disponible en el menú de Bodega → OPERACIONES</p>";
    echo "<a href='../bodega/preparacion_paquetes.php' class='btn'>Ir al módulo →</a>";
    echo "</div>";

} catch (PDOException $e) {
    echo "<div style='background: #fee; padding: 20px; border-radius: 10px; max-width: 600px; margin: 40px auto;'>";
    echo "<h2 style='color: #dc2626;'>❌ Error</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<style>
    body {
        font-family: system-ui, -apple-system, sans-serif;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
        margin: 0;
        padding: 20px;
    }

    .btn {
        display: inline-block;
        padding: 12px 24px;
        background: #4f46e5;
        color: white;
        text-decoration: none;
        border-radius: 6px;
        margin-top: 20px;
        font-weight: 600;
    }

    .btn:hover {
        background: #4338ca;
    }
</style>