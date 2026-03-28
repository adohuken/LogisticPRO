<?php
require_once __DIR__ . '/../db/config.php';

try {
    // 1. Rename 'Paquetes' module to 'Envíos'
    $stmt = $pdo->prepare("UPDATE modulos SET nombre = 'Envíos', icono = 'bi-box-seam-fill' WHERE slug = 'paquetes'");
    $stmt->execute();

    echo "Módulo 'Paquetes' renombrado a 'Envíos' correctamente.\n";

    // 2. Create Recetas tables
    $pdo->exec("CREATE TABLE IF NOT EXISTS recetas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        codigo_factura VARCHAR(50) UNIQUE NOT NULL,
        cliente VARCHAR(100) NOT NULL,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        estado ENUM('borrador', 'procesado') DEFAULT 'borrador'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS receta_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        receta_id INT NOT NULL,
        producto_id INT NOT NULL,
        cantidad INT NOT NULL,
        FOREIGN KEY (receta_id) REFERENCES recetas(id) ON DELETE CASCADE,
        FOREIGN KEY (producto_id) REFERENCES productos(id),
        INDEX (receta_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    echo "Tablas 'recetas' y 'receta_items' creadas.\n";

    // 3. Register 'recetas' module
    $stmt_check = $pdo->prepare("SELECT id FROM modulos WHERE slug = 'recetas'");
    $stmt_check->execute();
    if (!$stmt_check->fetch()) {
        $stmt_order = $pdo->query("SELECT MAX(orden) FROM modulos");
        $max = $stmt_order->fetchColumn();
        $stmt_ins = $pdo->prepare("INSERT INTO modulos (nombre, slug, icono, orden) VALUES ('Recetas', 'recetas', 'bi-file-text', ?)");
        $stmt_ins->execute([$max + 1]);
        echo "Módulo 'Recetas' registrado.\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>