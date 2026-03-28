<?php
require_once '../db/config.php';

try {
    $stmt = $pdo->query("SELECT id, codigo_factura, estado FROM recetas");
    $recetas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "--- RAW STATUS DUMP ---\n";
    foreach ($recetas as $r) {
        echo "ID: " . $r['id'] . " | Factura: " . $r['codigo_factura'] . " | Estado Raw: '" . $r['estado'] . "'\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>