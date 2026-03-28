<?php
/**
 * Debug: Lista todos los módulos y sus permisos para el rol Repartidor (ID 2)
 */
require_once 'config.php';

echo "<h2>Módulos en el sistema</h2>";
$modulos = $pdo->query("SELECT * FROM modulos ORDER BY orden ASC")->fetchAll(PDO::FETCH_ASSOC);
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Nombre</th><th>Slug</th><th>Icono</th><th>Orden</th></tr>";
foreach ($modulos as $m) {
    echo "<tr>";
    echo "<td>{$m['id']}</td>";
    echo "<td>{$m['nombre']}</td>";
    echo "<td>{$m['slug']}</td>";
    echo "<td>{$m['icono']}</td>";
    echo "<td>{$m['orden']}</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>Permisos para Repartidor (rol_id = 2)</h2>";
$permisos = $pdo->query("SELECT p.*, m.nombre as modulo_nombre, m.slug FROM permisos p JOIN modulos m ON p.modulo_id = m.id WHERE p.rol_id = 2")->fetchAll(PDO::FETCH_ASSOC);
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Módulo</th><th>Slug</th><th>Permiso</th></tr>";
foreach ($permisos as $p) {
    echo "<tr>";
    echo "<td>{$p['id']}</td>";
    echo "<td>{$p['modulo_nombre']}</td>";
    echo "<td>{$p['slug']}</td>";
    echo "<td>{$p['permiso']}</td>";
    echo "</tr>";
}
echo "</table>";
?>