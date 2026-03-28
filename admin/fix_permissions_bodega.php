<?php
require_once '../db/config.php';

try {
    // 1. Get Module ID
    $stmt = $pdo->prepare("SELECT id FROM modulos WHERE slug = ?");
    $stmt->execute(['historial-alistamiento']);
    $mod = $stmt->fetch();

    if (!$mod) {
        die("Module not found!");
    }

    $modulo_id = $mod['id'];
    $bodega_role_id = 4; // Confirmed ID

    // 2. Check/Insert Permission
    $stmt = $pdo->prepare("SELECT id FROM permisos WHERE rol_id = ? AND modulo_id = ?");
    $stmt->execute([$bodega_role_id, $modulo_id]);

    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare("INSERT INTO permisos (rol_id, modulo_id, acciones) VALUES (?, ?, ?)");
        $stmt->execute([$bodega_role_id, $modulo_id, 'ver_modulo,ver_detalles']);
        echo "FIXED: Permission granted to Bodega (Role ID 4).\n";
    } else {
        echo "Permission already exists for Role ID 4.\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>