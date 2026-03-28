<?php
require_once '../db/config.php';

try {
    $stmt = $pdo->query("SELECT * FROM modulos WHERE nombre LIKE '%Despacho Bodega%' OR slug LIKE '%despacho-bodega%'");
    $modules = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<pre>";
    print_r($modules);
    echo "</pre>";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>