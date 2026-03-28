<?php
require_once '../db/config.php';
header('Content-Type: text/plain');

$code = '2020';
echo "DIAGNOSTICO_SIMPLE_START\n";

$stmt = $pdo->prepare("SELECT id, codigo_factura, estado FROM recetas WHERE codigo_factura = ?");
$stmt->execute([$code]);
$receta = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$receta) {
    echo "RECETA_NOT_FOUND\n";
} else {
    echo "RECETA_ID:{$receta['id']}\n";
    echo "RECETA_ESTADO:{$receta['estado']}\n";

    $stmt_pkg = $pdo->prepare("SELECT id, tracking_id, estado FROM paquetes WHERE receta_id = ?");
    $stmt_pkg->execute([$receta['id']]);
    $paquetes = $stmt_pkg->fetchAll(PDO::FETCH_ASSOC);

    if (empty($paquetes)) {
        echo "PAQUETES_COUNT:0\n";
    } else {
        echo "PAQUETES_COUNT:" . count($paquetes) . "\n";
        foreach ($paquetes as $p) {
            echo "PKG_DATA:{$p['id']}|{$p['tracking_id']}|{$p['estado']}\n";
        }
    }
}
echo "DIAGNOSTICO_SIMPLE_END\n";
?>