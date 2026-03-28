<?php
require 'c:/xampp/htdocs/LogisticPRO/db/config.php';
$stmt = $pdo->query("SELECT count(*) FROM paquetes WHERE estado='picking'");
echo "PACKAGES_IN_PICKING: " . $stmt->fetchColumn();
?>