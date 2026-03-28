<?php
require_once '../db/config.php';

$modulos = $pdo->query("SELECT * FROM modulos ORDER BY orden ASC")->fetchAll(PDO::FETCH_ASSOC);

echo "Count: " . count($modulos) . "\n";
if (!empty($modulos)) {
    $keys = array_keys($modulos[0]);
    echo "Keys del primer modulo:\n";
    foreach ($keys as $k) {
        echo "- '" . $k . "' (len: " . strlen($k) . ", hex: " . bin2hex($k) . ")\n";
    }
}
