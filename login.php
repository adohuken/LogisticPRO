<?php
/**
 * Login - LogisticPRO
 * Gestiona la autenticación de usuarios del sistema
 */
session_start();
require_once 'db/config.php';

$error = '';

// Si ya está logueado, redirigir según rol
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'];
    if ($role === 'admin') {
        header("Location: admin/dashboard.php");
    } elseif ($role === 'repartidor') {
        header("Location: repartidor/dashboard.php");
    } elseif ($role === 'bodega') {
        header("Location: bodega/dashboard.php");
    } else {
        // Rol inválido o corrupto (ej: entero antiguo), cerrar sesión para arreglarlo
        session_destroy();
        header("Location: login.php");
    }
    exit;
}

// Procesar formulario de login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        $error = "Por favor, completa todos los campos.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, nombre, email, password, rol, rol_id FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                // Login exitoso
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['nombre'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['rol'];
                $_SESSION['user_role_id'] = $user['rol_id'] ?? 0;

                // Redirigir según rol
                if ($user['rol'] === 'admin') {
                    header("Location: admin/dashboard.php");
                } elseif ($user['rol'] === 'repartidor') {
                    header("Location: repartidor/dashboard.php");
                } elseif ($user['rol'] === 'bodega') {
                    header("Location: bodega/dashboard.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            } else {
                $error = "Credenciales incorrectas. Verifica tu email y contraseña.";
            }
        } catch (PDOException $e) {
            $error = "Error de conexión. Por favor, intenta más tarde.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - LogisticPRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/modern.css">
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            padding: 2.5rem;
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
        }

        .brand-logo {
            font-size: 3.5rem;
            color: #fff;
            margin-bottom: 1rem;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        .form-control {
            background: rgba(255, 255, 255, 0.15) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            color: #fff !important;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.2) !important;
            border-color: rgba(255, 255, 255, 0.4) !important;
            box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.1);
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .alert {
            backdrop-filter: blur(10px);
            border: 1px solid rgba(220, 53, 69, 0.3);
        }

        h2 {
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .form-label {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
        }

        a {
            color: rgba(255, 255, 255, 0.9);
            transition: color 0.3s ease;
        }

        a:hover {
            color: #fff;
        }
    </style>
</head>

<body>
    <div class="login-card glass-card text-center">
        <div class="brand-logo">
            <i class="bi bi-box-seam-fill"></i>
        </div>
        <h2 class="mb-4 fw-bold text-white">LogisticPRO</h2>

        <?php if ($error): ?>
            <div class="alert alert-danger bg-danger bg-opacity-25 text-white border-0 mb-4">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-4 text-start">
                <label class="form-label">Correo Electrónico</label>
                <input type="email" name="email" class="form-control form-control-lg" placeholder="nombre@empresa.com"
                    required>
            </div>
            <div class="mb-4 text-start">
                <label class="form-label">Contraseña</label>
                <input type="password" name="password" class="form-control form-control-lg" placeholder="••••••••"
                    required>
            </div>
            <button type="submit" class="btn btn-primary w-100 btn-lg mb-3">
                <i class="bi bi-box-arrow-in-right me-2"></i>Iniciar Sesión
            </button>
            <a href="index.php" class="text-decoration-none small">
                <i class="bi bi-arrow-left me-1"></i>Volver al Rastreo
            </a>
        </form>

        <div class="mt-4 pt-4 border-top border-white border-opacity-25">
            <small class="text-white-50 d-block mb-2">Acceso restringido a personal autorizado.</small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>