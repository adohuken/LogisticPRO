<?php
require_once __DIR__ . '/../db/config.php';

try {
    // 1. Check if module exists
    $stmt = $pdo->prepare("SELECT id FROM modulos WHERE slug = ?");
    $stmt->execute(['inventario']);
    $existing = $stmt->fetch();

    if ($existing) {
        echo "El módulo 'Inventario' ya existe (ID: " . $existing['id'] . ").\n";
    } else {
        // 2. Insert module
        // Get max order
        $stmt_order = $pdo->query("SELECT MAX(orden) FROM modulos");
        $max_order = $stmt_order->fetchColumn();
        $new_order = $max_order + 1;

        $stmt_insert = $pdo->prepare("INSERT INTO modulos (nombre, slug, icono, orden) VALUES (?, ?, ?, ?)");
        $stmt_insert->execute(['Inventario', 'inventario', 'bi-clipboard-check', $new_order]);

        echo "Módulo 'Inventario' registrado exitosamente.\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>