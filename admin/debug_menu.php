<?php
session_start();
require_once '../db/config.php';
require_once 'includes/functions.php';

echo "<h1>Diagnóstico de Menú</h1>";

echo "<h2>1. Variables de Sesión</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h2>2. Prueba de get_allowed_modules()</h2>";
$modulos = get_allowed_modules();
echo "<pre>";
print_r($modulos);
echo "</pre>";

echo "<h2>3. Verificación de Permisos (DB)</h2>";
if (isset($_SESSION['rol_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM permisos WHERE rol_id = ?");
    $stmt->execute([$_SESSION['rol_id']]);
    $permisos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>";
    print_r($permisos);
    echo "</pre>";
} else {
    echo "No hay rol_id en la sesión.";
}
?>