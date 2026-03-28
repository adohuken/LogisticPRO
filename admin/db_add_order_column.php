<?php
require_once '../db/config.php';

try {
    // Add orden_visita column if not exists
    $pdo->exec("ALTER TABLE paquetes ADD COLUMN orden_visita INT DEFAULT 9999");
    echo "Columna 'orden_visita' agregada o ya existente.";
} catch (PDOException $e) {
    // Column might already exist
    echo "Nota: " . $e->getMessage();
}
?>