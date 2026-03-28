<?php
require_once 'db/config.php';
try {
    $stmt = $pdo->query("DESCRIBE paquetes");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('telefono_destinatario', $columns)) {
        echo "CONFIRMED: Column 'telefono_destinatario' exists in table 'paquetes'.\n";
    } else {
        echo "ERROR: Column 'telefono_destinatario' MISSING in table 'paquetes'.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>