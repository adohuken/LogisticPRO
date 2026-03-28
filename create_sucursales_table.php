<?php
require_once 'db/config.php';
try {
    $sql = "CREATE TABLE IF NOT EXISTS sucursales (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        direccion TEXT,
        lat DECIMAL(10, 8),
        lon DECIMAL(11, 8),
        telefono VARCHAR(20),
        activo TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "Tabla 'sucursales' creada correctamente.\n";

    // Check if empty, insert "Central" as first branch if needed
    $stmt = $pdo->query("SELECT COUNT(*) FROM sucursales");
    if ($stmt->fetchColumn() == 0) {
        // Try to get config values to seed the first branch
        $stmt_conf = $pdo->query("SELECT clave, valor FROM configuracion WHERE clave IN ('empresa_nombre', 'empresa_lat', 'empresa_lon')");
        $conf = $stmt_conf->fetchAll(PDO::FETCH_KEY_PAIR);

        $nombre = $conf['empresa_nombre'] ?? 'Bodega Central';
        $lat = $conf['empresa_lat'] ?? NULL;
        $lon = $conf['empresa_lon'] ?? NULL;

        $pdo->prepare("INSERT INTO sucursales (nombre, lat, lon) VALUES (?, ?, ?)")->execute([$nombre, $lat, $lon]);
        echo "Sucursal principal creada basada en configuración actual.\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>