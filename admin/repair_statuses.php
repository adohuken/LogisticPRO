<?php
require_once '../db/config.php';

try {
    echo "Starting repair...\n";

    // Explicitly update REC-0009 to check connectivity
    $stmt = $pdo->prepare("UPDATE recetas SET estado = 'en_ruta' WHERE codigo_factura = 'REC-0009'");
    $stmt->execute();
    echo "Rows updated for REC-0009: " . $stmt->rowCount() . "\n";

    // Verify immediately
    $stmt_check = $pdo->query("SELECT estado FROM recetas WHERE codigo_factura = 'REC-0009'");
    $state = $stmt_check->fetchColumn();
    echo "REC-0009 Status NOW: [$state]\n";

    // Run the general loop again
    $stmt = $pdo->query("SELECT id FROM recetas WHERE estado = '' OR estado IS NULL");
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($ids as $rid) {
        $stmt_pkg = $pdo->prepare("SELECT estado FROM paquetes WHERE receta_id = ?");
        $stmt_pkg->execute([$rid]);
        $pkg_k = $stmt_pkg->fetchAll(PDO::FETCH_COLUMN);

        $new_status = 'pendiente';
        if (in_array('en_ruta', $pkg_k))
            $new_status = 'en_ruta';
        elseif (in_array('entregado', $pkg_k))
            $new_status = 'entregado';
        elseif (in_array('asignado', $pkg_k))
            $new_status = 'asignado';

        $pdo->prepare("UPDATE recetas SET estado = ? WHERE id = ?")->execute([$new_status, $rid]);
        echo "Updated ID $rid -> $new_status\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>