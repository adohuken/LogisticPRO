<?php
require_once __DIR__ . '/../db/config.php';

try {
    // Update recetas ENUM to include 'alistado'
    $sql = "ALTER TABLE recetas MODIFY COLUMN estado ENUM('borrador', 'alistado', 'procesado') DEFAULT 'borrador'";
    $pdo->exec($sql);
    echo "Columna 'estado' en tabla 'recetas' actualizada con 'alistado'.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>