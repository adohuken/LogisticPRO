<?php
session_start();
require_once '../db/config.php';
require_once 'includes/functions.php';
require_permission('configuracion', 'ver');

$message = '';
$error = '';

// Obtener roles
$roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

// Obtener módulos ordenados
$modulos = $pdo->query("SELECT * FROM modulos ORDER BY orden ASC")->fetchAll(PDO::FETCH_ASSOC);

// Obtener permisos actuales
$permisos_raw = $pdo->query("SELECT rol_id, modulo_id FROM permisos")->fetchAll(PDO::FETCH_ASSOC);
$permisos = [];
foreach ($permisos_raw as $p) {
    $permisos[$p['rol_id']][$p['modulo_id']] = true;
}

// Procesar actualización de orden
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_permission('configuracion', 'editar')) {
        $error = "No tienes permiso para modificar.";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Actualizar orden si viene
            if (isset($_POST['orden'])) {
                $orden = json_decode($_POST['orden'], true);
                $stmt = $pdo->prepare("UPDATE modulos SET orden = ? WHERE id = ?");
                foreach ($orden as $index => $modulo_id) {
                    $stmt->execute([$index + 1, $modulo_id]);
                }
            }
            
            // Actualizar permisos por rol
            if (isset($_POST['permisos'])) {
                // Eliminar permisos existentes
                $pdo->exec("DELETE FROM permisos");
                
                // Insertar nuevos permisos
                $stmt = $pdo->prepare("INSERT INTO permisos (rol_id, modulo_id) VALUES (?, ?)");
                
                foreach ($_POST['permisos'] as $rol_id => $modulos_activos) {
                    foreach ($modulos_activos as $modulo_id => $value) {
                        $stmt->execute([$rol_id, $modulo_id]);
                    }
                }
            }
            
            $pdo->commit();
            $message = "Configuración guardada correctamente.";
            
            // Recargar permisos
            $permisos_raw = $pdo->query("SELECT rol_id, modulo_id FROM permisos")->fetchAll(PDO::FETCH_ASSOC);
            $permisos = [];
            foreach ($permisos_raw as $p) {
                $permisos[$p['rol_id']][$p['modulo_id']] = true;
            }
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error al guardar: " . $e->getMessage();
        }
    }
}
?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<div class="container-fluid py-4 px-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-1">
                <i class="bi bi-sliders"></i> Gestor de Menú y Permisos
            </h2>
            <p class="text-muted">Organiza el orden del menú y configura qué módulos ve cada rol.</p>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i><?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form method="POST" id="configForm">
        <input type="hidden" name="orden" id="ordenInput">
        
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <div>
                    <h5 class="mb-0">
                        <i class="bi bi-grip-vertical text-muted me-2"></i>
                        Módulos y Permisos por Rol
                    </h5>
                    <small class="text-muted">Arrastra para reordenar • Marca/desmarca para asignar permisos</small>
                </div>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-2"></i>Guardar Todo
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;"></th>
                                <th style="width: 60px;">#</th>
                                <th>Módulo</th>
                                <?php foreach ($roles as $rol): ?>
                                    <th class="text-center" style="width: 120px;">
                                        <span class="badge bg-<?php echo $rol['id'] == 1 ? 'primary' : ($rol['id'] == 2 ? 'success' : 'secondary'); ?> px-3 py-2">
                                            <?php echo htmlspecialchars($rol['nombre']); ?>
                                        </span>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody id="sortableTable">
                            <?php foreach ($modulos as $modulo): ?>
                                <tr class="sortable-row" data-id="<?php echo $modulo['id']; ?>">
                                    <td class="drag-handle text-center text-muted" style="cursor: grab;">
                                        <i class="bi bi-grip-vertical fs-5"></i>
                                    </td>
                                    <td>
                                        <span class="orden-badge badge bg-light text-dark border">
                                            <?php echo $modulo['orden']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="rounded-circle bg-primary bg-opacity-10 p-2 me-3 d-flex align-items-center justify-content-center" 
                                                 style="width: 40px; height: 40px;">
                                                <i class="<?php echo htmlspecialchars($modulo['icono'] ?: 'bi-box'); ?> text-primary"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($modulo['nombre']); ?></div>
                                                <small class="text-muted"><code><?php echo htmlspecialchars($modulo['slug']); ?></code></small>
                                            </div>
                                        </div>
                                    </td>
                                    <?php foreach ($roles as $rol): ?>
                                        <td class="text-center">
                                            <div class="form-check form-switch d-flex justify-content-center">
                                                <input class="form-check-input" type="checkbox" 
                                                       name="permisos[<?php echo $rol['id']; ?>][<?php echo $modulo['id']; ?>]"
                                                       value="1"
                                                       <?php echo isset($permisos[$rol['id']][$modulo['id']]) ? 'checked' : ''; ?>
                                                       style="width: 3em; height: 1.5em;">
                                            </div>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted me-3">
                            <i class="bi bi-info-circle me-1"></i>
                            Los cambios afectan inmediatamente después de guardar
                        </span>
                    </div>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-save me-2"></i>Guardar Todo
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- SortableJS -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sortableTable = document.getElementById('sortableTable');
    const configForm = document.getElementById('configForm');
    const ordenInput = document.getElementById('ordenInput');
    
    // Inicializar Sortable en tbody
    new Sortable(sortableTable, {
        animation: 150,
        handle: '.drag-handle',
        ghostClass: 'table-primary',
        onEnd: function() {
            actualizarNumeros();
        }
    });
    
    // Actualizar números de orden visual
    function actualizarNumeros() {
        const rows = sortableTable.querySelectorAll('.sortable-row');
        rows.forEach((row, index) => {
            const badge = row.querySelector('.orden-badge');
            badge.textContent = (index + 1);
        });
    }
    
    // Al enviar el formulario, construir el array de orden
    configForm.addEventListener('submit', function(e) {
        const rows = sortableTable.querySelectorAll('.sortable-row');
        const orden = [];
        rows.forEach(row => {
            orden.push(parseInt(row.dataset.id));
        });
        ordenInput.value = JSON.stringify(orden);
    });
});
</script>

<style>
.sortable-row {
    transition: all 0.2s ease;
}
.sortable-row:hover {
    background-color: #f8f9fa;
}
.sortable-row.sortable-chosen {
    background-color: #e7f1ff !important;
}
.drag-handle:hover {
    color: #0d6efd !important;
}
.form-check-input:checked {
    background-color: #0d6efd;
    border-color: #0d6efd;
}

/* Fix para inputs en modo oscuro */
.form-control, .form-select {
    color: #212529 !important;
    background-color: #ffffff !important;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>