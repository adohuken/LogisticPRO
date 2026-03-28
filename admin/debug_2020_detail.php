<?php
require_once '../db/config.php';

header('Content-Type: text/plain');

$code = '2020';

echo "=== DIAGNÓSTICO PARA RECETA: $code ===\n\n";

// 1. Check Receta
$stmt = $pdo->prepare("SELECT * FROM recetas WHERE codigo_factura = ?");
$stmt->execute([$code]);
$receta = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$receta) {
    die("❌ No se encontró ninguna receta con el código $code.\n");
}

echo "✅ RECETA ENCONTRADA:\n";
print_r($receta);
echo "\n";

// 2. Check Paquetes linked to this Receta
$stmt_pkg = $pdo->prepare("SELECT * FROM paquetes WHERE receta_id = ?");
$stmt_pkg->execute([$receta['id']]);
$paquetes = $stmt_pkg->fetchAll(PDO::FETCH_ASSOC);

if (empty($paquetes)) {
    echo "⚠️ NO existen paquetes creados para esta receta. (La receta debería estar en 'alistada' si no se ha creado envío).\n";
    if ($receta['estado'] != 'alistada') {
        echo "   ❗ INCONSISTENCIA: La receta tiene estado '{$receta['estado']}' pero no tiene paquetes.\n";
    }
} else {
    echo "📦 PAQUETES ASOCIADOS (" . count($paquetes) . "):\n";
    foreach ($paquetes as $p) {
        echo "   - ID: {$p['id']}\n";
        echo "     Tracking: {$p['tracking_id']}\n";
        echo "     Estado: {$p['estado']}\n";
        echo "     Repartidor ID: {$p['repartidor_id']}\n";
        echo "     Fecha Creación: {$p['fecha_creacion']}\n";
        echo "     Destinatario: {$p['destinatario_nombre']}\n";
        echo "--------------------------------------------------\n";
    }
}
?>