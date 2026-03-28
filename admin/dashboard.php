<?php
session_start();
require_once '../db/config.php';
require_once 'includes/functions.php';

// Verificar permisos
if (!check_permission('dashboard', 'ver')) {
    header("Location: ../login.php");
    exit;
}

// Redirección de seguridad: Si es repartidor, enviar a SU dashboard
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'repartidor') {
    header("Location: ../repartidor/dashboard.php");
    exit;
}

// --- KPIs Principales ---
// 1. Total Envíos (Hoy)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM paquetes WHERE DATE(fecha_creacion) = CURDATE()");
$stmt->execute();
$total_hoy = $stmt->fetchColumn();

// 2. Entregados (Hoy)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM historial_seguimiento WHERE estado_nuevo = 'entregado' AND DATE(fecha_actualizacion) = CURDATE()");
$stmt->execute();
$entregados_hoy = $stmt->fetchColumn();

// 3. Pendientes (Total)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM paquetes WHERE estado IN ('pendiente', 'en_ruta')");
$stmt->execute();
$pendientes_total = $stmt->fetchColumn();

// 4. Repartidores Activos (Hoy) - Se considera activo si tuvo actividad en historial hoy
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT u.id) 
                       FROM usuarios u 
                       JOIN historial_seguimiento h ON h.latitud IS NOT NULL 
                       JOIN paquetes p ON h.paquete_id = p.id 
                       WHERE u.rol = 'repartidor' AND p.repartidor_id = u.id AND DATE(h.fecha_actualizacion) = CURDATE()");
// Nota: La consulta original era un poco ambigua, esta intenta ser más precisa basada en actividad. 
// Si falla, revertir a la simple query de paquetes.
// Fallback simple:
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT p.repartidor_id) 
                       FROM historial_seguimiento h 
                       JOIN paquetes p ON h.paquete_id = p.id 
                       WHERE DATE(h.fecha_actualizacion) = CURDATE()");
$stmt->execute();
$repartidores_activos = $stmt->fetchColumn();


// --- Datos para Gráficos ---

// A. Envíos Últimos 7 Días (Gráfico de Barras)
$stmt = $pdo->query("
    SELECT DATE(fecha_creacion) as fecha, COUNT(*) as total 
    FROM paquetes 
    WHERE fecha_creacion >= DATE(NOW()) - INTERVAL 7 DAY 
    GROUP BY DATE(fecha_creacion) 
    ORDER BY fecha ASC
");
$chart_data_shipments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// B. Distribución de Estados (Gráfico de Dona)
$stmt = $pdo->query("SELECT estado, COUNT(*) as total FROM paquetes GROUP BY estado");
$chart_data_status = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Actividad Reciente ---
$stmt = $pdo->prepare("
    SELECT h.*, p.tracking_id, p.destinatario_nombre, u.nombre as repartidor_nombre
    FROM historial_seguimiento h
    JOIN paquetes p ON h.paquete_id = p.id
    LEFT JOIN usuarios u ON p.repartidor_id = u.id
    ORDER BY h.fecha_actualizacion DESC
    LIMIT 8
");
$stmt->execute();
$actividad_reciente = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<!-- Add Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="container-fluid px-4 py-4">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h2 class="fw-bold mb-1" style="color: var(--text-primary);">Panel de Control</h2>
            <p class="text-muted mb-0">Bienvenido de nuevo, <?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
        </div>
        <div>
            <button id="exportBtn" class="btn btn-white shadow-sm me-2"><i class="bi bi-download me-2"></i>Exportar
                Reporte</button>
            <a href="nuevo_paquete.php" class="btn btn-primary shadow-lg"><i class="bi bi-plus-lg me-2"></i>Crear
                Envío</a>
        </div>
    </div>

    <!-- KPI Cards Row -->
    <div class="row g-4 mb-5">
        <!-- Card 1 -->
        <div class="col-xl-3 col-md-6">
            <div class="card glass-card border-0 h-100 position-relative overflow-hidden">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div>
                            <p class="text-muted fw-bold text-uppercase small mb-1">Envíos Hoy</p>
                            <h2 class="display-5 fw-bold mb-0 text-primary"><?php echo $total_hoy; ?></h2>
                        </div>
                        <div class="icon-box bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-box-seam"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-center small">
                        <span class="badge bg-success bg-opacity-10 text-success me-2"><i
                                class="bi bi-arrow-up-short"></i> Actualizado</span>
                        <span class="text-muted">en tiempo real</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2 -->
        <div class="col-xl-3 col-md-6">
            <div class="card glass-card border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div>
                            <p class="text-muted fw-bold text-uppercase small mb-1">Entregados</p>
                            <h2 class="display-5 fw-bold mb-0 text-success"><?php echo $entregados_hoy; ?></h2>
                        </div>
                        <div class="icon-box bg-success bg-opacity-10 text-success">
                            <i class="bi bi-check-circle"></i>
                        </div>
                    </div>
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar bg-success"
                            style="width: <?php echo ($total_hoy > 0) ? ($entregados_hoy / $total_hoy * 100) : 0; ?>%">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3 -->
        <div class="col-xl-3 col-md-6">
            <div class="card glass-card border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div>
                            <p class="text-muted fw-bold text-uppercase small mb-1">Pendientes</p>
                            <h2 class="display-5 fw-bold mb-0 text-warning"><?php echo $pendientes_total; ?></h2>
                        </div>
                        <div class="icon-box bg-warning bg-opacity-10 text-warning">
                            <i class="bi bi-clock-history"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-center small text-muted">
                        <i class="bi bi-info-circle me-1"></i> Requieren atención
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 4 -->
        <div class="col-xl-3 col-md-6">
            <div class="card glass-card border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div>
                            <p class="text-muted fw-bold text-uppercase small mb-1">Repartidores</p>
                            <h2 class="display-5 fw-bold mb-0 text-info"><?php echo $repartidores_activos; ?></h2>
                        </div>
                        <div class="icon-box bg-info bg-opacity-10 text-info">
                            <i class="bi bi-truck"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-center small">
                        <span class="text-success fw-bold me-1">Activos</span>
                        <span class="text-muted">en ruta ahora</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Map Section -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="card glass-card border-0 shadow-lg" style="min-height: 400px;">
                <div
                    class="card-header border-0 bg-transparent pt-4 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Rastreo en Tiempo Real</h5>
                    <span class="badge bg-danger bg-opacity-10 text-danger animate-pulse">
                        <i class="bi bi-broadcast me-1"></i> EN VIVO
                    </span>
                </div>
                <div class="card-body p-0 position-relative">
                    <div id="liveMap" style="height: 400px; w-100; border-radius: 0 0 20px 20px;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="row g-4 mb-5">
        <div class="col-lg-8">
            <div class="card glass-card border-0 h-100">
                <div class="card-header border-0 bg-transparent pt-4 px-4">
                    <h5 class="fw-bold mb-0">Rendimiento Semanal</h5>
                </div>
                <div class="card-body px-4 pb-4">
                    <canvas id="shipmentsChart" height="120"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card glass-card border-0 h-100">
                <div class="card-header border-0 bg-transparent pt-4 px-4">
                    <h5 class="fw-bold mb-0">Estado de Envíos</h5>
                </div>
                <div class="card-body px-4 pb-4 d-flex align-items-center justify-content-center">
                    <div style="width: 100%; max-width: 300px;">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity Table -->
    <div class="card glass-card border-0 shadow-lg">
        <div class="card-header border-0 bg-transparent pt-4 px-4 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Actividad Reciente en Tiempo Real</h5>
            <a href="paquetes.php" class="btn btn-sm btn-light">Ver Todo</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0"
                    style="border-collapse: separate; border-spacing: 0;">
                    <thead class="bg-light bg-opacity-50">
                        <tr>
                            <th class="ps-4 py-3 border-0">Tracking ID</th>
                            <th class="py-3 border-0">Destinatario</th>
                            <th class="py-3 border-0">Repartidor</th>
                            <th class="py-3 border-0">Estado</th>
                            <th class="py-3 border-0 text-end pe-4">Hora</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($actividad_reciente) > 0): ?>
                            <?php foreach ($actividad_reciente as $activity): ?>
                                <tr>
                                    <td class="ps-4 border-bottom-0">
                                        <div class="d-flex align-items-center">
                                            <div class="icon-box bg-light bg-opacity-50 me-3"
                                                style="width: 35px; height: 35px; font-size: 1rem;">
                                                <i class="bi bi-box"></i>
                                            </div>
                                            <span
                                                class="fw-bold text-primary font-monospace"><?php echo htmlspecialchars($activity['tracking_id']); ?></span>
                                        </div>
                                    </td>
                                    <td class="border-bottom-0 fw-bold text-dark">
                                        <?php echo htmlspecialchars($activity['destinatario_nombre']); ?>
                                    </td>
                                    <td class="border-bottom-0 text-muted">
                                        <?php echo htmlspecialchars($activity['repartidor_nombre'] ?? 'Sin asignar'); ?>
                                    </td>
                                    <td class="border-bottom-0">
                                        <?php
                                        $estado = $activity['estado_nuevo'];
                                        $badge_class = 'bg-secondary';
                                        $icon = 'bi-circle';

                                        if ($estado == 'entregado') {
                                            $badge_class = 'bg-success';
                                            $icon = 'bi-check-circle-fill';
                                        } elseif ($estado == 'en_ruta') {
                                            $badge_class = 'bg-info';
                                            $icon = 'bi-truck';
                                        } elseif ($estado == 'pendiente') {
                                            $badge_class = 'bg-warning';
                                            $icon = 'bi-clock';
                                        } elseif ($estado == 'cancelado') {
                                            $badge_class = 'bg-danger';
                                            $icon = 'bi-x-circle';
                                        }
                                        ?>
                                        <span
                                            class="badge <?php echo $badge_class; ?> bg-opacity-10 text-<?php echo str_replace('bg-', '', $badge_class); ?> px-3 py-2 rounded-pill">
                                            <i class="bi <?php echo $icon; ?> me-1"></i> <?php echo ucfirst($estado); ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-4 border-bottom-0 text-muted fw-bold">
                                        <?php echo date('H:i', strtotime($activity['fecha_actualizacion'])); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">No hay actividad reciente.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- Scripts for Charts -->
<script>
    // Configuración Común
    Chart.defaults.font.family = "'Outfit', sans-serif";
    Chart.defaults.color = '#A3AED0';

    // 1. Gráfico de Envíos (Data from PHP)
    const ctxShipments = document.getElementById('shipmentsChart').getContext('2d');
    const shipmentsData = <?php echo json_encode(array_reverse($chart_data_shipments)); ?>; // Reverse dates logic if needed? SQL ASC is correct
    // Ajuste: SQL order by fecha ASC, so it's correct left-to-right (oldest to newest)

    // Prepare arrays
    const labels = <?php echo json_encode(array_column($chart_data_shipments, 'fecha')); ?>;
    const dataPoints = <?php echo json_encode(array_column($chart_data_shipments, 'total')); ?>;

    new Chart(ctxShipments, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Envíos',
                data: dataPoints,
                backgroundColor: '#4318FF',
                borderRadius: 20,
                barThickness: 20,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { borderDash: [5, 5], drawBorder: false }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });

    // 2. Gráfico de Estado (Dona)
    const ctxStatus = document.getElementById('statusChart').getContext('2d');
    const statusRaw = <?php echo json_encode($chart_data_status); ?>;

    // Map colors
    const stateColors = {
        'pendiente': '#FFB547',
        'en_ruta': '#4318FF',
        'entregado': '#05CD99',
        'cancelado': '#EE5D50'
    };

    const statusLabels = statusRaw.map(item => item.estado.charAt(0).toUpperCase() + item.estado.slice(1));
    const statusData = statusRaw.map(item => item.total);
    const backgroundColors = statusRaw.map(item => stateColors[item.estado] || '#ccc');

    new Chart(ctxStatus, {
        type: 'doughnut',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusData,
                backgroundColor: backgroundColors,
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            cutout: '75%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { usePointStyle: true, padding: 20 }
                }
            }
        }
    });
</script>

<!-- Live Map Script -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Initialize Map (Managua coordinates default)
        const map = L.map('liveMap').setView([12.1328, -86.2508], 12);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);

        // Mock Real-time Drivers (In a real app, fetch from API)
        const drivers = [
            { id: 1, name: 'Juan Repartidor', lat: 12.126, lng: -86.270, status: 'En Ruta' },
            { id: 2, name: 'Repartidor Test', lat: 12.140, lng: -86.240, status: 'En Ruta' }
        ];

        const icon = L.divIcon({
            className: 'custom-div-icon',
            html: "<div style='background-color:#4318FF; width:15px; height:15px; border-radius:50%; border:2px solid white; box-shadow: 0 0 10px #4318FF;'></div>",
            iconSize: [15, 15],
            iconAnchor: [7, 7]
        });

        drivers.forEach(d => {
            L.marker([d.lat, d.lng], { icon: icon })
                .addTo(map)
                .bindPopup(`<b>${d.name}</b><br>${d.status}`);
        });
    });
</script>

</script>

<!-- PDF Export Script -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
    document.getElementById('exportBtn').addEventListener('click', function () {
        const { jsPDF } = window.jspdf;
        const btn = this;
        const originalText = btn.innerHTML;

        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Generando...';
        btn.disabled = true;

        html2canvas(document.body).then(canvas => {
            const imgData = canvas.toDataURL('image/png');
            const pdf = new jsPDF('p', 'mm', 'a4');
            const pdfWidth = pdf.internal.pageSize.getWidth();
            const pdfHeight = (canvas.height * pdfWidth) / canvas.width;

            pdf.addImage(imgData, 'PNG', 0, 0, pdfWidth, pdfHeight);
            pdf.save('reporte_dashboard.pdf');

            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>