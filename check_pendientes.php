<?php
require_once 'db/config.php';

try {
    // Check packages with status 'pendiente'
    $stmt = $pdo->query("SELECT id, tracking_id, estado FROM paquetes WHERE estado = 'pendiente'");
    $pendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "\n--- PENDIENTES ---\n";
    print_r($pendientes);

    // Check ALL packages
    $stmt_all = $pdo->query("SELECT id, tracking_id, estado FROM paquetes ORDER BY id DESC LIMIT 10");
    $all = $stmt_all->fetchAll(PDO::FETCH_ASSOC);

    echo "\n--- ALL PACKAGES (Last 10) ---\n";
    print_r($all);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>