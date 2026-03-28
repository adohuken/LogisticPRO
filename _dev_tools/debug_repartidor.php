<?php
require_once 'c:/xampp/htdocs/LogisticPRO/db/config.php';
require_once 'c:/xampp/htdocs/LogisticPRO/admin/includes/functions.php';

session_start();
// Simular sesión de repartidor si no existe (para pruebas directas)
if (!isset($_SESSION['user_id'])) {
    // Buscar id de juan
    $stmt = $pdo->query("SELECT id, nombre, rol, rol_id FROM usuarios WHERE email='juan@logisticpro.com'");
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['nombre'];
        $_SESSION['user_email'] = 'juan@logisticpro.com';
        $_SESSION['user_role'] = $user['rol'];
        $_SESSION['user_role_id'] = $user['rol_id'] ?? 0;
        echo "Sesión simulada para: " . $user['nombre'] . "\n";
    }
}

echo "Nombre en sesión: " . $_SESSION['user_name'] . "\n";

echo "Módulos permitidos:\n";
$modulos = get_allowed_modules();
print_r($modulos);

// Verificación de nombre en DB
$stmt = $pdo->prepare("SELECT nombre FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
echo "Nombre real en DB: " . $stmt->fetchColumn() . "\n";
?>