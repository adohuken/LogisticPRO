<?php
session_start();
require_once '../db/config.php';
require_once '../lib/QRCode.php';

// Verificar acceso admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id'])) {
    die('ID de paquete no especificado');
}

$paquete_id = $_GET['id'];

// Obtener datos del paquete
$stmt = $pdo->prepare("SELECT p.*, u.nombre as repartidor_nombre FROM paquetes p LEFT JOIN usuarios u ON p.repartidor_id = u.id WHERE p.id = ?");
$stmt->execute([$paquete_id]);
$paquete = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$paquete) {
    die('Paquete no encontrado');
}

// URL de rastreo
$tracking_url = "http://localhost/LogisticPRO/index.php?tracking=" . $paquete['tracking_id'];
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Etiqueta - <?php echo $paquete['tracking_id']; ?></title>
    <style>
        @page {
            margin: 0;
        }

        body {
            margin: 0;
            padding: 20px;
            font-family: Arial, sans-serif;
        }

        .label {
            width: 10cm;
            height: 15cm;
            border: 2px solid #000;
            padding: 15px;
            box-sizing: border-box;
            page-break-after: always;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #0d6efd;
        }

        .tracking {
            font-size: 18px;
            font-weight: bold;
            margin: 10px 0;
        }

        .section {
            margin: 15px 0;
        }

        .section-title {
            font-weight: bold;
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }

        .section-content {
            font-size: 14px;
            border: 1px solid #ddd;
            padding: 8px;
            background: #f9f9f9;
        }

        .qr-container {
            text-align: center;
            margin: 15px 0;
        }

        .qr-container img {
            width: 150px;
            height: 150px;
        }

        .footer {
            text-align: center;
            font-size: 10px;
            color: #999;
            margin-top: 15px;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }

        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="no-print" style="text-align: center; margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; font-size: 16px; cursor: pointer;">
            🖨️ Imprimir Etiqueta
        </button>
        <button onclick="window.close()"
            style="padding: 10px 20px; font-size: 16px; cursor: pointer; margin-left: 10px;">
            ✖ Cerrar
        </button>
    </div>

    <div class="label">
        <div class="header">
            <div class="logo">📦 LogisticPRO</div>
            <div class="tracking"><?php echo htmlspecialchars($paquete['tracking_id']); ?></div>
        </div>

        <div class="section">
            <div class="section-title">DESTINATARIO</div>
            <div class="section-content">
                <strong><?php echo htmlspecialchars($paquete['destinatario_nombre']); ?></strong>
            </div>
        </div>

        <div class="section">
            <div class="section-title">DIRECCIÓN DE ENTREGA</div>
            <div class="section-content">
                <?php echo htmlspecialchars($paquete['direccion_destino']); ?>
            </div>
        </div>

        <?php if ($paquete['descripcion']): ?>
            <div class="section">
                <div class="section-title">DESCRIPCIÓN</div>
                <div class="section-content">
                    <?php echo htmlspecialchars($paquete['descripcion']); ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="section">
            <div class="section-title">REPARTIDOR ASIGNADO</div>
            <div class="section-content">
                <?php echo htmlspecialchars($paquete['repartidor_nombre'] ?? 'Sin asignar'); ?>
            </div>
        </div>

        <div class="qr-container">
            <img src="<?php echo QRCode::png($tracking_url, 150); ?>" alt="QR Code" />
            <div style="font-size: 10px; margin-top: 5px;">Escanea para rastrear</div>
        </div>

        <div class="footer">
            Fecha de creación: <?php echo date('d/m/Y H:i', strtotime($paquete['fecha_creacion'])); ?><br>
            Coordenadas: <?php echo $paquete['lat_destino']; ?>, <?php echo $paquete['lon_destino']; ?>
        </div>
    </div>
</body>

</html>