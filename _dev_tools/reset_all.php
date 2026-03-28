<?php
require_once __DIR__ . '/db/config.php';
$pass = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE email IN ('admin@logisticpro.com', 'juan@logisticpro.com', 'bodega@logisticpro.com')");
$stmt->execute([$pass]);
echo "Passwords reset to 'admin123' for main users.";
