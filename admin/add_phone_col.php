<?php
require_once 'db/config.php';

try {
    $pdo->exec("ALTER TABLE paquetes ADD COLUMN telefono_destinatario VARCHAR(20) AFTER email_destinatario");
    echo "Column 'telefono_destinatario' added successfully.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), "Duplicate column name") !== false) {
        echo "Column already exists.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>