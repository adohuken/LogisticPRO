<?php
require_once '../db/config.php';

// Agregar campo usuario_creacion a la tabla recetas
try {
    echo "Agregando campo usuario_creacion...\n";

    $pdo->exec("
        ALTER TABLE recetas 
        ADD COLUMN usuario_creacion INT(11) NULL AFTER cliente,
        ADD FOREIGN KEY (usuario_creacion) REFERENCES usuarios(id) ON DELETE SET NULL
    ");

    echo "✅ Campo agregado exitosamente\n";

    // Verificar
    $stmt = $pdo->query("DESCRIBE recetas");
    echo "\nEstructura actualizada:\n";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "  - {$row['Field']} ({$row['Type']})\n";
    }

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>