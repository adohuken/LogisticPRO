<?php
require_once 'config.php';

echo "<h1>Restablecer Contraseñas - LogisticPRO</h1>";

try {
    // 1. Generar nuevos hashes
    $pass_admin = password_hash('admin123', PASSWORD_DEFAULT);
    $pass_repartidor = password_hash('repartidor123', PASSWORD_DEFAULT);

    // 2. Actualizar Admin
    $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE email = 'admin@logisticpro.com'");
    $stmt->execute([$pass_admin]);
    echo "<p>✅ Contraseña de Admin actualizada.</p>";

    // 3. Actualizar Repartidor
    $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE email = 'juan@logisticpro.com'");
    $stmt->execute([$pass_repartidor]);
    echo "<p>✅ Contraseña de Repartidor actualizada.</p>";

    echo "<p style='color:green; font-weight:bold;'>Ahora sí, intenta iniciar sesión.</p>";
    echo "<a href='../login.php'>Ir al Login</a>";

} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Error: " . $e->getMessage() . "</p>";
}
?>