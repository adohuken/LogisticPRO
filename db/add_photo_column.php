<?php
require_once 'config.php';

try {
    echo "Agregando columna foto_entrega a historial_seguimiento...\n";

    // Check if column exists first to avoid error
    $stmt = $pdo->query("SHOW COLUMNS FROM historial_seguimiento LIKE 'foto_entrega'");
    if ($stmt->fetch()) {
        echo "La columna ya existe.\n";
    } else {
        $pdo->exec("ALTER TABLE historial_seguimiento ADD COLUMN foto_entrega VARCHAR(255) AFTER longitud");
        echo "Columna agregada exitosamente.\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>