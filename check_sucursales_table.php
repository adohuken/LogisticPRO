<?php
require_once 'db/config.php';
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'sucursales'");
    if ($stmt->rowCount() > 0) {
        echo "Tabla 'sucursales' EXISTE.\n";
        $stmt = $pdo->query("DESCRIBE sucursales");
        print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
    } else {
        echo "Tabla 'sucursales' NO EXISTE.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>