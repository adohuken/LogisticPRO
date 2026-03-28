<?php
require_once 'config.php';

echo "<h2>Reparando historial de paquetes...</h2>";

// 1. Obtener paquetes que NO tienen historial
$sql = "SELECT p.id, p.lat_destino, p.lon_destino, p.fecha_creacion 
        FROM paquetes p 
        LEFT JOIN historial_seguimiento h ON p.id = h.paquete_id 
        WHERE h.id IS NULL";

$stmt = $pdo->query($sql);
$paquetes_sin_historial = $stmt->fetchAll(PDO::FETCH_ASSOC);

$count = 0;

if (count($paquetes_sin_historial) > 0) {
    echo "<ul>";
    foreach ($paquetes_sin_historial as $pkg) {
        // Insertar registro inicial
        $stmt_insert = $pdo->prepare("INSERT INTO historial_seguimiento (paquete_id, estado_anterior, estado_nuevo, latitud, longitud, fecha_actualizacion) VALUES (?, NULL, 'pendiente', ?, ?, ?)");

        // Usar la fecha de creación del paquete o NOW() si es nula
        $fecha = $pkg['fecha_creacion'] ? $pkg['fecha_creacion'] : date('Y-m-d H:i:s');

        if ($stmt_insert->execute([$pkg['id'], $pkg['lat_destino'], $pkg['lon_destino'], $fecha])) {
            echo "<li>Paquete ID {$pkg['id']}: Historial generado.</li>";
            $count++;
        } else {
            echo "<li style='color:red'>Paquete ID {$pkg['id']}: Error al generar historial.</li>";
        }
    }
    echo "</ul>";
} else {
    echo "<p>Todos los paquetes ya tienen historial. No se necesitan cambios.</p>";
}

echo "<h3>Proceso completado. $count paquetes actualizados.</h3>";
echo "<p><a href='../admin/dashboard.php'>Volver al Dashboard</a></p>";
?>