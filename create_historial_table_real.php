<?php
// Script to create historial_paquetes table
require_once 'db/config.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS historial_paquetes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        paquete_id INT NOT NULL,
        estado_anterior VARCHAR(50),
        nuevo_estado VARCHAR(50) NOT NULL,
        usuario_id INT, -- Quien hizo el cambio (repartidor o admin)
        fecha_cambio DATETIME DEFAULT CURRENT_TIMESTAMP,
        detalles TEXT, -- JSON o texto extra (ej: 'Asignado a Juan')
        FOREIGN KEY (paquete_id) REFERENCES paquetes(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

    $pdo->exec($sql);
    echo "Tabla historial_paquetes creada correctamente.";

} catch (PDOException $e) {
    echo "Error creando tabla: " . $e->getMessage();
}
?>