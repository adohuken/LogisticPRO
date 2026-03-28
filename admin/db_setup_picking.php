<?php
require_once __DIR__ . '/../db/config.php';

try {
    // 1. Update paquetes ENUM
    // Note: Assuming existing ENUM is ('pendiente', 'en_ruta', 'entregado', 'no_entregado')
    // We add 'picking' at the beginning.
    $sql = "ALTER TABLE paquetes MODIFY COLUMN estado ENUM('picking', 'pendiente', 'en_ruta', 'entregado', 'no_entregado') DEFAULT 'pendiente'";
    $pdo->exec($sql);
    echo "Columna 'estado' actualizada con 'picking'.\n";

    // 2. Register 'alistamiento' module for Bodega
    $stmt_check = $pdo->prepare("SELECT id FROM modulos WHERE slug = 'alistamiento'");
    $stmt_check->execute();
    if (!$stmt_check->fetch()) {
        $stmt_order = $pdo->query("SELECT MAX(orden) FROM modulos");
        $max = $stmt_order->fetchColumn();
        $stmt_ins = $pdo->prepare("INSERT INTO modulos (nombre, slug, icono, orden) VALUES ('Alistamiento', 'alistamiento', 'bi-clipboard-check', ?)");
        $stmt_ins->execute([$max + 1]);
        echo "Módulo 'Alistamiento' registrado.\n";
    }

    // 3. Grant permission to 'bodega' user (and admin)
    // Assuming 'bodega' role can access it.
    // Permissions are usually handled via 'permisos' table linking rol_id and modulo_id.
    // Let's grant to 'admin' and 'bodega'.

    // Get module ID
    $stmt_mod_id = $pdo->prepare("SELECT id FROM modulos WHERE slug = 'alistamiento'");
    $stmt_mod_id->execute();
    $mod_id = $stmt_mod_id->fetchColumn();

    if ($mod_id) {
        $roles = ['admin', 'bodega'];
        foreach ($roles as $rol_slug) {
            $stmt_rol = $pdo->prepare("SELECT id FROM roles WHERE nombre = ?");
            $stmt_rol->execute([$rol_slug]);
            $rol_id = $stmt_rol->fetchColumn();

            if ($rol_id) {
                // Check if exists
                $stmt_perm_check = $pdo->prepare("SELECT id FROM permisos WHERE rol_id = ? AND modulo_id = ?");
                $stmt_perm_check->execute([$rol_id, $mod_id]);
                if (!$stmt_perm_check->fetch()) {
                    $stmt_perm_ins = $pdo->prepare("INSERT INTO permisos (rol_id, modulo_id, p_ver, p_crear, p_editar, p_eliminar) VALUES (?, ?, 1, 1, 1, 0)");
                    $stmt_perm_ins->execute([$rol_id, $mod_id]);
                    echo "Permisos otorgados a '$rol_slug'.\n";
                }
            }
        }
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>