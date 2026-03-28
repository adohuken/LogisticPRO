<?php
require_once 'c:/xampp/htdocs/LogisticPRO/db/config.php';

$stmt = $pdo->query("SELECT id, nombre, rol, rol_id FROM usuarios WHERE id=7");
$user = $stmt->fetch(PDO::FETCH_ASSOC);

echo "DATOS ACTUALES EN DB:\n";
print_r($user);
?>