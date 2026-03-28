<?php
session_start();
require_once '../db/config.php';
require_once 'includes/functions.php';

// Check permissions
// Verificar sesión
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

// Permission Check
require_permission('recetas', 'editar');

$message = '';
$receta_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$receta = null;
$items_receta = [];

if ($receta_id > 0) {
    // Fetch Recipe
    $stmt = $pdo->prepare("SELECT * FROM recetas WHERE id = ?");
    $stmt->execute([$receta_id]);
    $receta = $stmt->fetch(PDO::FETCH_ASSOC);

    // Fetch Items with Product Code/Name
    $stmt_items = $pdo->prepare("
        SELECT ri.*, p.codigo, p.nombre 
        FROM receta_items ri 
        JOIN productos p ON ri.producto_id = p.id 
        WHERE ri.receta_id = ?
    ");
    $stmt_items->execute([$receta_id]);
    $items_receta = $stmt_items->fetchAll(PDO::FETCH_ASSOC);
}

if (!$receta) {
    header("Location: recetas.php");
    exit;
}

// Verificar permisos de edición según estado
$estados_bloqueados = ['alistado', 'asignado', 'retirado', 'entregado'];
$es_admin = $_SESSION['user_role'] === 'admin'; // Admin keeps full privilege functionality
$puede_editar = check_permission('recetas', 'editar');

if (in_array($receta['estado'], $estados_bloqueados) && !$es_admin) {
    // Usuario no-admin intentando editar receta bloqueada
    $_SESSION['error_message'] = "⚠️ Esta receta ya está en proceso y solo puede ser editada por un administrador.";
    header("Location: recetas.php");
    exit;
}

$receta_bloqueada = in_array($receta['estado'], $estados_bloqueados);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $codigo_factura = trim($_POST['codigo_factura']);
    $cliente = trim($_POST['cliente']);
    $items = isset($_POST['items']) ? $_POST['items'] : [];

    if (!empty($codigo_factura) && !empty($cliente) && !empty($items)) {
        try {
            $pdo->beginTransaction();

            // 1. Actualizar Receta
            $stmt = $pdo->prepare("UPDATE recetas SET codigo_factura = ?, cliente = ? WHERE id = ?");
            $stmt->execute([$codigo_factura, $cliente, $receta_id]);

            // 2. Actualizar Items (Borrar y Recrear)
            $pdo->prepare("DELETE FROM receta_items WHERE receta_id = ?")->execute([$receta_id]);

            // 3. Re-insertar items
            $stmt_check_prod = $pdo->prepare("SELECT id FROM productos WHERE codigo = ? LIMIT 1");
            $stmt_create_prod = $pdo->prepare("INSERT INTO productos (codigo, nombre, cantidad, bodega_id) VALUES (?, ?, 0, 0)");
            $stmt_item = $pdo->prepare("INSERT INTO receta_items (receta_id, producto_id, cantidad) VALUES (?, ?, ?)");

            foreach ($items['codigo'] as $index => $prod_code) {
                $prod_name = trim($items['nombre'][$index]);
                $prod_code = trim($prod_code);
                $cant = intval($items['cantidad'][$index]);

                if (empty($prod_name) || empty($prod_code))
                    continue;

                // A. Buscar o Crear Producto
                $stmt_check_prod->execute([$prod_code]);
                $producto_db = $stmt_check_prod->fetch(PDO::FETCH_ASSOC);

                $producto_id = 0;

                if ($producto_db) {
                    $producto_id = $producto_db['id'];
                } else {
                    $stmt_create_prod->execute([$prod_code, $prod_name]);
                    $producto_id = $pdo->lastInsertId();
                }

                if ($cant > 0 && $producto_id > 0) {
                    $stmt_item->execute([$receta_id, $producto_id, $cant]);
                }
            }

            $pdo->commit();
            $message = "<div class='alert alert-success'>Receta actualizada correctamente.</div>";

            // Actualizar datos en memoria manualmente para evitar errores de fetch post-commit
            $receta['codigo_factura'] = $codigo_factura;
            $receta['cliente'] = $cliente;

            // Recargar items
            $stmt_items->execute([$receta_id]);
            $items_receta = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
        }
    } else {
        $message = "<div class='alert alert-warning'>Error: Campos incompletos.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Receta | LogisticPRO</title>
    <!-- Dependencies -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

    <!-- Modern UI -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/modern.css">

    <style>
        .repuesto-row {
            background: var(--bg-main);
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 12px;
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        [data-theme="dark"] .repuesto-row {
            background: rgba(255, 255, 255, 0.03);
            border-color: rgba(255, 255, 255, 0.05);
        }

        .repuesto-row:hover {
            transform: translateX(2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .form-floating>.form-control {
            border-radius: 12px;
        }

        .dashed-border {
            border-style: dashed !important;
            border-width: 2px !important;
        }

        .section-header {
            position: relative;
            padding-left: 15px;
            margin-bottom: 20px;
        }

        .section-header::before {
            content: '';
            position: absolute;
            left: 0;
            top: 5px;
            bottom: 5px;
            width: 4px;
            background: var(--brand-primary);
            border-radius: 2px;
        }
    </style>
</head>

<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="main-content">
        <div class="container-fluid p-4">

            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold mb-1">Editar Receta</h2>
                    <p class="text-muted mb-0">Modifique la información y repuestos.</p>
                </div>
                <a href="recetas.php" class="btn btn-light border shadow-sm rounded-pill px-4">
                    <i class="bi bi-arrow-left me-2"></i>Volver
                </a>
            </div>

            <?php echo $message; ?>

            <?php if ($receta_bloqueada && $es_admin): ?>
                <div class="alert alert-warning border-warning d-flex align-items-center" role="alert">
                    <i class="bi bi-shield-lock-fill fs-4 me-3"></i>
                    <div>
                        <strong>⚠️ Receta en Proceso</strong><br>
                        <small>Esta receta está en estado <strong><?php echo ucfirst($receta['estado']); ?></strong>.
                            Edítela con precaución ya que puede afectar el flujo de trabajo.</small>
                    </div>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-12">
                    <form method="POST" id="recetaForm">

                        <!-- Card 1: Info General -->
                        <div class="card glass-card border-0 shadow-sm mb-4">
                            <div class="card-body p-4">
                                <h5 class="fw-bold mb-4 section-header">Información de la Factura</h5>
                                <div class="row g-4">
                                    <div class="col-md-4">
                                        <div class="form-floating">
                                            <input type="text" name="codigo_factura" class="form-control"
                                                id="floatingFactura" required
                                                value="<?php echo htmlspecialchars($receta['codigo_factura']); ?>">
                                            <label for="floatingFactura">No. Factura / Código</label>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="form-floating">
                                            <input type="text" name="cliente" class="form-control" id="floatingCliente"
                                                required value="<?php echo htmlspecialchars($receta['cliente']); ?>">
                                            <label for="floatingCliente">Nombre del Cliente</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card 2: Repuestos -->
                        <div class="card glass-card border-0 shadow-sm mb-4">
                            <div class="card-body p-4">
                                <h5 class="fw-bold mb-3 section-header">Detalle de Repuestos</h5>

                                <!-- List Headers -->
                                <div class="row mb-2 d-none d-md-flex text-muted small fw-bold text-uppercase"
                                    style="padding: 0 12px;">
                                    <div class="col-md-3 ps-2">Código / SKU</div>
                                    <div class="col-md ps-2">Descripción del Repuesto</div>
                                    <div class="col-md-2 text-center">Cantidad</div>
                                    <div class="col-auto" style="width: 50px;"></div>
                                </div>

                                <div id="items-container" class="mb-4">
                                    <!-- Existing Rows -->
                                    <?php foreach ($items_receta as $item): ?>
                                        <div class="repuesto-row row g-2 align-items-center mx-0">
                                            <div class="col-md-3">
                                                <div class="form-floating">
                                                    <input type="text" name="items[codigo][]" class="form-control bg-white"
                                                        required value="<?php echo htmlspecialchars($item['codigo']); ?>">
                                                    <label class="d-md-none">Código</label>
                                                </div>
                                            </div>
                                            <div class="col-md">
                                                <div class="form-floating">
                                                    <input type="text" name="items[nombre][]" class="form-control bg-white"
                                                        required value="<?php echo htmlspecialchars($item['nombre']); ?>">
                                                    <label class="d-md-none">Descripción</label>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-floating">
                                                    <input type="number" name="items[cantidad][]"
                                                        class="form-control bg-white text-center fw-bold text-primary"
                                                        min="1" required value="<?php echo $item['cantidad']; ?>">
                                                    <label class="d-md-none">Cant</label>
                                                </div>
                                            </div>
                                            <div class="col-auto text-end" style="width: 50px;">
                                                <button type="button"
                                                    class="btn btn-icon btn-light text-danger shadow-sm rounded-circle"
                                                    onclick="this.closest('.repuesto-row').remove()">
                                                    <i class="bi bi-trash-fill"></i>
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <button type="button"
                                    class="btn btn-light w-100 py-3 dashed-border text-primary fw-bold hover-scale"
                                    onclick="addItemRow()">
                                    <i class="bi bi-plus-circle-fill me-2 fs-5 align-middle"></i> Agregar Nueva Línea
                                </button>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="d-flex justify-content-end gap-3 mb-5">
                            <button type="button" class="btn btn-light btn-lg px-5 border"
                                onclick="history.back()">Cancelar</button>
                            <button type="submit" class="btn btn-primary btn-lg px-5 shadow-lg fw-bold">
                                <i class="bi bi-save2 me-2"></i> Actualizar Receta
                            </button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>

    <template id="item-row-template">
        <div class="repuesto-row row g-2 align-items-center mx-0">
            <div class="col-md-3">
                <div class="form-floating">
                    <input type="text" name="items[codigo][]" class="form-control bg-white" placeholder="SKU" required>
                    <label class="d-md-none">Código</label>
                </div>
            </div>
            <div class="col-md">
                <div class="form-floating">
                    <input type="text" name="items[nombre][]" class="form-control bg-white" placeholder="Descripción"
                        required>
                    <label class="d-md-none">Descripción</label>
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-floating">
                    <input type="number" name="items[cantidad][]"
                        class="form-control bg-white text-center fw-bold text-primary" placeholder="Cant" min="1"
                        value="1" required>
                    <label class="d-md-none">Cant</label>
                </div>
            </div>
            <div class="col-auto text-end" style="width: 50px;">
                <button type="button" class="btn btn-icon btn-light text-danger shadow-sm rounded-circle"
                    onclick="this.closest('.repuesto-row').remove()" title="Eliminar línea">
                    <i class="bi bi-trash-fill"></i>
                </button>
            </div>
        </div>
    </template>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function addItemRow() {
            const container = document.getElementById('items-container');
            const template = document.getElementById('item-row-template');
            const clone = template.content.cloneNode(true);
            container.appendChild(clone);
        }

        // Add default row only if empty
        document.addEventListener('DOMContentLoaded', () => {
            if (document.getElementById('items-container').children.length === 0) {
                addItemRow();
            }
        });
    </script>
</body>

</html>