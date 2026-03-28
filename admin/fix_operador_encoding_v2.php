<?php
require_once '../db/config.php';

try {
    // Establecer encoding UTF-8
    $pdo->exec("SET NAMES utf8mb4");

    // Actualizar la descripción del rol Operador
    $stmt = $pdo->prepare("UPDATE roles SET descripcion = :descripcion WHERE nombre = 'Operador'");
    $stmt->execute([
        ':descripcion' => 'Gestión de paquetes y despacho'
    ]);

    // Verificar el cambio
    $stmt = $pdo->query("SELECT id, nombre, descripcion FROM roles WHERE nombre = 'Operador'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    echo "✓ Actualización exitosa\n";
    echo "ID: " . $result['id'] . "\n";
    echo "Nombre: " . $result['nombre'] . "\n";
    echo "Descripción: " . $result['descripcion'] . "\n";

} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
