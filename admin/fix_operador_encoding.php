<?php
/**
 * Script para corregir el encoding de la descripción del rol Operador
 */
require_once '../db/config.php';

try {
    // Actualizar con encoding correcto
    $stmt = $pdo->prepare("UPDATE roles SET descripcion = ? WHERE id = 3");
    $stmt->execute(['Gestión de paquetes y despacho']);

    echo "✅ Descripción actualizada correctamente\n";

    // Verificar
    $stmt = $pdo->query("SELECT id, nombre, descripcion FROM roles WHERE id = 3");
    $rol = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "\nRol actualizado:\n";
    echo "ID: " . $rol['id'] . "\n";
    echo "Nombre: " . $rol['nombre'] . "\n";
    echo "Descripción: " . $rol['descripcion'] . "\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
