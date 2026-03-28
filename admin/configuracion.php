<?php
session_start();
require_once '../db/config.php';
require_once 'includes/functions.php';
require_permission('configuracion', 'ver');

$message = '';
$error = '';

// Handle form submission
// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_location'])) {
    try {
        $lat = $_POST['empresa_lat'];
        $lon = $_POST['empresa_lon'];
        $nombre = $_POST['empresa_nombre'] ?? 'Central';

        $pdo->prepare("UPDATE configuracion SET valor = ? WHERE clave = 'empresa_lat'")->execute([$lat]);
        $pdo->prepare("UPDATE configuracion SET valor = ? WHERE clave = 'empresa_lon'")->execute([$lon]);

        // Insert or Update Name
        $stmt = $pdo->prepare("INSERT INTO configuracion (clave, valor) VALUES ('empresa_nombre', ?) ON DUPLICATE KEY UPDATE valor = ?");
        $stmt->execute([$nombre, $nombre]);

        $message = "Ubicación de la empresa actualizada correctamente.";
    } catch (PDOException $e) {
        $error = "Error al guardar: " . $e->getMessage();
    }
}

// Fetch Current Config
$config = [];
$stmt = $pdo->query("SELECT clave, valor FROM configuracion");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $config[$row['clave']] = $row['valor'];
}
?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<div class="container">
    <div class="row mb-5">
        <div class="col-md-12">
            <h2 class="display-5 fw-bold mb-3">
                <i class="bi bi-gear text-primary"></i> Configuración del Sistema
            </h2>
            <p class="text-muted lead">Administra las opciones y parámetros del sistema</p>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Permisos y Roles -->
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-primary bg-opacity-10 rounded-circle p-3 me-3">
                            <i class="bi bi-shield-lock fs-4 text-primary"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold">Permisos y Roles</h5>
                            <p class="text-muted small mb-0">Gestiona permisos de usuarios</p>
                        </div>
                    </div>
                    <p class="text-muted mb-3">Configura los permisos de acceso para cada rol de usuario en el sistema.
                    </p>
                    <a href="permisos.php" class="btn btn-primary">
                        <i class="bi bi-arrow-right-circle me-2"></i>Administrar Permisos
                    </a>
                </div>
            </div>
        </div>

        <!-- Usuarios -->
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-success bg-opacity-10 rounded-circle p-3 me-3">
                            <i class="bi bi-people fs-4 text-success"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold">Gestión de Usuarios</h5>
                            <p class="text-muted small mb-0">Administra cuentas de usuario</p>
                        </div>
                    </div>
                    <p class="text-muted mb-3">Crea, edita y elimina usuarios del sistema.</p>
                    <a href="usuarios.php" class="btn btn-success">
                        <i class="bi bi-arrow-right-circle me-2"></i>Administrar Usuarios
                    </a>
                </div>
            </div>
        </div>

        <!-- Sucursales -->
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-primary bg-opacity-10 rounded-circle p-3 me-3">
                            <i class="bi bi-shop fs-4 text-primary"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold">Gestión de Sucursales</h5>
                            <p class="text-muted small mb-0">Múltiples bodegas y puntos</p>
                        </div>
                    </div>
                    <p class="text-muted mb-3">Administra las ubicaciones físicas de tus bodegas y sucursales.</p>
                    <a href="sucursales.php" class="btn btn-primary">
                        <i class="bi bi-arrow-right-circle me-2"></i>Administrar Sucursales
                    </a>
                </div>
            </div>
        </div>

        <!-- Configuración de Ubicación -->
        <div class="col-md-12">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-4">
                        <div class="bg-warning bg-opacity-10 rounded-circle p-3 me-3">
                            <i class="bi bi-geo-alt-fill fs-4 text-warning"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold">Ubicación de la Empresa</h5>
                            <p class="text-muted small mb-0">Punto de partida para rutas y cálculos de distancia</p>
                        </div>
                    </div>

                    <form method="POST" class="row g-3">
                        <input type="hidden" name="update_location" value="1">

                        <div class="col-md-12">
                            <label class="form-label fw-bold small text-muted">Nombre del Punto (Ej. Bodega
                                Central)</label>
                            <input type="text" name="empresa_nombre" class="form-control"
                                value="<?php echo htmlspecialchars($config['empresa_nombre'] ?? 'Central'); ?>"
                                required>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label fw-bold small text-muted">Latitud</label>
                            <input type="text" name="empresa_lat" class="form-control"
                                value="<?php echo htmlspecialchars($config['empresa_lat'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-bold small text-muted">Longitud</label>
                            <input type="text" name="empresa_lon" class="form-control"
                                value="<?php echo htmlspecialchars($config['empresa_lon'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-warning w-100 fw-bold text-dark">
                                <i class="bi bi-save me-1"></i> Guardar
                            </button>
                        </div>
                    </form>

                    <div class="mt-3">
                        <a href="https://www.google.com/maps/search/?api=1&query=<?php echo $config['empresa_lat'] ?? 0; ?>,<?php echo $config['empresa_lon'] ?? 0; ?>"
                            target="_blank" class="small text-decoration-none">
                            <i class="bi bi-map me-1"></i> Ver ubicación actual en Google Maps
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información del Sistema -->
        <div class="col-md-12">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-4">
                        <div class="bg-info bg-opacity-10 rounded-circle p-3 me-3">
                            <i class="bi bi-info-circle fs-4 text-info"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold">Información del Sistema</h5>
                            <p class="text-muted small mb-0">Detalles técnicos y versión</p>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded">
                                <small class="text-muted d-block mb-1">Versión del Sistema</small>
                                <strong class="text-dark">LogisticPRO v1.0</strong>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded">
                                <small class="text-muted d-block mb-1">PHP Version</small>
                                <strong class="text-dark"><?php echo phpversion(); ?></strong>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded">
                                <small class="text-muted d-block mb-1">Base de Datos</small>
                                <strong class="text-dark">MySQL</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>