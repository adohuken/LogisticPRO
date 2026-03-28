<?php
require_once '../db/config.php';

echo "<h1>Force Update Paquetes</h1>";

try {
    // 1. Check Schema again
    $stmt = $pdo->query("DESCRIBE paquetes");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $c) {
        if ($c['Field'] === 'estado') {
            echo "<h3>Current ENUM: " . $c['Type'] . "</h3>";
        }
    }

    // 2. Force Update
    $ids = [18, 19, 20];
    foreach ($ids as $id) {
        $stmt = $pdo->prepare("UPDATE paquetes SET estado = 'asignado' WHERE id = ?");
        $stmt->execute([$id]);
        echo "Updated ID $id. Row Count: " . $stmt->rowCount() . "<br>";
    }

    // 3. Verify
    $stmt = $pdo->query("SELECT id, estado FROM paquetes WHERE id IN (18, 19, 20)");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>";
    print_r($rows);
    echo "</pre>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>