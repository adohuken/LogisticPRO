<?php
require_once '../db/config.php';

try {
    $stmt = $pdo->prepare("SELECT id, codigo_factura, estado FROM recetas WHERE codigo_factura = ?");
    $stmt->execute(['REC-0009']);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($r) {
        echo "ID: " . $r['id'] . " | Factura: " . $r['codigo_factura'] . " | Estado Raw: '" . $r['estado'] . "'\n";
    } else {
        echo "REC-0009 not found.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>