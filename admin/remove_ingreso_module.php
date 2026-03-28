<?php
require_once '../db/config.php';

try {
    $stmt = $pdo->prepare("DELETE FROM modulos WHERE slug = 'ingreso'");
    $stmt->execute();
    echo "Module 'ingreso' deleted. Rows affected: " . $stmt->rowCount();
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>