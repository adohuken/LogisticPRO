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
require_permission('recetas', 'crear');

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $codigo_factura = trim($_POST['codigo_factura']);
    $cliente = trim($_POST['cliente']);
    $items = isset($_POST['items']) ? $_POST['items'] : [];

    if (!empty($codigo_factura) && !empty($cliente) && !empty($items)) {
        try {
            $pdo->beginTransaction();

            // 1. Crear Receta
            $stmt = $pdo->prepare("INSERT INTO recetas (codigo_factura, cliente, usuario_creacion, fecha_creacion) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$codigo_factura, $cliente, $_SESSION['user_id']]);
            $receta_id = $pdo->lastInsertId();

            // 2. Procesar Items (Buscar o Crear Producto)
            $stmt_check_prod = $pdo->prepare("SELECT id FROM productos WHERE codigo = ? LIMIT 1");
            $stmt_create_prod = $pdo->prepare("INSERT INTO productos (codigo, nombre, cantidad, bodega_id) VALUES (?, ?, 0, 0)"); // Stock 0, Bodega 0 default
            $stmt_item = $pdo->prepare("INSERT INTO receta_items (receta_id, producto_id, cantidad) VALUES (?, ?, ?)");

            foreach ($items['codigo'] as $index => $prod_code) {
                $prod_name = trim($items['nombre'][$index]);
                $prod_code = trim($prod_code);
                $cant = intval($items['cantidad'][$index]);

                if (empty($prod_name) || empty($prod_code))
                    continue;

                // A. Buscar existencia
                $stmt_check_prod->execute([$prod_code]);
                $producto_db = $stmt_check_prod->fetch(PDO::FETCH_ASSOC);

                $producto_id = 0;

                if ($producto_db) {
                    // Existe
                    $producto_id = $producto_db['id'];
                } else {
                    // No existe, crear
                    $stmt_create_prod->execute([$prod_code, $prod_name]);
                    $producto_id = $pdo->lastInsertId();
                }

                // B. Relacionar en Receta
                if ($cant > 0 && $producto_id > 0) {
                    $stmt_item->execute([$receta_id, $producto_id, $cant]);
                }
            }

            $pdo->commit();
            $message = "<div class='alert alert-success'>Receta <strong>$codigo_factura</strong> guardada correctamente.</div>";

        } catch (PDOException $e) {
            $pdo->rollBack();
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $message = "<div class='alert alert-warning'>El código de factura ya existe.</div>";
            } else {
                $message = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
            }
        }
    } else {
        $message = "<div class='alert alert-warning'>Complete todos los campos y agregue al menos un producto.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Receta | LogisticPRO</title>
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
            <div class="d-flex justify-content-between align-items-center mb-4 ps-4 pe-4">
                <div>
                    <h2 class="fw-bold mb-1">Nueva Receta de Pedido</h2>
                    <p class="text-muted mb-0">Registre la factura y los repuestos asociados.</p>
                </div>
                <a href="recetas.php" class="btn btn-light border shadow-sm rounded-pill px-4">
                    <i class="bi bi-arrow-left me-2"></i>Volver
                </a>
            </div>

            <?php echo $message; ?>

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
                                                id="floatingFactura" placeholder="No. Factura / Código" required>
                                            <label for="floatingFactura">No. Factura / Código</label>
                                        </div>
                                        <div class="form-text small ms-1">Ej: QUOTE-1234, FAC-1002</div>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="form-floating">
                                            <input type="text" name="cliente" class="form-control" id="floatingCliente"
                                                placeholder="Nombre del Cliente" required>
                                            <label for="floatingCliente">Nombre del Cliente</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card 2: Repuestos -->
                        <div class="card glass-card border-0 shadow-sm mb-4">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="fw-bold mb-0 section-header">Detalle de Repuestos</h5>
                                </div>

                                <!-- List Headers -->
                                <!-- Added px-3 to match repuesto-row padding (12px ~= 0.75rem ~ px-3 is 1rem, px-2 is 0.5rem. 12px is between px-2 and px-3. Let's use custom style padding-left: 24px/padding-right: 24px because repuesto-row has padding 12px + row gutter margin) -->
                                <!-- List Headers (Hidden due to floating labels) -->
                                <div class="row mb-2 d-none text-muted small fw-bold text-uppercase"
                                    style="padding: 0 12px;">
                                    <div class="col-md-3 ps-2">Código / SKU</div>
                                    <div class="col-md ps-2">Descripción del Repuesto</div>
                                    <div class="col-md-2 text-center">Cantidad</div>
                                    <div class="col-auto" style="width: 50px;"></div>
                                </div>

                                <div id="items-container" class="mb-4">
                                    <!-- Dynamic Rows -->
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
                                <i class="bi bi-save2 me-2"></i> Guardar Receta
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
                    <input type="text" name="items[codigo][]" class="form-control" placeholder="Código / SKU" required>
                    <label>Código / SKU</label>
                </div>
            </div>
            <div class="col-md">
                <div class="form-floating">
                    <input type="text" name="items[nombre][]" class="form-control"
                        placeholder="Descripción del Repuesto" required>
                    <label>Descripción del Repuesto</label>
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-floating">
                    <input type="number" name="items[cantidad][]" class="form-control text-center fw-bold text-primary"
                        placeholder="Cantidad" min="1" value="1" required>
                    <label>Cantidad</label>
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

        // Add default row
        document.addEventListener('DOMContentLoaded', addItemRow);
    </script>
</body>

</html>