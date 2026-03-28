<?php
require_once __DIR__ . '/../db/config.php';

try {
    // 1. Crear tabla intermedia paquete_items
    $sql = "CREATE TABLE IF NOT EXISTS paquete_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        paquete_id INT NOT NULL,
        producto_id INT NOT NULL,
        cantidad INT NOT NULL DEFAULT 1,
        FOREIGN KEY (paquete_id) REFERENCES paquetes(id) ON DELETE CASCADE,
        FOREIGN KEY (producto_id) REFERENCES productos(id),
        INDEX (paquete_id),
        INDEX (producto_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    $pdo->exec($sql);
    echo "Tabla 'paquete_items' creada correctamente.\n";

} catch (PDOException $e) {
    echo "Error al crear tabla: " . $e->getMessage() . "\n";
}
?>