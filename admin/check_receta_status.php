<?php
require_once '../db/config.php';
$stmt = $pdo->query("SELECT id, codigo_factura, estado FROM recetas LIMIT 10");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo "ID: {$r['id']} | Factura: {$r['codigo_factura']} | Estado: {$r['estado']}\n";
}
?>