<?php
require_once '../db/config.php';

try {
    $stmt = $pdo->prepare("DELETE FROM modulos WHERE slug = 'despacho-bodega'");
    $stmt->execute();
    echo "Module 'Despacho Bodega' deleted. Rows affected: " . $stmt->rowCount();
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>