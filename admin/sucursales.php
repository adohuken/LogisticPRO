<?php
session_start();
require_once '../db/config.php';
require_once 'includes/functions.php';

// Check permissions
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$message = '';
$error = '';

// Handle Create/Update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $id = $_POST['id'] ?? '';
    $nombre = $_POST['nombre'] ?? '';
    $direccion = $_POST['direccion'] ?? '';
    $lat = $_POST['lat'] ?? '';
    $lon = $_POST['lon'] ?? '';
    $telefono = $_POST['telefono'] ?? '';

    if ($action == 'save') {
        if ($id) {
            // Update
            $stmt = $pdo->prepare("UPDATE sucursales SET nombre = ?, direccion = ?, lat = ?, lon = ?, telefono = ? WHERE id = ?");
            if ($stmt->execute([$nombre, $direccion, $lat, $lon, $telefono, $id])) {
                $message = "Sucursal actualizada correctamente.";
            } else {
                $error = "Error al actualizar sucursal.";
            }
        } else {
            // Create
            $stmt = $pdo->prepare("INSERT INTO sucursales (nombre, direccion, lat, lon, telefono) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$nombre, $direccion, $lat, $lon, $telefono])) {
                $message = "Sucursal creada correctamente.";
            } else {
                $error = "Error al crear sucursal.";
            }
        }
    } elseif ($action == 'delete' && $id) {
        $stmt = $pdo->prepare("UPDATE sucursales SET activo = 0 WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Sucursal desactivada.";
    }
}

// Fetch Branches
$stmt = $pdo->query("SELECT * FROM sucursales WHERE activo = 1 ORDER BY id ASC");
$sucursales = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-shop me-2"></i>Gestión de Sucursales / Bodegas</h2>
        <button class="btn btn-primary" onclick="openModal()">
            <i class="bi bi-plus-lg me-1"></i> Nueva Sucursal
        </button>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <?php foreach ($sucursales as $sucursal): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <h5 class="card-title fw-bold text-primary">
                                <?php echo htmlspecialchars($sucursal['nombre']); ?>
                            </h5>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light" type="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="#"
                                            onclick='editBranch(<?php echo json_encode($sucursal); ?>)'>Editar</a></li>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                    <li><a class="dropdown-item text-danger" href="#"
                                            onclick="deleteBranch(<?php echo $sucursal['id']; ?>)">Eliminar</a></li>
                                </ul>
                            </div>
                        </div>

                        <p class="card-text text-muted small mb-2">
                            <i class="bi bi-geo-alt me-1"></i>
                            <?php echo htmlspecialchars($sucursal['direccion'] ?: 'Sin dirección'); ?>
                        </p>

                        <?php if ($sucursal['telefono']): ?>
                            <p class="card-text text-muted small mb-2">
                                <i class="bi bi-telephone me-1"></i>
                                <?php echo htmlspecialchars($sucursal['telefono']); ?>
                            </p>
                        <?php endif; ?>

                        <div class="mt-3 bg-light p-2 rounded small">
                            <strong>Coords:</strong>
                            <?php echo $sucursal['lat'] ? ($sucursal['lat'] . ', ' . $sucursal['lon']) : 'No definidas'; ?>
                            <?php if ($sucursal['lat']): ?>
                                <a href="https://www.google.com/maps/search/?api=1&query=<?php echo $sucursal['lat']; ?>,<?php echo $sucursal['lon']; ?>"
                                    target="_blank" class="text-decoration-none ms-2">
                                    <i class="bi bi-map"></i> Ver
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Modal Form -->
<div class="modal fade" id="branchModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Nueva Sucursal</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" id="branchId">

                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" name="nombre" id="branchName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Dirección</label>
                        <textarea name="direccion" id="branchAddress" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Teléfono</label>
                        <input type="text" name="telefono" id="branchPhone" class="form-control">
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <label class="form-label">Latitud</label>
                            <input type="text" name="lat" id="branchLat" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Longitud</label>
                            <input type="text" name="lon" id="branchLon" class="form-control">
                        </div>
                    </div>
                    <small class="text-muted d-block mt-2">Puedes obtener las coordenadas desde Google Maps (clic
                        derecho -> ¿Qué hay aquí?).</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Form -->
<form id="deleteForm" method="POST" style="display:none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId">
</form>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const modal = new bootstrap.Modal(document.getElementById('branchModal'));

    function openModal() {
        document.getElementById('modalTitle').textContent = 'Nueva Sucursal';
        document.getElementById('branchId').value = '';
        document.getElementById('branchName').value = '';
        document.getElementById('branchAddress').value = '';
        document.getElementById('branchPhone').value = '';
        document.getElementById('branchLat').value = '';
        document.getElementById('branchLon').value = '';
        modal.show();
    }

    function editBranch(data) {
        document.getElementById('modalTitle').textContent = 'Editar Sucursal';
        document.getElementById('branchId').value = data.id;
        document.getElementById('branchName').value = data.nombre;
        document.getElementById('branchAddress').value = data.direccion;
        document.getElementById('branchPhone').value = data.telefono;
        document.getElementById('branchLat').value = data.lat;
        document.getElementById('branchLon').value = data.lon;
        modal.show();
    }

    function deleteBranch(id) {
        if (confirm('¿Estás seguro de desactivar esta sucursal?')) {
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteForm').submit();
        }
    }
</script>
</body>

</html>