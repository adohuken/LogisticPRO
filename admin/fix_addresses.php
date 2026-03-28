<?php
require_once '../db/config.php';
require_once 'includes/functions.php';

// Asegurar que solo admin pueda ejecutar esto
require_permission('paquetes', 'editar');

$message = "";

// 1. Obtener paquetes con coordenadas pero sin dirección textual
$stmt = $pdo->query("SELECT id, lat_destino, lon_destino FROM paquetes WHERE direccion_destino LIKE '%Pendiente%' AND lat_destino != 0 AND lon_destino != 0 LIMIT 50");
$pendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!empty($_POST['ejecutar'])) {
    $count = 0;
    foreach ($pendientes as $p) {
        $lat = $p['lat_destino'];
        $lon = $p['lon_destino'];

        // Nominatim API (OpenStreetMap)
        $url = "https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=$lat&lon=$lon";

        $opts = [
            "http" => [
                "header" => "User-Agent: LogisticPRO/1.0 (admin@logisticpro.com)\r\n"
            ]
        ];

        $context = stream_context_create($opts);
        $json = file_get_contents($url, false, $context);

        if ($json) {
            $data = json_decode($json, true);
            if (!empty($data['display_name'])) {
                $direccion = $data['display_name'];

                $update = $pdo->prepare("UPDATE paquetes SET direccion_destino = ? WHERE id = ?");
                $update->execute([$direccion, $p['id']]);
                $count++;

                // Respetar límite de tasa de API (1 seg)
                sleep(1);
            }
        }
    }
    $message = "Se actualizaron $count paquetes correctamente.";
    // Recargar lista
    $stmt = $pdo->query("SELECT id, lat_destino, lon_destino FROM paquetes WHERE direccion_destino LIKE '%Pendiente%' AND lat_destino != 0 AND lon_destino != 0 LIMIT 50");
    $pendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Corregir Direcciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light p-5">
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h4>Herramienta de Corrección de Direcciones</h4>
        </div>
        <div class="card-body">
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <p>Se encontraron <strong>
                    <?php echo count($pendientes); ?>
                </strong> paquetes con coordenadas pero dirección "Pendiente".</p>

            <?php if (count($pendientes) > 0): ?>
                <form method="POST">
                    <input type="hidden" name="ejecutar" value="1">
                    <button type="submit" class="btn btn-success btn-lg">Corregir Automáticamente</button>
                </form>
                <div class="mt-3 text-muted">Nota: Esto puede tardar unos segundos ya que consulta la API por cada paquete.
                </div>
            <?php else: ?>
                <div class="alert alert-info">¡Todo limpio! No hay direcciones pendientes de corrección.</div>
                <a href="paquetes.php" class="btn btn-primary">Volver a Paquetes</a>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>