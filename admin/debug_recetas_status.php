<?php
require_once '../db/config.php';

echo "<h1>Debug Receta Status v2</h1>";

try {
    // 0. Total Count
    $stmt = $pdo->query("SELECT COUNT(*) FROM recetas");
    $total = $stmt->fetchColumn();
    echo "<h3>Total Recetas: $total</h3>";

    if ($total > 0) {
        // 1. Check ENUM values
        $stmt = $pdo->query("SELECT estado, COUNT(*) as count FROM recetas GROUP BY estado");
        $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "<h2>Conteo por Estado</h2>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Estado</th><th>Cantidad</th></tr>";
        foreach ($stats as $row) {
            echo "<tr><td>'" . ($row['estado'] ?: 'EMPTY/NULL') . "'</td><td>{$row['count']}</td></tr>";
        }
        echo "</table>";

        // 2. Dump all recipes
        echo "<h2>Todas las Recetas (Limit 20)</h2>";
        $stmt = $pdo->query("SELECT id, codigo_factura, estado, usuario_creacion, usuario_alistamiento FROM recetas LIMIT 20");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<pre>";
        print_r($rows);
        echo "</pre>";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>