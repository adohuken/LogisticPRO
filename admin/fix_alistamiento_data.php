<?php
require_once '../db/config.php';
require_once 'includes/functions.php';

echo "<h1>Fix Alistamiento Data</h1>";

try {
    // 1. Get Admin User ID
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE rol = 'admin' LIMIT 1");
    $stmt->execute();
    $adminId = $stmt->fetchColumn();

    if (!$adminId)
        die("No admin found");

    // 2. Update 'alistado' recipes with NULL data
    $stmt = $pdo->prepare("
        UPDATE recetas 
        SET usuario_alistamiento = ?, 
            fecha_alistamiento = NOW() 
        WHERE estado = 'alistado' 
        AND (usuario_alistamiento IS NULL OR fecha_alistamiento IS NULL)
    ");

    $stmt->execute([$adminId]);
    $count = $stmt->rowCount();

    echo "<div class='alert alert-success'>Actualizadas $count recetas con datos de alistamiento faltantes.</div>";

} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
}
?>