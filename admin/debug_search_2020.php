<?php
require_once '../db/config.php';

$search = "2020";
$stmt = $pdo->prepare("SELECT * FROM recetas WHERE codigo_factura LIKE ? OR cliente LIKE ?");
$stmt->execute(["%$search%", "%$search%"]);
$recetas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "--- RECETAS SEARCH: $search ---\n";
foreach ($recetas as $r) {
    echo "ID: {$r['id']} | Code: {$r['codigo_factura']} | Client: {$r['cliente']} | State: {$r['estado']}\n";
}

$stmt2 = $pdo->prepare("SELECT * FROM paquetes WHERE tracking_id LIKE ? OR destinatario_nombre LIKE ?");
$stmt2->execute(["%$search%", "%$search%"]);
$paquetes = $stmt2->fetchAll(PDO::FETCH_ASSOC);

echo "\n--- PAQUETES SEARCH: $search ---\n";
foreach ($paquetes as $r) {
    echo "ID: {$r['id']} | Tracking: {$r['tracking_id']} | Dest: {$r['destinatario_nombre']} | State: {$r['estado']} | RecetaID: {$r['receta_id']}\n";
}
?>