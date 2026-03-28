<?php
require_once 'db/config.php';

try {
    $pdo->beginTransaction();

    // 1. Get Module ID for 'preparacion-paquetes'
    $stmt = $pdo->prepare("SELECT id FROM modulos WHERE slug = 'preparacion-paquetes'");
    $stmt->execute();
    $modulo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$modulo) {
        throw new Exception("Módulo 'preparacion-paquetes' no encontrado.");
    }
    $mod_id = $modulo['id'];

    // 2. Grant permission to Logistica (Role ID 3)
    // Check if exists
    $stmt = $pdo->prepare("SELECT * FROM permisos WHERE rol_id = 3 AND modulo_id = ?");
    $stmt->execute([$mod_id]);
    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare("INSERT INTO permisos (rol_id, modulo_id, acciones) VALUES (3, ?, 'ver,crear,editar')");
        $stmt->execute([$mod_id]);
        echo "Permiso otorgado a Logística.\n";
    } else {
        echo "Logística ya tenía permiso.\n";
    }

    // 3. Revoke permission from Bodega (Role ID 4)
    $stmt = $pdo->prepare("DELETE FROM permisos WHERE rol_id = 4 AND modulo_id = ?");
    $stmt->execute([$mod_id]);
    echo "Permiso revocado a Bodega.\n";

    // 4. Ensure Admin (Role ID 1) has permission
    $stmt = $pdo->prepare("SELECT * FROM permisos WHERE rol_id = 1 AND modulo_id = ?");
    $stmt->execute([$mod_id]);
    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare("INSERT INTO permisos (rol_id, modulo_id, acciones) VALUES (1, ?, 'ver,crear,editar,eliminar')");
        $stmt->execute([$mod_id]);
        echo "Permiso otorgado a Admin.\n";
    }

    $pdo->commit();
    echo "Actualización de permisos completada.";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>