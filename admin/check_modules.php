<?php
require_once '../db/config.php';

echo "<h1>Listado de Módulos en Base de Datos</h1>";

try {
    $stmt = $pdo->query("SELECT * FROM modulos ORDER BY orden ASC");
    $modulos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($modulos)) {
        echo "<p style='color:red'>LA TABLA MODULOS ESTÁ VACÍA.</p>";
    } else {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Slug</th><th>Icono</th><th>Orden</th></tr>";
        foreach ($modulos as $m) {
            echo "<tr>";
            echo "<td>" . $m['id'] . "</td>";
            echo "<td>" . $m['nombre'] . "</td>";
            echo "<td>" . $m['slug'] . "</td>";
            echo "<td>" . $m['icono'] . "</td>";
            echo "<td>" . $m['orden'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>