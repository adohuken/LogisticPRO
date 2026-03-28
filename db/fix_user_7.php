<?php
require_once 'config.php';

echo "<h1>Reparación de Usuario - LogisticPRO</h1>";

try {
    $user_id = 7;
    $new_name = "Repartidor Test";
    $new_role_id = 2; // Repartidor ID

    // 1. Verificar estado actual
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        die("<p style='color:red'>❌ Usuario ID $user_id no encontrado.</p>");
    }

    echo "<p>Usuario encontrado: " . htmlspecialchars($user['nombre']) . " (Rol ID actual: " . $user['rol_id'] . ")</p>";

    // 2. Actualizar
    $sql = "UPDATE usuarios SET nombre = ?, rol_id = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([$new_name, $new_role_id, $user_id]);

    if ($result) {
        echo "<p style='color:green'>✅ Usuario actualizado correctamente.</p>";
        echo "<ul>";
        echo "<li>Nombre: $new_name</li>";
        echo "<li>Rol ID: $new_role_id</li>";
        echo "</ul>";
    } else {
        echo "<p style='color:red'>❌ Error al actualizar.</p>";
    }

} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Error de base de datos: " . $e->getMessage() . "</p>";
}
?>