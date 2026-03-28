<?php
require_once __DIR__ . '/../db/config.php';

try {
    // Check if module exists
    $stmt = $pdo->prepare("SELECT id FROM modulos WHERE slug = ?");
    $stmt->execute(['ingreso']);
    $existing = $stmt->fetch();

    if ($existing) {
        echo "El módulo 'Ingreso' ya existe.\n";
    } else {
        // Get max order
        $stmt_order = $pdo->query("SELECT MAX(orden) FROM modulos");
        $max_order = $stmt_order->fetchColumn();
        $new_order = $max_order + 1;

        // Insert
        $stmt_insert = $pdo->prepare("INSERT INTO modulos (nombre, slug, icono, orden) VALUES (?, ?, ?, ?)");
        $stmt_insert->execute(['Ingreso', 'ingreso', 'bi-box-arrow-in-down', $new_order]);

        echo "Módulo 'Ingreso' registrado exitosamente.\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>