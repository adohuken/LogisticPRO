<?php
require_once '../db/config.php';

echo "<h1>Restaurando Módulos y Permisos...</h1>";

try {
    $sql = file_get_contents('seed_modules.sql');
    $pdo->exec($sql);
    echo "<p style='color:green'><strong>¡Éxito!</strong> Los módulos 'Despacho', 'Paquetes', 'Rutas', etc., han sido restaurados en la base de datos.</p>";
    echo "<p>Por favor, recarga tu panel de administración (F5).</p>";
    echo "<a href='dashboard.php'>Ir al Dashboard</a>";
} catch (PDOException $e) {
    echo "<p style='color:red'>Error al ejecutar el script SQL: " . $e->getMessage() . "</p>";
}
?>