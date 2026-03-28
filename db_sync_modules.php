<?php
require_once 'admin/includes/functions.php';

try {
    $pdo->beginTransaction();

    // 1. DELETE Obsolete Modules
    $to_delete = ['bodega', 'inventario', 'ingreso'];
    $placeholders = implode(',', array_fill(0, count($to_delete), '?'));
    $stmt = $pdo->prepare("DELETE FROM modulos WHERE slug IN ($placeholders)");
    $stmt->execute($to_delete);
    echo "Deleted obsolete modules: " . implode(', ', $to_delete) . "\n";

    // 2. Sync Active Modules
    $modules_list = [
        ['slug' => 'dashboard', 'nombre' => 'Dashboard', 'icono' => 'bi-speedometer2', 'orden' => 1],
        ['slug' => 'paquetes', 'nombre' => 'Envíos', 'icono' => 'bi-box-seam', 'orden' => 2],
        ['slug' => 'despacho', 'nombre' => 'Despacho', 'icono' => 'bi-truck', 'orden' => 3],
        ['slug' => 'rutas', 'nombre' => 'Rutas', 'icono' => 'bi-map', 'orden' => 4],
        ['slug' => 'usuarios', 'nombre' => 'Usuarios', 'icono' => 'bi-people', 'orden' => 5],
        ['slug' => 'configuracion', 'nombre' => 'Configuración', 'icono' => 'bi-gear', 'orden' => 6],
        ['slug' => 'preparacion-paquetes', 'nombre' => 'Asignación de Paquetes', 'icono' => 'bi-boxes', 'orden' => 7],
        ['slug' => 'etiquetas', 'nombre' => 'Etiquetas', 'icono' => 'bi-qr-code', 'orden' => 8],
        ['slug' => 'ver-ruta', 'nombre' => 'Ver Ruta', 'icono' => 'bi-geo-alt', 'orden' => 9],
        ['slug' => 'recetas', 'nombre' => 'Recetas', 'icono' => 'bi-receipt', 'orden' => 10],
        ['slug' => 'alistamiento', 'nombre' => 'Alistamiento', 'icono' => 'bi-clipboard-check', 'orden' => 11],
        ['slug' => 'historial-alistamiento', 'nombre' => 'Historial Alistamiento', 'icono' => 'bi-clock-history', 'orden' => 12],
        ['slug' => 'entregas', 'nombre' => 'Entregas', 'icono' => 'bi-box-seam', 'orden' => 13],
        ['slug' => 'historial', 'nombre' => 'Historial', 'icono' => 'bi-clock-history', 'orden' => 14],
        ['slug' => 'mi-ruta', 'nombre' => 'Mi Ruta', 'icono' => 'bi-map', 'orden' => 15],
        ['slug' => 'ordenar-menu', 'nombre' => 'Ordenar Menú', 'icono' => 'bi-list', 'orden' => 16],
        ['slug' => 'optimizar', 'nombre' => 'Optimizar Ruta', 'icono' => 'bi-lightning-charge', 'orden' => 17]
    ];

    $stmt_check = $pdo->prepare("SELECT id FROM modulos WHERE slug = ?");
    $stmt_update = $pdo->prepare("UPDATE modulos SET nombre = ?, icono = ?, orden = ? WHERE id = ?");
    $stmt_insert = $pdo->prepare("INSERT INTO modulos (slug, nombre, icono, orden) VALUES (?, ?, ?, ?)");

    foreach ($modules_list as $mod) {
        $stmt_check->execute([$mod['slug']]);
        $existing = $stmt_check->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            // Update
            $stmt_update->execute([$mod['nombre'], $mod['icono'], $mod['orden'], $existing['id']]);
            echo "Updated: {$mod['slug']} -> {$mod['nombre']}\n";
        } else {
            // Insert
            $stmt_insert->execute([$mod['slug'], $mod['nombre'], $mod['icono'], $mod['orden']]);
            echo "Inserted: {$mod['slug']}\n";
        }
    }

    $pdo->commit();
    echo "Database sync completed successfully.\n";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error: " . $e->getMessage() . "\n";
}
?>