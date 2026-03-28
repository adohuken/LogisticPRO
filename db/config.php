<?php
// db/config.php

// 1. Detección Inteligente del Entorno
$is_local = false;

// Caso A: Ejecución por consola (CLI)
if (php_sapi_name() === 'cli') {
    $is_local = true;
}
// Caso B: Servidor Local (XAMPP/WAMP o IP local)
elseif (
    isset($_SERVER['HTTP_HOST']) && (
        $_SERVER['HTTP_HOST'] === 'localhost' ||
        $_SERVER['HTTP_HOST'] === '127.0.0.1' ||
        strpos($_SERVER['HTTP_HOST'], '192.168.') === 0
    )
) {
    $is_local = true;
}

if ($is_local) {
    // --- ENTORNO LOCAL ---
    $host = 'localhost';
    $db_name = 'logisticpro_db';
    $username = 'root';
    $password = '';
} else {
    // --- ENTORNO ONLINE (InfinityFree) ---
    $host = 'sql302.infinityfree.com';
    $username = 'if0_40971426';
    $password = '6Zv6RQv7nKotKX';

    // NOTA: Verifica el nombre completo en tu panel. 
    // NOMBRE CORRECTO SEGÚN CAPTURA:
    $db_name = 'if0_40971426_logisticpro_db';
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC); // Modo array asociativo por defecto

} catch (PDOException $e) {
    // Mensaje de error personalizado según entorno
    if ($is_local) {
        die("<div style='background:#f8d7da;color:#721c24;padding:20px;border:1px solid #f5c6cb;border-radius:5px;font-family:sans-serif;'>
                <h3>⚠️ Error de Conexión Local</h3>
                <p>" . $e->getMessage() . "</p>
             </div>");
    } else {
        die("<div style='background:#fff3cd;color:#856404;padding:20px;border:1px solid #ffeeba;border-radius:5px;font-family:sans-serif;'>
                <h3>⚠️ Error de Base de Datos (Online)</h3>
                <p><strong>Detalle del error:</strong> " . $e->getMessage() . "</p>
                <hr>
                <p>Verifique usuario, contraseña y <strong>NOMBRE DE LA BASE DE DATOS</strong> en <code>db/config.php</code>.</p>
             </div>");
    }
}
?>