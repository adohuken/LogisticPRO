<?php
require_once '../db/config.php';

try {
    $pdo->exec("ALTER TABLE recetas ADD COLUMN fecha_alistamiento DATETIME NULL");
    echo "Column fecha_alistamiento added successfully.\n";
} catch (PDOException $e) {
    echo "Error adding fecha_alistamiento: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE recetas ADD COLUMN usuario_alistamiento INT NULL");
    echo "Column usuario_alistamiento added successfully.\n";
} catch (PDOException $e) {
    echo "Error adding usuario_alistamiento: " . $e->getMessage() . "\n";
}
?>