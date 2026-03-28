<?php
require_once '../db/config.php';

try {
    // Add 'en_ruta' to the ENUM list
    $sql = "ALTER TABLE recetas MODIFY COLUMN estado ENUM('pendiente','alistado','asignado','retirado','entregado','en_ruta') DEFAULT 'pendiente'";
    $pdo->exec($sql);
    echo "Table ALTERED successfully.\n";

    // NOW run the repair for REC-0009 and REC-0006
    $pdo->exec("UPDATE recetas SET estado = 'en_ruta' WHERE id IN (6, 9)");
    echo "Fixed IDs 6 and 9.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>