<?php
require_once __DIR__ . '/../db/config.php';

echo "Iniciando generación de datos de prueba...\n";

try {
    // 1. Ensure we have some products
    $productos = [
        ['PROD-001', 'Filtro de Aceite'],
        ['PROD-002', 'Bujía Iridium'],
        ['PROD-003', 'Aceite 10W-30'],
        ['PROD-004', 'Pastillas de Freno'],
        ['PROD-005', 'Amortiguador Delantero'],
        ['PROD-006', 'Batería 12V'],
        ['PROD-007', 'Radiador'],
        ['PROD-008', 'Espejo Retrovisor'],
        ['PROD-009', 'Líquido de Frenos'],
        ['PROD-010', 'Kit de Embrague']
    ];

    $product_ids = [];
    $stmt_check = $pdo->prepare("SELECT id FROM productos WHERE codigo = ?");
    $stmt_ins_prod = $pdo->prepare("INSERT INTO productos (codigo, nombre, cantidad, bodega_id, precio) VALUES (?, ?, 100, 1, 0.00)");

    foreach ($productos as $p) {
        $stmt_check->execute([$p[0]]);
        if ($row = $stmt_check->fetch()) {
            $product_ids[] = $row['id'];
        } else {
            $stmt_ins_prod->execute([$p[0], $p[1]]);
            $product_ids[] = $pdo->lastInsertId();
            echo "Producto creado: {$p[1]}\n";
        }
    }

    // 2. Limpiar datos antiguos
    $pdo->exec("DELETE FROM receta_items");
    $pdo->exec("DELETE FROM recetas");
    $pdo->exec("ALTER TABLE recetas AUTO_INCREMENT = 1");
    echo "Datos antiguos limpiados.\n";

    // 3. Create Recipes (Kits / Templates style)
    $nombres_receta = [
        'Kit Afinamiento Toyota',
        'Paquete Frenos Completo',
        'Kit Reparación Motor',
        'Cambio de Aceite Premium',
        'Kit Suspensión Delantera',
        'Paquete Eléctrico Básico',
        'Kit Embrague Reforzado',
        'Mantenimiento 5000 KM'
    ];

    $stmt_ins_receta = $pdo->prepare("INSERT INTO recetas (codigo_factura, cliente, fecha_creacion, estado) VALUES (?, ?, NOW() - INTERVAL ? HOUR, 'borrador')");
    $stmt_ins_item = $pdo->prepare("INSERT INTO receta_items (receta_id, producto_id, cantidad) VALUES (?, ?, ?)");

    for ($i = 1; $i <= 15; $i++) {
        $code = 'REC-' . str_pad($i, 4, '0', STR_PAD_LEFT);
        $nombre = $nombres_receta[array_rand($nombres_receta)];

        try {
            $stmt_ins_receta->execute([$code, $nombre, rand(1, 48)]);
            $receta_id = $pdo->lastInsertId();

            $num_items = rand(1, 4);
            $used_prods = [];

            for ($j = 0; $j < $num_items; $j++) {
                $prod_id = $product_ids[array_rand($product_ids)];
                if (in_array($prod_id, $used_prods))
                    continue;
                $used_prods[] = $prod_id;

                $qty = rand(1, 5);
                $stmt_ins_item->execute([$receta_id, $prod_id, $qty]);
            }
            echo "Receta creada: $code ($nombre)\n";
        } catch (PDOException $e) {
            echo "Error creando receta: " . $e->getMessage() . "\n";
        }
    }

    echo "¡Datos actualizados! Ahora verás 'Recetas' en lugar de Facturas.\n";

} catch (Exception $e) {
    echo "Error fatal: " . $e->getMessage() . "\n";
}
?>