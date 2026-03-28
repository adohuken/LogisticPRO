<?php
/**
 * Migración: Crear tabla de ubicaciones en tiempo real
 */
require_once 'config.php';

try {
    // Crear tabla de ubicaciones
    $sql = "CREATE TABLE IF NOT EXISTS ubicaciones_repartidor (
        id INT AUTO_INCREMENT PRIMARY KEY,
        repartidor_id INT NOT NULL,
        latitud DECIMAL(10, 8) NOT NULL,
        longitud DECIMAL(11, 8) NOT NULL,
        precision_metros FLOAT DEFAULT NULL,
        velocidad FLOAT DEFAULT NULL,
        heading FLOAT DEFAULT NULL,
        fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_repartidor (repartidor_id),
        FOREIGN KEY (repartidor_id) REFERENCES usuarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $pdo->exec($sql);
    echo "✅ Tabla 'ubicaciones_repartidor' creada exitosamente.\n";

    // Crear índice para consultas rápidas
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_fecha ON ubicaciones_repartidor(fecha_actualizacion)");
    echo "✅ Índice creado.\n";

    echo "\n📍 La tabla está lista para tracking en tiempo real.\n";

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>