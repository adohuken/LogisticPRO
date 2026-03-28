<?php
require_once '../db/config.php';

try {
    echo "--- MODULOS ---\n";
    $stmt = $pdo->query("DESCRIBE modulos");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo $col['Field'] . " (" . $col['Type'] . ")\n";
    }
} catch (PDOException $e) {
    echo "Error modules: " . $e->getMessage();
}

try {
    echo "\n--- PERMISOS ---\n";
    $stmt = $pdo->query("DESCRIBE permisos");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo $col['Field'] . " (" . $col['Type'] . ")\n";
    }
} catch (PDOException $e) {
    echo "Error permissions: " . $e->getMessage();
}

try {
    echo "\n--- ROLES ---\n";
    $stmt = $pdo->query("SELECT * FROM roles"); // Assuming table is roles
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        print_r($r);
    }
} catch (PDOException $e) {
    echo "Error roles: " . $e->getMessage();
}
?>