<?php
require_once __DIR__ . '/../db/config.php';

try {
    // Definir la tabla 'productos'
    // id, codigo_barras (sku), nombre, descripcion, cantidad, user_id (bodega_id), fecha_creacion
    $sql = "CREATE TABLE IF NOT EXISTS productos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        codigo VARCHAR(50) UNIQUE NOT NULL,
        nombre VARCHAR(100) NOT NULL,
        descripcion TEXT,
        cantidad INT DEFAULT 0,
        precio DECIMAL(10,2) DEFAULT 0.00,
        bodega_id INT NOT NULL, -- Asocia el producto a un usuario tipo bodega o locación
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (bodega_id),
        INDEX (codigo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    $pdo->exec($sql);
    echo "Tabla 'productos' creada o verificada exitosamente.\n";

} catch (PDOException $e) {
    echo "Error al crear tabla: " . $e->getMessage() . "\n";
}
?>