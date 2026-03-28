<?php
require_once 'db/config.php';

try {
    echo "<h1>Debug Candidates</h1>";

    // 1. Check Recetas Alistadas (Raw)
    $stmt = $pdo->query("SELECT id, codigo_factura, estado FROM recetas WHERE estado = 'alistado'");
    $recetas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<h2>Recetas 'alistado' (" . count($recetas) . ")</h2>";
    echo "<pre>";
    print_r($recetas);
    echo "</pre>";

    if (!empty($recetas)) {
        $ids = array_column($recetas, 'id');
        $in = implode(',', $ids);
        // 2. Check Linked Packages
        $stmt_p = $pdo->query("SELECT id, receta_id, tracking_id, estado FROM paquetes WHERE receta_id IN ($in)");
        $paquetes = $stmt_p->fetchAll(PDO::FETCH_ASSOC);
        echo "<h2>Paquetes linkeados a estas recetas</h2>";
        echo "<pre>";
        print_r($paquetes);
        echo "</pre>";
    }

    // 3. Run the Actual Candidate Query
    $sql = "
    SELECT r.id as receta_id, r.codigo_factura, r.cliente, r.fecha_creacion, r.estado as estado_receta,
           p.id as paquete_id, p.tracking_id, p.estado as estado_paquete
    FROM recetas r 
    LEFT JOIN paquetes p ON p.receta_id = r.id 
    WHERE r.estado IN ('alistado', 'asignado') 
    AND (p.estado IS NULL OR p.estado = 'pendiente' OR p.estado = 'asignado')
    ORDER BY r.fecha_creacion DESC 
    LIMIT 300
    ";

    $stmt_c = $pdo->query($sql);
    $candidates = $stmt_c->fetchAll(PDO::FETCH_ASSOC);

    echo "<h2>Query Result (" . count($candidates) . ")</h2>";
    echo "<pre>";
    print_r($candidates);
    echo "</pre>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>