<?php
header('Content-Type: text/html; charset=utf-8');
require_once 'db/config.php';

try {
    // Force UTF-8 names via PHP to avoid terminal encoding issues
    $pdo->exec("UPDATE modulos SET nombre = 'Configuración' WHERE slug = 'configuracion'");
    $pdo->exec("UPDATE roles SET descripcion = 'Gestión de paquetes y despacho' WHERE id = 3");
    $pdo->exec("UPDATE roles SET descripcion = 'Personal de bodega y almacén' WHERE id = 4");
    echo "Encoding fixed successfully via PHP.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>