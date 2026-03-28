<?php
require_once 'config.php';

echo "<h1>Corrección de Permisos - LogisticPRO</h1>";

try {
    $rol_repartidor = 2;

    // 1. Obtener IDs de módulos necesarios
    // Necesitamos: dashboard (1), paquetes (2), rutas (4), ver-ruta (8), entregas (10), historial (5 o similar), mi-ruta (si existe, ver tabla modulos)

    // Mapeo seguro de slugs a permisos deseados (SOLO LECTURA)
    $permisos_deseados = [
        'dashboard' => 'ver',
        'paquetes' => 'ver',
        'rutas' => 'ver',
        'ver-ruta' => 'ver',
        'optimizar' => 'ver',
        'entregas' => 'ver',
        'mi-ruta' => 'ver',
        'historial' => 'ver',
        'despacho' => 'ver', // Si aplica
        'despacho-bodega' => 'ver' // Si aplica
    ];

    // Primero, limpiar TODOS los permisos actuales para el rol 2
    $pdo->prepare("DELETE FROM permisos WHERE rol_id = ?")->execute([$rol_repartidor]);
    echo "<p>🗑️ Permisos anteriores eliminados...</p>";

    // Obtener todos los módulos para mapear slug -> id
    $modulos = $pdo->query("SELECT id, slug FROM modulos")->fetchAll(PDO::FETCH_KEY_PAIR); // id => slug? No, fetchKeyPair returns col1=>col2. So id=>slug if selected in that order? 
    // Wait, fetchAll(PDO::FETCH_KEY_PAIR) requires 2 columns.
    // Let's do slug => id mapping for easier logic
    $modulos_map = $pdo->query("SELECT slug, id FROM modulos")->fetchAll(PDO::FETCH_KEY_PAIR);

    $count = 0;
    $stmt_insert = $pdo->prepare("INSERT INTO permisos (rol_id, modulo_id, acciones) VALUES (?, ?, ?)");

    foreach ($permisos_deseados as $slug => $acciones) {
        if (isset($modulos_map[$slug])) {
            $modulo_id = $modulos_map[$slug];
            $stmt_insert->execute([$rol_repartidor, $modulo_id, $acciones]);
            echo "<li>Permiso agregado: <b>$slug</b> ($acciones)</li>";
            $count++;
        } else {
            echo "<li style='color:orange'>⚠️ Módulo '$slug' no encontrado en DB, saltando.</li>";
        }
    }

    echo "<p style='color:green'>✅ ¡Listo! Se actualizaron $count permisos para Repartidores.</p>";

} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Error de base de datos: " . $e->getMessage() . "</p>";
}
?>