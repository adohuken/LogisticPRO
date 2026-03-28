<?php
require_once '../db/config.php';

try {
    $stmt = $pdo->query("SELECT id, codigo_factura FROM recetas WHERE id = 9");
    $r = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "ID 9 Code: '" . $r['codigo_factura'] . "'\n";

    $stmt = $pdo->prepare("UPDATE recetas SET estado = 'en_ruta' WHERE id = 9");
    $stmt->execute();
    echo "Updated ID 9 by ID. Rows: " . $stmt->rowCount() . "\n";

    $stmt = $pdo->query("SELECT estado FROM recetas WHERE id = 9");
    echo "ID 9 Estado NOW: '" . $stmt->fetchColumn() . "'\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>