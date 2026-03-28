<?php
require_once '../db/config.php';

echo "<h1>Debug Repartidores</h1>";

try {
    // 1. List Repartidores
    $stmt = $pdo->query("SELECT id, nombre, rol, rol_id FROM usuarios WHERE rol = 'repartidor' OR rol_id = 2");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<h3>Usuarios (Repartidores)</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Nombre</th><th>Rol</th><th>Rol ID</th></tr>";
    foreach ($users as $u) {
        echo "<tr>";
        echo "<td>{$u['id']}</td>";
        echo "<td>{$u['nombre']}</td>";
        echo "<td>{$u['rol']}</td>";
        echo "<td>{$u['rol_id']}</td>";
        echo "</tr>";
    }
    echo "</table>";

    // 2. Check Packages again with joined names
    echo "<h3>Paquetes 'Asignado'</h3>";
    $stmt = $pdo->query("
        SELECT p.id, p.tracking_id, p.estado, p.repartidor_id, u.nombre as repartidor_nombre 
        FROM paquetes p 
        LEFT JOIN usuarios u ON p.repartidor_id = u.id 
        WHERE p.estado = 'asignado'
    ");
    $pkgs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Pkg ID</th><th>Tracking</th><th>Estado</th><th>Rep ID</th><th>Rep Nombre</th></tr>";
    foreach ($pkgs as $p) {
        echo "<tr>";
        echo "<td>{$p['id']}</td>";
        echo "<td>{$p['tracking_id']}</td>";
        echo "<td>{$p['estado']}</td>";
        echo "<td>{$p['repartidor_id']}</td>";
        echo "<td>{$p['repartidor_nombre']}</td>";
        echo "</tr>";
    }
    echo "</table>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>