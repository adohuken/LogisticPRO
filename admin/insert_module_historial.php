<?php
require_once '../db/config.php';

try {
    // 1. Check if exists
    $stmt = $pdo->prepare("SELECT id FROM modulos WHERE slug = ?");
    $stmt->execute(['historial-alistamiento']);
    $exists = $stmt->fetch();

    if ($exists) {
        $modulo_id = $exists['id'];
        echo "Module already exists items (ID: $modulo_id).\n";
    } else {
        // 2. Insert Module
        $stmt = $pdo->prepare("INSERT INTO modulos (nombre, slug, icono, orden) VALUES (?, ?, ?, ?)");
        $stmt->execute(['Historial Alistamiento', 'historial-alistamiento', 'bi-clock-history', 15]);
        $modulo_id = $pdo->lastInsertId();
        echo "Module inserted (ID: $modulo_id).\n";
    }

    // 3. Permissions (Admin = 1, Bodega = 2)
    $roles = [1, 2];
    foreach ($roles as $rol_id) {
        $stmt = $pdo->prepare("SELECT id FROM permisos WHERE rol_id = ? AND modulo_id = ?");
        $stmt->execute([$rol_id, $modulo_id]);
        if (!$stmt->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO permisos (rol_id, modulo_id, acciones) VALUES (?, ?, ?)");
            $stmt->execute([$rol_id, $modulo_id, 'ver_modulo,ver_detalles']);
            echo "Permission granted to Role ID $rol_id.\n";
        } else {
            echo "Permission already exists for Role ID $rol_id.\n";
        }
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>