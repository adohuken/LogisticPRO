<?php
session_start();
require_once '../db/config.php';
require_once 'includes/functions.php';
require_permission('usuarios', 'ver');

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'create') {
    // Verificar permiso de crear
    if (!check_permission('usuarios', 'crear')) {
        $error = "No tienes permiso para crear usuarios.";
    } else {
        $nombre = trim($_POST['nombre']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        $rol = $_POST['rol'];

        if (!empty($nombre) && !empty($email) && !empty($password)) {
            // Verificar si el email ya existe
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "El correo electrónico ya está registrado.";
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                // Determinar rol_id
                $rol_id = ($rol === 'admin') ? 1 : 2;

                $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password, rol, rol_id) VALUES (?, ?, ?, ?, ?)");
                if ($stmt->execute([$nombre, $email, $password_hash, $rol, $rol_id])) {
                    $message = "Usuario creado correctamente.";
                } else {
                    $error = "Error al crear el usuario.";
                }
            }
        } else {
            $error = "Todos los campos son obligatorios.";
        }
    }
}

// Editar usuario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update') {
    // Verificar permiso de editar
    if (!check_permission('usuarios', 'editar')) {
        $error = "No tienes permiso para editar usuarios.";
    } else {
        $id = $_POST['user_id'];
        $nombre = trim($_POST['nombre']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        $rol = $_POST['rol'];

        if (!empty($nombre) && !empty($email)) {
            // Verificar si el email ya existe en otro usuario
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
            $stmt->execute([$email, $id]);
            if ($stmt->fetch()) {
                $error = "El correo electrónico ya está registrado por otro usuario.";
            } else {
                // Determinar rol_id
                $rol_id = ($rol === 'admin') ? 1 : 2;

                if (!empty($password)) {
                    // Actualizar con contraseña
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, password = ?, rol = ?, rol_id = ? WHERE id = ?");
                    $result = $stmt->execute([$nombre, $email, $password_hash, $rol, $rol_id, $id]);
                } else {
                    // Actualizar sin contraseña
                    $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, rol = ?, rol_id = ? WHERE id = ?");
                    $result = $stmt->execute([$nombre, $email, $rol, $rol_id, $id]);
                }

                if ($result) {
                    $message = "Usuario actualizado correctamente.";
                } else {
                    $error = "Error al actualizar el usuario.";
                }
            }
        } else {
            $error = "Nombre y Email son obligatorios.";
        }
    }
}

// Eliminar usuario
if (isset($_POST['delete_id'])) {
    // Verificar permiso de eliminar
    if (!check_permission('usuarios', 'eliminar')) {
        $error = "No tienes permiso para eliminar usuarios.";
    } else {
        // Evitar que el admin se elimine a sí mismo
        if ($_POST['delete_id'] == $_SESSION['user_id']) {
            $error = "No puedes eliminar tu propia cuenta.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
            $stmt->execute([$_POST['delete_id']]);
            $message = "Usuario eliminado correctamente.";
        }
    }
}

// Obtener usuarios
$usuarios = $pdo->query("SELECT * FROM usuarios ORDER BY fecha_creacion DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<div class="container">
    <div class="row mb-4">
        <div class="col-md-12 d-flex justify-content-between align-items-center">
            <h2>👥 Gestión de Usuarios</h2>
            <?php if (check_permission('usuarios', 'crear')): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newUserModal">
                    <i class="bi bi-person-plus"></i> Nuevo Usuario
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Tabla -->
    <div class="card shadow">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $user): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <?php if ($user['rol'] == 'admin'): ?>
                                        <span class="badge bg-danger">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-info text-dark">Repartidor</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($user['fecha_creacion'])); ?></td>
                                <td>
                                    <?php if (check_permission('usuarios', 'editar')): ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary me-1 edit-user-btn"
                                            data-id="<?php echo $user['id']; ?>"
                                            data-nombre="<?php echo htmlspecialchars($user['nombre']); ?>"
                                            data-email="<?php echo htmlspecialchars($user['email']); ?>"
                                            data-rol="<?php echo $user['rol']; ?>" data-bs-toggle="modal"
                                            data-bs-target="#editUserModal">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($user['id'] != $_SESSION['user_id'] && check_permission('usuarios', 'eliminar')): ?>
                                        <form method="POST"
                                            onsubmit="return confirm('¿Estás seguro de eliminar este usuario?');"
                                            style="display:inline;">
                                            <input type="hidden" name="delete_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php elseif ($user['id'] == $_SESSION['user_id']): ?>
                                        <span class="text-muted"><small>(Tú)</small></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Nuevo Usuario -->
<div class="modal fade" id="newUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Registrar Nuevo Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    <div class="mb-3">
                        <label class="form-label">Nombre Completo</label>
                        <input type="text" name="nombre" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Correo Electrónico</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contraseña</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rol</label>
                        <select name="rol" class="form-select">
                            <option value="repartidor">Repartidor</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Usuario</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Editar Usuario -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Editar Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <div class="mb-3">
                        <label class="form-label">Nombre Completo</label>
                        <input type="text" name="nombre" id="edit_nombre" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Correo Electrónico</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contraseña (Dejar en blanco para mantener actual)</label>
                        <input type="password" name="password" class="form-control"
                            placeholder="Nueva contraseña (opcional)">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rol</label>
                        <select name="rol" id="edit_rol" class="form-select">
                            <option value="repartidor">Repartidor</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Actualizar Usuario</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const editButtons = document.querySelectorAll('.edit-user-btn');
        editButtons.forEach(button => {
            button.addEventListener('click', function () {
                const id = this.getAttribute('data-id');
                const nombre = this.getAttribute('data-nombre');
                const email = this.getAttribute('data-email');
                const rol = this.getAttribute('data-rol');

                document.getElementById('edit_user_id').value = id;
                document.getElementById('edit_nombre').value = nombre;
                document.getElementById('edit_email').value = email;
                document.getElementById('edit_rol').value = rol;
            });
        });
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>