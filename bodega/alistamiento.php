<?php
session_start();
require_once '../db/config.php';
require_once '../admin/includes/functions.php';

// Secure Access
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
require_permission('alistamiento');

// -- AJAX: Confirmar Alistamiento de RECETA --
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (isset($input['action']) && $input['action'] === 'confirm_picking') {
        header('Content-Type: application/json');
        try {
            $recetaId = $input['id'] ?? 0;

            if (!$recetaId)
                throw new Exception('ID inválido');

            // Update state to 'alistado'
            $stmt = $pdo->prepare("
                UPDATE recetas 
                SET estado = 'alistado',
                    fecha_alistamiento = NOW(),
                    usuario_alistamiento = ?
                WHERE id = ? AND estado = 'pendiente'
            ");
            $stmt->execute([$_SESSION['user_id'], $recetaId]);

            // Optional: If you want to save observations, updates 'observaciones'
            $observaciones = $input['observaciones'] ?? '';
            if (!empty($observaciones)) {
                $stmtObs = $pdo->prepare("UPDATE recetas SET observaciones = CONCAT(COALESCE(observaciones, ''), '\n[ALISTAMIENTO]: ', ?) WHERE id = ?");
                $stmtObs->execute([$observaciones, $recetaId]);
            }

            echo json_encode(['success' => true]);
            exit;
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }
}

// -- AJAX: Get Recipe Items --
if (isset($_GET['action']) && $_GET['action'] === 'get_items' && isset($_GET['id'])) {
    header('Content-Type: application/json');
    try {
        $stmt = $pdo->prepare("
            SELECT ri.cantidad, p.nombre, p.codigo 
            FROM receta_items ri
            JOIN productos p ON ri.producto_id = p.id
            WHERE ri.receta_id = ?
        ");
        $stmt->execute([$_GET['id']]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'items' => $items]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Filtros y ordenamiento
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'fecha_desc';

// Get Recipes Pending Picking
$sql = "
    SELECT r.*, 
    (SELECT COUNT(*) FROM receta_items ri WHERE ri.receta_id = r.id) as total_items,
    u.nombre as creado_por
    FROM recetas r 
    LEFT JOIN usuarios u ON r.usuario_creacion = u.id
    WHERE r.estado = 'pendiente'
";

// Aplicar filtro de búsqueda
if (!empty($search)) {
    $sql .= " AND (r.codigo_factura LIKE :search OR r.cliente LIKE :search)";
}

// Aplicar ordenamiento
switch ($sort) {
    case 'fecha_asc':
        $sql .= " ORDER BY r.fecha_creacion ASC";
        break;
    case 'fecha_desc':
        $sql .= " ORDER BY r.fecha_creacion DESC";
        break;
    case 'cliente_asc':
        $sql .= " ORDER BY r.cliente ASC";
        break;
    case 'cliente_desc':
        $sql .= " ORDER BY r.cliente DESC";
        break;
    default:
        $sql .= " ORDER BY r.fecha_creacion ASC";
}

$stmt = $pdo->prepare($sql);

if (!empty($search)) {
    $searchParam = "%$search%";
    $stmt->bindParam(':search', $searchParam);
}

$stmt->execute();
$recetas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alistamiento | Bodega</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/modern.css">
</head>

<body class="bg-light">

    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">

            <header class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h2 class="fw-bold text-primary mb-1"><i class="bi bi-clipboard-check me-2"></i>Alistamiento de
                            Recetas</h2>
                        <p class="text-muted mb-0">Prepare los productos indicados en la receta. Confirme para notificar
                            a Administración.</p>
                    </div>
                    <div class="badge bg-primary bg-opacity-10 text-primary fs-5 px-3 py-2">
                        <?php echo count($recetas); ?> Pendientes
                    </div>
                </div>

                <!-- Filtros y Ordenamiento -->
                <div class="card glass-card border-0 shadow-sm mb-4">
                    <div class="card-body p-3">
                        <form method="GET" class="row g-3 align-items-center">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0">
                                        <i class="bi bi-search text-muted"></i>
                                    </span>
                                    <input type="text" name="search" class="form-control border-start-0 ps-0"
                                        placeholder="Buscar por factura o cliente..."
                                        value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <select name="sort" class="form-select" onchange="this.form.submit()">
                                    <option value="fecha_desc" <?php echo $sort === 'fecha_desc' ? 'selected' : ''; ?>>Más
                                        recientes primero</option>
                                    <option value="fecha_asc" <?php echo $sort === 'fecha_asc' ? 'selected' : ''; ?>>Más
                                        antiguas primero</option>
                                    <option value="cliente_asc" <?php echo $sort === 'cliente_asc' ? 'selected' : ''; ?>>
                                        Cliente (A-Z)</option>
                                    <option value="cliente_desc" <?php echo $sort === 'cliente_desc' ? 'selected' : ''; ?>>Cliente (Z-A)</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-funnel me-1"></i>Filtrar
                                </button>
                            </div>
                            <?php if (!empty($search)): ?>
                                <div class="col-12">
                                    <a href="alistamiento.php" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-x-circle me-1"></i>Limpiar filtros
                                    </a>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </header>

            <?php if (empty($recetas)): ?>
                <div class="text-center py-5">
                    <div class="mb-3">
                        <i class="display-1 bi bi-receipt text-secondary opacity-25"></i>
                    </div>
                    <h4 class="text-muted">No hay recetas pendientes.</h4>
                    <p class="text-muted small">Las nuevas recetas creadas aparecerán aquí.</p>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($recetas as $receta): ?>
                        <div class="col-md-6 col-xl-4" id="card-<?php echo $receta['id']; ?>">
                            <div class="card h-100 border-0 shadow-sm hover-shadow transition-all">
                                <div
                                    class="card-header bg-white border-bottom-0 pt-4 pb-0 d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="badge bg-primary bg-opacity-10 text-primary mb-2">
                                            <?php echo htmlspecialchars($receta['codigo_factura']); ?>
                                        </span>
                                        <h5 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($receta['cliente']); ?>
                                        </h5>
                                        <div class="text-muted small">
                                            <?php if ($receta['creado_por']): ?>
                                                <div class="mb-1">
                                                    <i class="bi bi-person-fill me-1"></i>
                                                    <strong><?php echo htmlspecialchars($receta['creado_por']); ?></strong>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <i class="bi bi-calendar-event me-1"></i>
                                                <?php echo date('d/m/Y H:i', strtotime($receta['fecha_creacion'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="dropdown">
                                        <button class="btn btn-link text-muted p-0" data-bs-toggle="dropdown">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body">
                                    </p>
                                    <!-- Botón Único: Verificar Lista -->
                                    <button class="btn btn-primary w-100 py-2 fw-bold"
                                        onclick="viewItems(<?php echo $receta['id']; ?>, '<?php echo $receta['codigo_factura']; ?>')">
                                        <i class="bi bi-clipboard-check me-2"></i>Verificar Lista y Confirmar
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- Premium Picking Modal -->
    <div class="modal fade" id="itemsModal" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                <!-- Gradient Header -->
                <div class="modal-header border-0 text-white"
                    style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); padding: 1.5rem 2rem;">
                    <div>
                        <h5 class="modal-title fw-bold" id="itemsModalLabel" style="font-family: 'Outfit', sans-serif;">
                            <i class="bi bi-box-seam me-2"></i>Alistamiento
                        </h5>
                        <p class="mb-0 small opacity-75">Confirme los productos físicos antes de empacar.</p>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>

                <!-- Progress Banner -->
                <div class="bg-light px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                    <span class="text-muted small fw-bold text-uppercase">Progreso</span>
                    <div class="d-flex align-items-center">
                        <span class="fw-bold text-primary fs-5 me-1" id="checkedCount">0</span>
                        <span class="text-muted small me-2">de</span>
                        <span class="fw-bold text-dark fs-5" id="totalCount">0</span>
                        <span class="text-muted small ms-1">items verificados</span>
                    </div>
                </div>

                <div class="modal-body p-0 bg-white" style="max-height: 50vh; overflow-y: auto;">
                    <div class="list-group list-group-flush" id="itemsList">
                        <!-- Items Loaded via JS -->
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="modal-footer border-0 bg-light p-4">
                    <button type="button" class="btn btn-light border rounded-pill px-4"
                        data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm"
                        id="btnConfirmarAlistamiento" disabled onclick="confirmPickingFromModal()">
                        <i class="bi bi-check-lg me-2"></i> Confirmar Alistamiento
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let currentRecetaId = 0;
        let totalItems = 0;

        async function viewItems(id, code) {
            currentRecetaId = id;
            document.getElementById('itemsModalLabel').innerHTML = '<i class="bi bi-box-seam me-2"></i>Alistamiento: ' + code;

            // Reset UI
            const list = document.getElementById('itemsList');
            const btnConfirm = document.getElementById('btnConfirmarAlistamiento');
            const checkedCount = document.getElementById('checkedCount');
            const totalCount = document.getElementById('totalCount');

            list.innerHTML = '<div class="text-center p-5"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 text-muted small">Cargando inventario...</p></div>';
            btnConfirm.disabled = true;
            checkedCount.textContent = '0';
            totalCount.textContent = '0';

            const modal = new bootstrap.Modal(document.getElementById('itemsModal'));
            modal.show();

            try {
                const res = await fetch('?action=get_items&id=' + id);
                const data = await res.json();

                if (data.success) {
                    let html = '';
                    totalItems = data.items.length;
                    totalCount.textContent = totalItems;

                    data.items.forEach((item, index) => {
                        html += `
                        <label class="list-group-item border-0 border-bottom py-3 px-4 d-flex align-items-center justify-content-between cursor-pointer hover-bg-light transition-all">
                            <div class="d-flex align-items-center gap-3">
                                <div class="form-check">
                                    <input class="form-check-input shadow-sm" type="checkbox" 
                                        style="width: 1.4em; height: 1.4em; border: 2px solid #cbd5e1; cursor: pointer;" 
                                        onchange="checkProgress()">
                                </div>
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark">${item.nombre}</h6>
                                    <div class="d-flex align-items-center mt-1">
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border rounded-pill me-2" style="font-weight: 500;">SKU: ${item.codigo}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-primary bg-opacity-10 text-primary fs-6 px-3 py-2 rounded-pill fw-bold">
                                    ${item.cantidad} uds
                                </span>
                            </div>
                        </label>
                    `;
                    });
                    list.innerHTML = html;
                } else {
                    list.innerHTML = '<div class="p-4 text-center text-danger"><i class="bi bi-exclamation-circle fs-1"></i><p>Error al cargar items.</p></div>';
                }
            } catch (e) {
                list.innerHTML = '<div class="p-4 text-center text-danger"><i class="bi bi-wifi-off fs-1"></i><p>Error de conexión.</p></div>';
            }
        }

        function checkProgress() {
            const checkboxes = document.querySelectorAll('#itemsList input[type="checkbox"]');
            const checked = document.querySelectorAll('#itemsList input[type="checkbox"]:checked');

            document.getElementById('checkedCount').textContent = checked.length;

            const btnConfirm = document.getElementById('btnConfirmarAlistamiento');
            if (checkboxes.length > 0 && checked.length === checkboxes.length) {
                btnConfirm.disabled = false;
                btnConfirm.classList.remove('btn-secondary');
                btnConfirm.classList.add('btn-success');
            } else {
                btnConfirm.disabled = true;
            }
        }

        function confirmPickingFromModal() {
            if (!currentRecetaId) return;

            // Hide modal first
            const modalEl = document.getElementById('itemsModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            modal.hide();

            Swal.fire({
                title: '¿Confirmar Alistamiento?',
                text: "La receta pasará a estado 'Alistada' y estará lista para empacar.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                confirmButtonText: 'Sí, confirmar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'confirm_picking', id: currentRecetaId })
                    })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire({
                                    title: '¡Alistamiento Completado!',
                                    text: 'La receta ha sido confirmada. Redirigiendo a Asignación de Paquetes...',
                                    icon: 'success',
                                    timer: 2000,
                                    showConfirmButton: false
                                }).then(() => {
                                    window.location.href = '../admin/asignacion_paquetes.php';
                                });
                            } else {
                                Swal.fire('Error', data.message, 'error');
                                modal.show(); // Re-open if failed
                            }
                        });
                } else {
                    modal.show(); // Re-open if cancelled
                }
            });
        }
    </script>

</body>

</html>