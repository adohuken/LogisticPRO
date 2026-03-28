<?php
require_once 'db/config.php';
try {
    // Create Table
    $sql = "CREATE TABLE IF NOT EXISTS configuracion (
        id INT AUTO_INCREMENT PRIMARY KEY,
        clave VARCHAR(50) NOT NULL UNIQUE,
        valor TEXT,
        descripcion VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "Tabla 'configuracion' creada o verificada.\n";

    // Insert Default Values
    $defaults = [
        'empresa_lat' => ['12.136389', 'Latitud de la Empresa'],
        'empresa_lon' => ['-86.251389', 'Longitud de la Empresa'],
        'empresa_nombre' => ['LogisticPRO', 'Nombre de la Empresa'],
        'radio_busqueda' => ['10', 'Radio de búsqueda predeterminado (km)']
    ];

    foreach ($defaults as $key => $data) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO configuracion (clave, valor, descripcion) VALUES (?, ?, ?)");
        $stmt->execute([$key, $data[0], $data[1]]);
    }
    echo "Valores por defecto insertados.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>