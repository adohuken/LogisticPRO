<?php
require_once 'includes/functions.php';

// Verificar sesión
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

// Verificar permisos de admin
if ($_SESSION['user_role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$page_title = "Gestión de Permisos";
$message = '';
$error = '';

// Procesar Formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_permissions'])) {
    try {
        $pdo->beginTransaction();

        $rol_id = filter_input(INPUT_POST, 'rol_id', FILTER_VALIDATE_INT);

        if (!$rol_id) {
            throw new Exception("ID de rol inválido.");
        }

        // 1. Limpiar permisos actuales para este rol
        $stmt_del = $pdo->prepare("DELETE FROM permisos WHERE rol_id = ?");
        $stmt_del->execute([$rol_id]);

        // 2. Insertar nuevos permisos
        if (isset($_POST['permisos']) && is_array($_POST['permisos'])) {
            $stmt_ins = $pdo->prepare("INSERT INTO permisos (rol_id, modulo_id, acciones) VALUES (?, ?, ?)");

            foreach ($_POST['permisos'] as $modulo_id => $acciones_array) {
                // Validar que modulo_id sea entero
                $modulo_id = intval($modulo_id);
                if ($modulo_id <= 0)
                    continue;

                // Construir string de acciones (ver,crear,etc)
                $acciones_str = implode(',', array_keys($acciones_array));

                if (!empty($acciones_str)) {
                    $stmt_ins->execute([$rol_id, $modulo_id, $acciones_str]);
                }
            }
        }

        $pdo->commit();
        $message = "Permisos actualizados correctamente.";

        // Redirigir para evitar reenvío y limpiar URL
        header("Location: permisos.php?rol_id=$rol_id&msg=success");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error al guardar: " . $e->getMessage();
    }
}

// Mensaje de éxito tras redirect
if (isset($_GET['msg']) && $_GET['msg'] == 'success') {
    $message = "Permisos actualizados correctamente.";
}

// Obtener Datos (Roles y Módulos)
try {
    // Roles
    $stmt = $pdo->query("SELECT id, nombre, descripcion FROM roles ORDER BY id ASC");
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Módulos
    // Consultar tabla actualizada
    $stmt = $pdo->query("SELECT id, nombre, slug, icono FROM modulos ORDER BY orden ASC");
    $all_modules = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Rol Seleccionado (Default: primero)
    $selected_rol_id = isset($_GET['rol_id']) ? intval($_GET['rol_id']) : (isset($roles[0]['id']) ? $roles[0]['id'] : 0);

    // Obtener info del rol seleccionado para mostrar en header
    $current_rol_info = null;
    foreach ($roles as $r) {
        if ($r['id'] == $selected_rol_id) {
            $current_rol_info = $r;
            break;
        }
    }

    // Permisos Actuales del Rol Seleccionado
    $current_permissions = [];
    if ($selected_rol_id > 0) {
        $stmt = $pdo->prepare("SELECT modulo_id, acciones FROM permisos WHERE rol_id = ?");
        $stmt->execute([$selected_rol_id]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $current_permissions[$row['modulo_id']] = explode(',', $row['acciones']);
        }
    }

} catch (PDOException $e) {
    $error = "Error de base de datos: " . $e->getMessage();
    $roles = [];
    $all_modules = [];
}
?>
<?php include 'includes/header.php'; ?>


<!-- Custom Styles for Permisos Redesign -->
<style>
    /* Premium Card Styles */
    .role-card {
        border: none;
        border-radius: 16px;
        background: white;
        transition: all 0.3s ease;
        overflow: hidden;
    }
    
    .role-item {
        padding: 1rem 1.25rem;
        border-radius: 12px;
        transition: all 0.2s ease;
        margin-bottom: 0.5rem;
        border: 1px solid transparent;
        cursor: pointer;
        display: block;
        text-decoration: none;
        color: #64748b;
    }

    .role-item:hover {
        background: #f1f5f9;
        color: #334155;
    }

    .role-item.active {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #2563eb;
    }
    
    .role-item.active .badge {
        background: #2563eb !important;
        color: white !important;
    }

    /* Module Grid Card */
    .module-card {
        border: none;
        border-radius: 16px;
        background: white;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
        height: 100%;
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .module-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.025);
    }

    .module-icon-box {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        margin-bottom: 1rem;
    }
    
    .module-card.active-access .module-icon-box {
        background: #eff6ff;
        color: #2563eb;
    }
    
    .module-card:not(.active-access) .module-icon-box {
        background: #f1f5f9;
        color: #94a3b8;
    }

    .permission-toggle-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.5rem 0;
        border-bottom: 1px solid #f1f5f9;
    }
    
    .permission-toggle-row:last-child {
        border-bottom: none;
    }

    .permission-label {
        font-size: 0.9rem;
        color: #64748b;
        font-weight: 500;
    }

    /* Custom Switch */
    .form-switch .form-check-input {
        width: 2.5em;
        height: 1.25em;
        cursor: pointer;
    }
    
    .form-switch .form-check-input:checked {
        background-color: #2563eb;
        border-color: #2563eb;
    }

    .floating-save-bar {
        position: sticky;
        top: 1rem;
        z-index: 100;
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(12px);
        border-radius: 16px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.5);
    }
</style>

<?php include 'includes/navbar.php'; ?>

<div class="main-content bg-light">
    <div class="container-fluid px-4 py-4">

        <!-- Header -->
        <div class="mb-4">
            <h2 class="fw-bold text-dark">Gestión de Permisos</h2>
            <p class="text-secondary">Controla el acceso y las capacidades de cada rol en el sistema.</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4 d-flex align-items-center">
                <i class="bi bi-check-circle-fill fs-4 me-3 text-success"></i>
                <div class="fw-medium"><?php echo $message; ?></div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4 d-flex align-items-center">
                <i class="bi bi-exclamation-octagon-fill fs-4 me-3 text-danger"></i>
                <div class="fw-medium"><?php echo $error; ?></div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            
            <!-- Sidebar: Roles -->
            <div class="col-lg-3 col-xl-2">
                <div class="d-flex flex-column gap-3 sticky-top" style="top: 2rem;">
                    <h6 class="text-uppercase text-muted fw-bold small ls-1 mb-1">Roles Disponibles</h6>
                    
                    <div class="role-list">
                        <?php foreach ($roles as $rol):
                            // Calcular módulos accesibles (con al menos 'ver')
                            $count = $pdo->query("SELECT COUNT(DISTINCT modulo_id) FROM permisos WHERE rol_id = {$rol['id']} AND acciones LIKE '%ver%'")->fetchColumn();
                        ?>
                            <a href="?rol_id=<?php echo $rol['id']; ?>" 
                               class="role-item <?php echo ($rol['id'] == $selected_rol_id) ? 'active shadow-sm' : ''; ?>">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold"><?php echo htmlspecialchars($rol['nombre']); ?></span>
                                    <span class="badge rounded-pill bg-light text-secondary"><?php echo $count; ?></span>
                                </div>
                                <div class="small opacity-75 text-truncate">
                                    <?php echo htmlspecialchars(substr($rol['descripcion'], 0, 40)) . '...'; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Main Content: Modules Grid -->
            <div class="col-lg-9 col-xl-10">
                <?php if ($current_rol_info): ?>
                    <form method="POST" action="">
                        <input type="hidden" name="rol_id" value="<?php echo $selected_rol_id; ?>">
                        <input type="hidden" name="save_permissions" value="1">

                        <!-- Sticky Action Bar -->
                        <div class="floating-save-bar p-3 mb-4 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-primary bg-opacity-10 p-2 rounded-circle text-primary">
                                    <i class="bi bi-shield-lock-fill fs-5"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0 fw-bold text-dark">
                                        <?php echo htmlspecialchars($current_rol_info['nombre']); ?>
                                    </h5>
                                    <small class="text-muted">Editando permisos</small>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary d-flex align-items-center gap-2 px-4 shadow-sm hover-scale">
                                <i class="bi bi-save"></i> <span>Guardar Cambios</span>
                            </button>
                        </div>

                        <!-- Modules Grid -->
                        <div class="row g-4">
                            <?php foreach ($all_modules as $mod): 
                                $mod_id = $mod['id'];
                                $perms = isset($current_permissions[$mod_id]) ? $current_permissions[$mod_id] : [];
                                $has_view = in_array('ver', $perms);
                            ?>
                                <div class="col-md-6 col-xl-4">
                                    <div class="module-card p-4 <?php echo $has_view ? 'active-access' : ''; ?>">
                                        
                                        <!-- Card Header: Icon + Title -->
                                        <div class="d-flex align-items-start justify-content-between mb-3">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="module-icon-box">
                                                    <i class="<?php echo htmlspecialchars($mod['icono'] ?? 'bi-box'); ?>"></i>
                                                </div>
                                                <h6 class="fw-bold mb-0 text-dark fs-5"><?php echo htmlspecialchars($mod['nombre']); ?></h6>
                                            </div>
                                            <!-- Main Toggle (Ver) acts as master for the card visual -->
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" role="switch"
                                                       name="permisos[<?php echo $mod_id; ?>][ver]"
                                                       id="perm_ver_<?php echo $mod_id; ?>"
                                                       <?php echo $has_view ? 'checked' : ''; ?>
                                                       onchange="this.closest('.module-card').classList.toggle('active-access', this.checked)">
                                            </div>
                                        </div>

                                        <hr class="text-muted opacity-10 my-3">

                                        <!-- Permissions List -->
                                        <div class="d-flex flex-column gap-2">
                                            <div class="permission-toggle-row">
                                                <span class="permission-label">Crear registros</span>
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" role="switch" name="permisos[<?php echo $mod_id; ?>][crear]" <?php echo in_array('crear', $perms) ? 'checked' : ''; ?>>
                                                </div>
                                            </div>
                                            <div class="permission-toggle-row">
                                                <span class="permission-label">Editar registros</span>
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" role="switch" name="permisos[<?php echo $mod_id; ?>][editar]" <?php echo in_array('editar', $perms) ? 'checked' : ''; ?>>
                                                </div>
                                            </div>
                                            <div class="permission-toggle-row">
                                                <span class="permission-label">Eliminar registros</span>
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" role="switch" name="permisos[<?php echo $mod_id; ?>][eliminar]" <?php echo in_array('eliminar', $perms) ? 'checked' : ''; ?>>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                    </form>
                <?php else: ?>
                    <div class="d-flex flex-column align-items-center justify-content-center h-100 py-5 text-center text-muted">
                        <i class="bi bi-arrow-left-circle display-4 mb-3 opacity-25"></i>
                        <h4>Selecciona un rol</h4>
                        <p>Elige un rol del menú lateral para configurar sus permisos.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>