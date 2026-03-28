<?php
require_once 'c:/xampp/htdocs/LogisticPRO/db/config.php';

echo "=== USUARIOS ===\n";
$stmt = $pdo->query("SELECT id, nombre, email, rol, rol_id FROM usuarios");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($users as $u) {
    echo "ID: " . $u['id'] . " | Nombre: " . $u['nombre'] . " | Rol: " . $u['rol'] . " | RolID: " . $u['rol_id'] . "\n";
}

echo "\n=== PERMISOS ===\n";
$stmt = $pdo->query("SELECT p.rol_id, m.slug, p.acciones FROM permisos p JOIN modulos m ON p.modulo_id = m.id");
$permisos = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($permisos as $p) {
    echo "RolID: " . $p['rol_id'] . " -> Modulo: " . $p['slug'] . " [" . $p['acciones'] . "]\n";
}
?>