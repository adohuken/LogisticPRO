<?php
session_start();
require_once '../db/config.php';
require_once '../admin/includes/functions.php';

// Verify permissions
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['bodega', 'admin'])) {
    header("Location: ../index.php");
    exit;
}

$bodega_id = $_SESSION['user_id'];
$message = '';
$error = '';

// --- BACKEND LOGIC ---

// 1. Handle Create/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_product') {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $codigo = trim($_POST['codigo']);
        $nombre = trim($_POST['nombre']);
        $cantidad = intval($_POST['cantidad']);
        $precio = floatval($_POST['precio']);
        $descripcion = trim($_POST['descripcion']);

        try {
            if ($id > 0) {
                // Update
                $stmt = $pdo->prepare("UPDATE productos SET codigo = ?, nombre = ?, cantidad = ?, precio = ?, descripcion = ? WHERE id = ? AND bodega_id = ?");
                $stmt->execute([$codigo, $nombre, $cantidad, $precio, $descripcion, $id, $bodega_id]);
                $message = "Producto actualizado correctamente.";
            } else {
                // Insert
                $stmt = $pdo->prepare("INSERT INTO productos (codigo, nombre, cantidad, precio, descripcion, bodega_id) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$codigo, $nombre, $cantidad, $precio, $descripcion, $bodega_id]);
                $message = "Producto agregado correctamente.";
            }
        } catch (PDOException $e) {
            $error = "Error al guardar: " . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'delete_product') {
        // Handle Delete
        $id = intval($_POST['id']);
        try {
            $stmt = $pdo->prepare("DELETE FROM productos WHERE id = ? AND bodega_id = ?");
            $stmt->execute([$id, $bodega_id]);
            $message = "Producto eliminado.";
        } catch (PDOException $e) {
            $error = "Error al eliminar: " . $e->getMessage();
        }
    }
}

// 2. Fetch Products
$stmt = $pdo->prepare("SELECT * FROM productos WHERE bodega_id = ? ORDER BY id DESC");
$stmt->execute([$bodega_id]);
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Inventario de Bodega";
?>
<?php require_once 'includes/header.php'; ?>
<?php require_once 'includes/navbar.php'; ?>

<div class="main-content">
    <div class="container-fluid p-4">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark">Inventario</h2>
                <p class="text-secondary mb-0">Gestión de existencias en bodega</p>
            </div>
            <div>
                <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#productModal">
                    <i class="bi bi-plus-lg me-2"></i>Nuevo Producto
                </button>
            </div>
        </div>

        <!-- Alerts -->
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Product Table -->
        <div class="card glass-card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Código (SKU)</th>
                                <th>Producto</th>
                                <th class="text-center">Stock</th>
                                <th class="text-end">Precio</th>
                                <th class="text-end pe-4">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($productos) > 0): ?>
                                <?php foreach ($productos as $prod): ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-muted small">
                                            <?php echo htmlspecialchars($prod['codigo']); ?>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($prod['nombre']); ?>
                                            </div>
                                            <small
                                                class="text-muted"><?php echo htmlspecialchars($prod['descripcion']); ?></small>
                                        </td>
                                        <td class="text-center">
                                            <span
                                                class="badge rounded-pill <?php echo $prod['cantidad'] > 10 ? 'bg-success bg-opacity-10 text-success' : ($prod['cantidad'] > 0 ? 'bg-warning bg-opacity-10 text-warning' : 'bg-danger bg-opacity-10 text-danger'); ?> px-3">
                                                <?php echo $prod['cantidad']; ?>
                                            </span>
                                        </td>
                                        <td class="text-end text-dark fw-bold">
                                            $<?php echo number_format($prod['precio'], 2); ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <button class="btn btn-sm btn-light text-primary me-1"
                                                onclick='editProduct(<?php echo json_encode($prod); ?>)'>
                                                <i class="bi bi-pencil-fill"></i>
                                            </button>
                                            <form method="POST" class="d-inline"
                                                onsubmit="return confirm('¿Eliminar este producto?');">
                                                <input type="hidden" name="action" value="delete_product">
                                                <input type="hidden" name="id" value="<?php echo $prod['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-light text-danger">
                                                    <i class="bi bi-trash-fill"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <i class="bi bi-box-seam display-4 text-muted opacity-25"></i>
                                        <p class="text-muted mt-3">No hay productos registrados aún.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Create/Edit -->
    <div class="modal fade" id="productModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="modalTitle">Nuevo Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="productForm">
                        <input type="hidden" name="action" value="save_product">
                        <input type="hidden" name="id" id="prodId" value="">

                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Código / SKU</label>
                            <input type="text" name="codigo" id="prodCodigo" class="form-control" required
                                placeholder="EJ: PROD-001">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Nombre del Producto</label>
                            <input type="text" name="nombre" id="prodNombre" class="form-control" required
                                placeholder="Ej: Camisa Talla M">
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label small fw-bold text-muted">Stock Inicial</label>
                                <input type="number" name="cantidad" id="prodCantidad" class="form-control" required
                                    min="0" value="0">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label small fw-bold text-muted">Precio Unitario</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" name="precio" id="prodPrecio" class="form-control" required
                                        min="0" step="0.01" value="0.00">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Descripción (Opcional)</label>
                            <textarea name="descripcion" id="prodDescripcion" class="form-control" rows="2"></textarea>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary py-2 fw-bold">Guardar Producto</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize Modal
        const productModal = document.getElementById('productModal');
        const modalInstance = new bootstrap.Modal(productModal);

        // Reset Form when Modal is Closed (Clean Slate)
        productModal.addEventListener('hidden.bs.modal', function () {
            document.getElementById('productForm').reset();
            document.getElementById('prodId').value = '';
            document.getElementById('modalTitle').textContent = 'Nuevo Producto';
        });

        // Populate and Open Modal for Edit
        function editProduct(prod) {
            document.getElementById('prodId').value = prod.id;
            document.getElementById('prodCodigo').value = prod.codigo;
            document.getElementById('prodNombre').value = prod.nombre;
            document.getElementById('prodCantidad').value = prod.cantidad;
            document.getElementById('prodPrecio').value = prod.precio;
            document.getElementById('prodDescripcion').value = prod.descripcion || '';

            document.getElementById('modalTitle').textContent = 'Editar Producto';

            modalInstance.show();
        }
    </script>
</div>
</body>