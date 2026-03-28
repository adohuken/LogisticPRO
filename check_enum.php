<?php
require_once 'db/config.php';
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM paquetes LIKE 'estado'");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "ENUM Values: " . $row['Type'];
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>