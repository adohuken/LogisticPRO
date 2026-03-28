<?php
require_once 'config.php';

echo "<h2>Agregando Paquetes de Prueba...</h2>";

// Obtener el ID del repartidor Juan
$stmt = $pdo->query("SELECT id FROM usuarios WHERE email = 'juan@logisticpro.com' LIMIT 1");
$repartidor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$repartidor) {
    die("<p style='color:red;'>Error: No se encontró el repartidor Juan. Ejecuta primero database.sql</p>");
}

$repartidor_id = $repartidor['id'];

// Paquetes de prueba con ubicaciones reales en Managua, Nicaragua
$paquetes_prueba = [
    [
        'destinatario' => 'María González',
        'email' => 'maria@ejemplo.com',
        'direccion' => 'Metrocentro, frente a Pizza Hut',
        'descripcion' => 'Caja pequeña - Electrónicos',
        'lat' => 12.1208,
        'lon' => -86.2683
    ],
    [
        'destinatario' => 'Carlos Ramírez',
        'email' => 'carlos@ejemplo.com',
        'direccion' => 'Plaza Inter, entrada principal',
        'descripcion' => 'Sobre - Documentos',
        'lat' => 12.1156,
        'lon' => -86.2361
    ],
    [
        'destinatario' => 'Ana Martínez',
        'email' => 'ana@ejemplo.com',
        'direccion' => 'Universidad Centroamericana (UCA)',
        'descripcion' => 'Paquete mediano - Libros',
        'lat' => 12.1167,
        'lon' => -86.2697
    ],
    [
        'destinatario' => 'Roberto Silva',
        'email' => 'roberto@ejemplo.com',
        'direccion' => 'Rotonda El Güegüense',
        'descripcion' => 'Caja grande - Ropa',
        'lat' => 12.1328,
        'lon' => -86.2508
    ],
    [
        'destinatario' => 'Laura Pérez',
        'email' => 'laura@ejemplo.com',
        'direccion' => 'Galería Santo Domingo',
        'descripcion' => 'Sobre - Tarjetas',
        'lat' => 12.1089,
        'lon' => -86.2503
    ],
    [
        'destinatario' => 'José Hernández',
        'email' => 'jose@ejemplo.com',
        'direccion' => 'Hospital Militar',
        'descripcion' => 'Paquete pequeño - Medicinas',
        'lat' => 12.1419,
        'lon' => -86.2744
    ],
    [
        'destinatario' => 'Patricia López',
        'email' => 'patricia@ejemplo.com',
        'direccion' => 'Mercado Oriental, entrada sur',
        'descripcion' => 'Caja mediana - Repuestos',
        'lat' => 12.1461,
        'lon' => -86.2547
    ],
    [
        'destinatario' => 'Miguel Ángel Torres',
        'email' => 'miguel@ejemplo.com',
        'direccion' => 'Estadio Nacional Denis Martínez',
        'descripcion' => 'Sobre - Boletos',
        'lat' => 12.1361,
        'lon' => -86.2656
    ],
    [
        'destinatario' => 'Sofía Morales',
        'email' => 'sofia@ejemplo.com',
        'direccion' => 'Catedral Metropolitana de Managua',
        'descripcion' => 'Paquete pequeño - Artesanías',
        'lat' => 12.1364,
        'lon' => -86.2514
    ],
    [
        'destinatario' => 'Fernando Castillo',
        'email' => 'fernando@ejemplo.com',
        'direccion' => 'Parque Las Palmas',
        'descripcion' => 'Caja grande - Juguetes',
        'lat' => 12.1278,
        'lon' => -86.2581
    ]
];

$pdo->beginTransaction();

try {
    $count = 0;
    foreach ($paquetes_prueba as $pkg) {
        $tracking_id = 'PKG-' . strtoupper(uniqid());

        // Insertar paquete
        $sql = "INSERT INTO paquetes (tracking_id, destinatario_nombre, email_destinatario, direccion_destino, descripcion, lat_destino, lon_destino, repartidor_id, estado) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $tracking_id,
            $pkg['destinatario'],
            $pkg['email'],
            $pkg['direccion'],
            $pkg['descripcion'],
            $pkg['lat'],
            $pkg['lon'],
            $repartidor_id
        ]);

        $paquete_id = $pdo->lastInsertId();

        // Insertar historial inicial
        $stmt_hist = $pdo->prepare("INSERT INTO historial_seguimiento (paquete_id, estado_anterior, estado_nuevo, latitud, longitud, fecha_actualizacion) 
                                     VALUES (?, NULL, 'pendiente', ?, ?, NOW())");
        $stmt_hist->execute([$paquete_id, $pkg['lat'], $pkg['lon']]);

        echo "<p>✅ Creado: <strong>{$tracking_id}</strong> - {$pkg['destinatario']} ({$pkg['direccion']})</p>";
        $count++;
    }

    $pdo->commit();

    echo "<hr>";
    echo "<h3 style='color: green;'>✅ Se agregaron {$count} paquetes de prueba exitosamente!</h3>";
    echo "<p><strong>Todos asignados a:</strong> Juan Repartidor</p>";
    echo "<p><strong>Estado:</strong> Pendiente</p>";
    echo "<br>";
    echo "<p><a href='../admin/optimizar_ruta.php' style='padding: 10px 20px; background: #0d6efd; color: white; text-decoration: none; border-radius: 5px;'>🗺️ Ir a Optimizar Ruta</a></p>";
    echo "<p><a href='../admin/dashboard.php' style='padding: 10px 20px; background: #198754; color: white; text-decoration: none; border-radius: 5px;'>📊 Ir al Dashboard</a></p>";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>