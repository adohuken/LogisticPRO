<?php
require_once 'config.php';

echo "<h2>Running Professional Features Migration...</h2>";

try {
    // Add foto_entrega column
    $pdo->exec("ALTER TABLE historial_seguimiento ADD COLUMN foto_entrega VARCHAR(255) DEFAULT NULL AFTER longitud");
    echo "<p>✓ Added foto_entrega column to historial_seguimiento</p>";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "<p>⚠ foto_entrega column already exists</p>";
    } else {
        echo "<p>✗ Error adding foto_entrega: " . $e->getMessage() . "</p>";
    }
}

try {
    // Add email_destinatario column
    $pdo->exec("ALTER TABLE paquetes ADD COLUMN email_destinatario VARCHAR(255) DEFAULT NULL AFTER destinatario_nombre");
    echo "<p>✓ Added email_destinatario column to paquetes</p>";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "<p>⚠ email_destinatario column already exists</p>";
    } else {
        echo "<p>✗ Error adding email_destinatario: " . $e->getMessage() . "</p>";
    }
}

echo "<h3>Migration completed!</h3>";
echo "<p><a href='../admin/dashboard.php'>Back to Dashboard</a></p>";
?>