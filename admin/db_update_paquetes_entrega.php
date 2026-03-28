<?php
require_once '../db/config.php';

try {
    $pdo->exec("ALTER TABLE paquetes ADD COLUMN fecha_entrega DATETIME NULL");
    echo "Column fecha_entrega added successfully.\n";
} catch (PDOException $e) {
    echo "Error adding fecha_entrega: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE paquetes ADD COLUMN nombre_recibe VARCHAR(100) NULL");
    echo "Column nombre_recibe added successfully.\n";
} catch (PDOException $e) {
    echo "Error adding nombre_recibe: " . $e->getMessage() . "\n";
}
?>