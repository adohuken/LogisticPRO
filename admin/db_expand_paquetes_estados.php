<?php
require_once '../db/config.php';

echo "<h1>Expandir Estados de Paquetes</h1>";

try {
    // 1. Alter Table
    $sql = "ALTER TABLE paquetes 
            MODIFY COLUMN estado ENUM('picking', 'pendiente', 'asignado', 'retirado', 'en_ruta', 'entregado', 'no_entregado') 
            DEFAULT 'pendiente'";

    $pdo->exec($sql);
    echo "<div class='alert alert-success'>Tabla `paquetes` actualizada con nuevos estados (asignado, retirado).</div>";

    // 2. Fix bad data (empty 'estado')
    // Asumimos que los que están vacíos eran intentos de 'asignado' (creados desde preparacion_paquetes.php)
    $stmt = $pdo->prepare("UPDATE paquetes SET estado = 'asignado' WHERE estado = '' OR estado IS NULL");
    $stmt->execute();
    $count = $stmt->rowCount();

    echo "<div class='alert alert-info'>Se corrigieron $count paquetes con estado vacío (set a 'asignado').</div>";

} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
}
?>