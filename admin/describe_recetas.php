<?php
require_once '../db/config.php';
$stmt = $pdo->query("DESCRIBE recetas");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Field'] . " (" . $row['Type'] . ")\n";
}
?>