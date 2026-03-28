<?php
require_once 'config.php';

echo "<h1>Reparación de Base de Datos - LogisticPRO</h1>";

try {
    // 1. Eliminar tablas existentes (Orden inverso por claves foráneas)
    $pdo->exec("DROP TABLE IF EXISTS historial_seguimiento");
    $pdo->exec("DROP TABLE IF EXISTS paquetes");
    $pdo->exec("DROP TABLE IF EXISTS usuarios");

    echo "<p>🗑️ Tablas antiguas eliminadas.</p>";

    // 2. Leer el archivo SQL original
    $sql_file = __DIR__ . '/../database.sql';
    if (!file_exists($sql_file)) {
        die("❌ No se encuentra el archivo database.sql en: $sql_file");
    }

    $sql = file_get_contents($sql_file);

    // 3. Ejecutar consultas múltiples
    // Nota: PDO no siempre permite múltiples queries en una llamada dependiendo de la config,
    // pero intentaremos dividirlo o ejecutarlo directo.
    $pdo->exec($sql);

    echo "<p>✅ Tablas creadas correctamente con la estructura nueva.</p>";

    // 4. Verificar inserción
    $stmt = $pdo->query("SELECT count(*) FROM usuarios");
    $count = $stmt->fetchColumn();

    echo "<p>👥 Usuarios encontrados: $count</p>";
    echo "<p style='color:green; font-weight:bold;'>¡LISTO! Ahora intenta iniciar sesión.</p>";
    echo "<a href='../login.php'>Ir al Login</a>";

} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Error: " . $e->getMessage() . "</p>";
    // Si falla por múltiples queries, intentamos un fallback simple para crear usuarios si no existen
    // (Pero el script SQL debería correr bien si está bien formado)
}
?>