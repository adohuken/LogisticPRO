<?php
require_once 'db/config.php';
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'configuracion'");
    if ($stmt->rowCount() > 0) {
        echo "Tabla 'configuracion' EXISTE.\n";
        $stmt = $pdo->query("DESCRIBE configuracion");
        print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
    } else {
        echo "Tabla 'configuracion' NO EXISTE.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>