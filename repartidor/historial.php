<?php
/**
 * Historial de Entregas
 * 
 * Este archivo muestra el registro histórico de las entregas realizadas por el repartidor.
 * Permite consultar detalles pasados y evidencias de entrega.
 * 
 * Funcionalidades principales:
 * - Listado cronológico de paquetes entregados.
 * - Filtros de búsqueda por texto, fecha y tipo de evidencia (foto/firma).
 * - Visualización de detalles de entrega y evidencias en ventanas modales.
 * - Estadísticas de entregas (total, hoy, semana).
 */
session_start();
require_once '../db/config.php';
require_once '../admin/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

require_permission('historial');

$repartidor_id = $_SESSION['user_id'];

// Obtener historial de entregas completadas
$sql = "SELECT 
            p.id,
            p.tracking_id,
            p.destinatario_nombre,
            p.direccion_destino,
            p.lat_destino,
            p.lon_destino,
            h.estado_nuevo,
            h.latitud,
            h.longitud,
            h.foto_entrega,
            h.firma_entrega,
            h.notas_entrega,
            h.comentario,
            h.fecha_actualizacion
        FROM paquetes p
        INNER JOIN historial_seguimiento h ON p.id = h.paquete_id
        WHERE p.repartidor_id = ? AND h.estado_nuevo = 'entregado'
        ORDER BY h.fecha_actualizacion DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$repartidor_id]);
$entregas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas
$total_entregas = count($entregas);
$entregas_hoy = 0;
$entregas_semana = 0;
$today = date('Y-m-d');
$week_start = date('Y-m-d', strtotime('-7 days'));

foreach ($entregas as $entrega) {
    $fecha = date('Y-m-d', strtotime($entrega['fecha_actualizacion']));
    if ($fecha == $today) {
        $entregas_hoy++;
    }
    if ($fecha >= $week_start) {
        $entregas_semana++;
    }
    // Closing PHP tag correctly
}
?>
<?php require_once 'includes/header.php'; ?>

<style>
    /* Historial Specific Styles */
    .bg-soft-primary {
        background-color: #f4f7fe;
    }

    .evidence-thumb {
        width: 40px;
        height: 40px;
        object-fit: cover;
        border-radius: 4px;
        cursor: pointer;
        transition: transform 0.2s;
    }

    .evidence-thumb:hover {
        transform: scale(1.1);
    }

    .glass-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.02);
    }
</style>

<?php require_once 'includes/navbar.php'; ?>

<!-- Main Content Wrapper to align with Sidebar -->
<div class="main-content" style="margin-left: 260px; padding: 20px;">
    <div class="container-fluid">

        <div class="row mb-4">
            <div class="col-md-12">
                <h2 class="fw-bold text-dark mb-3">
                    <i class="bi bi-clock-history text-primary"></i> Historial de Entregas
                </h2>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card glass-card border-0">
                    <div class="card-body text-center p-3">
                        <h4 class="fw-bold text-dark mb-0"><?php echo $total_entregas; ?></h4>
                        <small class="text-secondary">Total</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card glass-card border-0">
                    <div class="card-body text-center p-3">
                        <h4 class="fw-bold text-dark mb-0"><?php echo $entregas_hoy; ?></h4>
                        <small class="text-secondary">Hoy</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card glass-card border-0">
                    <div class="card-body text-center p-3">
                        <h4 class="fw-bold text-dark mb-0"><?php echo $entregas_semana; ?></h4>
                        <small class="text-secondary">Esta Semana</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card glass-card border-0 shadow-sm mb-3">
            <div class="card-body p-3">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-end-0">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" id="searchInput" class="form-control border-start-0"
                                placeholder="Buscar por tracking, destinatario o dirección...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <input type="date" id="dateFilter" class="form-control" placeholder="Filtrar por fecha">
                    </div>
                    <div class="col-md-3">
                        <select id="evidenceFilter" class="form-select">
                            <option value="">Todas las entregas</option>
                            <option value="with-evidence">Con evidencia</option>
                            <option value="without-evidence">Sin evidencia</option>
                            <option value="with-photo">Con foto</option>
                            <option value="with-signature">Con firma</option>
                        </select>
                    </div>
                </div>
                <div class="mt-2">
                    <button class="btn btn-sm btn-outline-secondary" onclick="clearFilters()">
                        <i class="bi bi-x-circle me-1"></i>Limpiar filtros
                    </button>
                </div>
            </div>
        </div>

        <!-- Tabla de Entregas -->
        <?php if (count($entregas) > 0): ?>
            <div class="card glass-card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th>Tracking</th>
                                    <th>Destinatario</th>
                                    <th>Dirección</th>
                                    <th>Fecha</th>
                                    <th class="text-center">Evidencia</th>
                                    <th class="text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="deliveryTable">
                                <?php foreach ($entregas as $entrega): ?>
                                    <tr class="delivery-row"
                                        data-date="<?php echo date('Y-m-d', strtotime($entrega['fecha_actualizacion'])); ?>"
                                        data-has-photo="<?php echo $entrega['foto_entrega'] ? 'true' : 'false'; ?>"
                                        data-has-signature="<?php echo $entrega['firma_entrega'] ? 'true' : 'false'; ?>">
                                        <td>
                                            <span class="badge bg-primary tracking-id">
                                                <?php echo htmlspecialchars($entrega['tracking_id']); ?>
                                            </span>
                                        </td>
                                        <td class="destinatario">
                                            <strong><?php echo htmlspecialchars($entrega['destinatario_nombre']); ?></strong>
                                        </td>
                                        <td class="direccion">
                                            <small class="text-secondary">
                                                <?php echo htmlspecialchars($entrega['direccion_destino']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <small>
                                                <?php echo date('d/m/Y', strtotime($entrega['fecha_actualizacion'])); ?>
                                                <br>
                                                <span class="text-secondary">
                                                    <?php echo date('H:i', strtotime($entrega['fecha_actualizacion'])); ?>
                                                </span>
                                            </small>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex gap-1 justify-content-center">
                                                <?php if ($entrega['foto_entrega']): ?>
                                                    <img src="../<?php echo htmlspecialchars($entrega['foto_entrega']); ?>"
                                                        class="evidence-thumb"
                                                        onclick="showModal('<?php echo htmlspecialchars($entrega['foto_entrega']); ?>', 'Fotografía')"
                                                        title="Ver foto">
                                                <?php endif; ?>
                                                <?php if ($entrega['firma_entrega']): ?>
                                                    <img src="../<?php echo htmlspecialchars($entrega['firma_entrega']); ?>"
                                                        class="evidence-thumb"
                                                        onclick="showModal('<?php echo htmlspecialchars($entrega['firma_entrega']); ?>', 'Firma')"
                                                        title="Ver firma">
                                                <?php endif; ?>
                                                <?php if (!$entrega['foto_entrega'] && !$entrega['firma_entrega']): ?>
                                                    <small class="text-muted">-</small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <button class="btn btn-sm btn-outline-primary"
                                                onclick="showDetails(<?php echo htmlspecialchars(json_encode($entrega)); ?>)">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="text-center mt-3">
                <small class="text-secondary">
                    Mostrando <span id="visibleCount"><?php echo count($entregas); ?></span> de
                    <?php echo count($entregas); ?> entregas
                </small>
            </div>
        <?php else: ?>
            <div class="card glass-card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="bi bi-inbox text-secondary" style="font-size: 5rem;"></i>
                    <h5 class="text-dark mt-3">No hay entregas registradas</h5>
                    <p class="text-secondary">Tus entregas completadas aparecerán aquí.</p>
                    <a href="ruta.php" class="btn btn-primary mt-3">
                        <i class="bi bi-map me-2"></i>Ir a Mi Ruta
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>
</div>

<!-- Modal para ver imágenes -->
<div class="modal fade" id="imageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="imageModalLabel">Evidencia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img id="modalImage" src="" class="modal-img" alt="Evidencia">
            </div>
        </div>
    </div>
</div>

<!-- Modal de detalles -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalles de Entrega</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailsContent">
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function showModal(imagePath, title) {
        document.getElementById('modalImage').src = '../' + imagePath;
        document.getElementById('imageModalLabel').textContent = title;
        new bootstrap.Modal(document.getElementById('imageModal')).show();
    }

    function showDetails(entrega) {
        let html = `
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <strong>Tracking ID:</strong><br>
                            <span class="badge bg-primary">${entrega.tracking_id}</span>
                        </div>
                        <div class="mb-3">
                            <strong>Destinatario:</strong><br>
                            ${entrega.destinatario_nombre}
                        </div>
                        <div class="mb-3">
                            <strong>Dirección:</strong><br>
                            <small class="text-secondary">${entrega.direccion_destino}</small>
                        </div>
                        <div class="mb-3">
                            <strong>Fecha de Entrega:</strong><br>
                            ${new Date(entrega.fecha_actualizacion).toLocaleString('es-ES')}
                        </div>
                    </div>
                    <div class="col-md-6">
            `;

        // Ubicación
        if (entrega.lat_destino && entrega.lon_destino) {
            html += `
                    <div class="mb-3">
                        <strong>Ubicación:</strong><br>
                        <a href="https://www.google.com/maps?q=${entrega.lat_destino},${entrega.lon_destino}" target="_blank" class="btn btn-sm btn-primary mt-2 w-100">
                            <i class="bi bi-map"></i> Ver en Google Maps
                        </a>
                    </div>
                `;
        }

        html += `</div></div>`;

        // Notas
        if (entrega.notas_entrega || entrega.comentario) {
            html += `
                    <div class="mb-3">
                        <strong>Notas de Entrega:</strong><br>
                        <div class="alert alert-info mb-0 mt-2">
                            <i class="bi bi-sticky"></i> ${entrega.notas_entrega || entrega.comentario}
                        </div>
                    </div>
                `;
        }

        // Evidencia
        html += `<div class="mb-0"><strong>Evidencia:</strong></div>`;
        html += `<div class="row mt-2">`;

        if (entrega.foto_entrega) {
            html += `
                    <div class="col-md-6 mb-3">
                        <small class="text-secondary d-block mb-1"><i class="bi bi-camera-fill"></i> Fotografía:</small>
                        <img src="../${entrega.foto_entrega}" class="img-fluid rounded" style="max-height: 200px; cursor: pointer; width: 100%; object-fit: cover;" onclick="showModal('${entrega.foto_entrega}', 'Fotografía de Entrega')">
                    </div>
                `;
        }

        if (entrega.firma_entrega) {
            html += `
                    <div class="col-md-6 mb-3">
                        <small class="text-secondary d-block mb-1"><i class="bi bi-pen-fill"></i> Firma del Destinatario:</small>
                        <img src="../${entrega.firma_entrega}" class="img-fluid rounded" style="max-height: 200px; cursor: pointer; width: 100%; object-fit: contain; background: #f8f9fa;" onclick="showModal('${entrega.firma_entrega}', 'Firma del Destinatario')">
                    </div>
                `;
        }

        if (!entrega.foto_entrega && !entrega.firma_entrega) {
            html += `<div class="col-12"><small class="text-muted">Sin evidencia capturada</small></div>`;
        }

        html += `</div>`;

        document.getElementById('detailsContent').innerHTML = html;
        new bootstrap.Modal(document.getElementById('detailsModal')).show();
    }

    function applyFilters() {
        const searchTerm = document.getElementById('searchInput').value.toLowerCase();
        const dateFilter = document.getElementById('dateFilter').value;
        const evidenceFilter = document.getElementById('evidenceFilter').value;
        const rows = document.querySelectorAll('.delivery-row');
        let visibleCount = 0;

        rows.forEach(row => {
            let show = true;

            // Filtro de búsqueda
            if (searchTerm) {
                const tracking = row.querySelector('.tracking-id').textContent.toLowerCase();
                const destinatario = row.querySelector('.destinatario').textContent.toLowerCase();
                const direccion = row.querySelector('.direccion').textContent.toLowerCase();

                if (!tracking.includes(searchTerm) && !destinatario.includes(searchTerm) && !direccion.includes(searchTerm)) {
                    show = false;
                }
            }

            // Filtro de fecha
            if (dateFilter && show) {
                const rowDate = row.getAttribute('data-date');
                if (rowDate !== dateFilter) {
                    show = false;
                }
            }

            // Filtro de evidencia
            if (evidenceFilter && show) {
                const hasPhoto = row.getAttribute('data-has-photo') === 'true';
                const hasSignature = row.getAttribute('data-has-signature') === 'true';

                switch (evidenceFilter) {
                    case 'with-evidence':
                        if (!hasPhoto && !hasSignature) show = false;
                        break;
                    case 'without-evidence':
                        if (hasPhoto || hasSignature) show = false;
                        break;
                    case 'with-photo':
                        if (!hasPhoto) show = false;
                        break;
                    case 'with-signature':
                        if (!hasSignature) show = false;
                        break;
                }
            }

            row.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });

        document.getElementById('visibleCount').textContent = visibleCount;
    }

    function clearFilters() {
        document.getElementById('searchInput').value = '';
        document.getElementById('dateFilter').value = '';
        document.getElementById('evidenceFilter').value = '';
        applyFilters();
    }

    // Event listeners
    document.getElementById('searchInput').addEventListener('input', applyFilters);
    document.getElementById('dateFilter').addEventListener('change', applyFilters);
    document.getElementById('evidenceFilter').addEventListener('change', applyFilters);
</script>
</body>

</html>