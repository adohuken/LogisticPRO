<?php
/**
 * Database Migration: Workflow Implementation
 * Fase 1: Actualizar tablas para soportar flujo Recetas → Envíos
 */

require_once '../db/config.php';

header('Content-Type: text/html; charset=utf-8');

// Verificar que solo SuperAdmin o Admin pueda ejecutar
session_start();
if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], ['SuperAdmin', 'admin'])) {
    die('❌ Acceso denegado. Solo SuperAdmin o Admin pueden ejecutar migraciones.');
}

$results = [];

try {
    // 1. Actualizar tabla recetas
    $results[] = ['step' => 'Actualizar tabla recetas', 'status' => 'processing'];

    // Verificar si las columnas ya existen
    $check = $pdo->query("SHOW COLUMNS FROM recetas LIKE 'estado'")->fetch();

    if (!$check) {
        $pdo->exec("
            ALTER TABLE recetas 
            ADD COLUMN estado ENUM('pendiente', 'alistada', 'enviada', 'entregada') 
                DEFAULT 'pendiente' 
                AFTER cliente,
            ADD COLUMN fecha_alistamiento DATETIME NULL 
                AFTER estado,
            ADD COLUMN usuario_alistamiento INT NULL 
                AFTER fecha_alistamiento,
            ADD COLUMN observaciones_alistamiento TEXT NULL 
                AFTER usuario_alistamiento
        ");
        $results[count($results) - 1]['status'] = 'success';
        $results[count($results) - 1]['message'] = 'Columnas agregadas correctamente';
    } else {
        $results[count($results) - 1]['status'] = 'skipped';
        $results[count($results) - 1]['message'] = 'Columnas ya existen';
    }

    // 2. Actualizar tabla paquetes
    $results[] = ['step' => 'Actualizar tabla paquetes', 'status' => 'processing'];

    $check = $pdo->query("SHOW COLUMNS FROM paquetes LIKE 'receta_id'")->fetch();

    if (!$check) {
        $pdo->exec("
            ALTER TABLE paquetes
            ADD COLUMN receta_id INT NULL,
            ADD COLUMN fecha_retiro DATETIME NULL,
            ADD COLUMN usuario_retiro INT NULL
        ");
        $results[count($results) - 1]['status'] = 'success';
        $results[count($results) - 1]['message'] = 'Columnas agregadas correctamente';
    } else {
        $results[count($results) - 1]['status'] = 'skipped';
        $results[count($results) - 1]['message'] = 'Columnas ya existen';
    }

    // 3. Agregar Foreign Key
    $results[] = ['step' => 'Agregar Foreign Key receta_id', 'status' => 'processing'];

    // Verificar si FK ya existe
    $fk_check = $pdo->query("
        SELECT CONSTRAINT_NAME 
        FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
        WHERE TABLE_NAME = 'paquetes' 
        AND COLUMN_NAME = 'receta_id' 
        AND CONSTRAINT_NAME = 'fk_paquetes_receta'
    ")->fetch();

    if (!$fk_check) {
        $pdo->exec("
            ALTER TABLE paquetes
            ADD CONSTRAINT fk_paquetes_receta 
            FOREIGN KEY (receta_id) 
            REFERENCES recetas(id) 
            ON DELETE SET NULL
        ");
        $results[count($results) - 1]['status'] = 'success';
        $results[count($results) - 1]['message'] = 'Foreign Key creada';
    } else {
        $results[count($results) - 1]['status'] = 'skipped';
        $results[count($results) - 1]['message'] = 'Foreign Key ya existe';
    }

    // 4. Crear índices
    $results[] = ['step' => 'Crear índices de rendimiento', 'status' => 'processing'];

    try {
        $pdo->exec("CREATE INDEX idx_recetas_estado ON recetas(estado)");
        $idx_created = true;
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            $idx_created = false;
        } else {
            throw $e;
        }
    }

    try {
        $pdo->exec("CREATE INDEX idx_paquetes_receta ON paquetes(receta_id)");
        $idx_created2 = true;
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            $idx_created2 = false;
        } else {
            throw $e;
        }
    }

    if ($idx_created || $idx_created2) {
        $results[count($results) - 1]['status'] = 'success';
        $results[count($results) - 1]['message'] = 'Índices creados';
    } else {
        $results[count($results) - 1]['status'] = 'skipped';
        $results[count($results) - 1]['message'] = 'Índices ya existen';
    }

    // 5. Actualizar registros existentes
    $results[] = ['step' => 'Actualizar recetas existentes', 'status' => 'processing'];

    $stmt = $pdo->exec("UPDATE recetas SET estado = 'pendiente' WHERE estado IS NULL");
    $results[count($results) - 1]['status'] = 'success';
    $results[count($results) - 1]['message'] = "$stmt recetas actualizadas a estado 'pendiente'";

} catch (PDOException $e) {
    $results[count($results) - 1]['status'] = 'error';
    $results[count($results) - 1]['message'] = $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migración de Base de Datos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 0;
        }

        .migration-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            max-width: 800px;
            margin: 0 auto;
            padding: 40px;
        }

        .step-item {
            padding: 15px;
            border-left: 4px solid #e9ecef;
            margin-bottom: 15px;
            border-radius: 4px;
            background: #f8f9fa;
        }

        .step-item.success {
            border-left-color: #28a745;
            background: #d4edda;
        }

        .step-item.error {
            border-left-color: #dc3545;
            background: #f8d7da;
        }

        .step-item.skipped {
            border-left-color: #ffc107;
            background: #fff3cd;
        }

        .step-item.processing {
            border-left-color: #007bff;
            background: #d1ecf1;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="migration-card">
            <div class="text-center mb-4">
                <i class="bi bi-database-gear" style="font-size: 3rem; color: #667eea;"></i>
                <h2 class="mt-3">🔄 Migración de Base de Datos</h2>
                <p class="text-muted">Actualización del esquema para Workflow Recetas → Envíos</p>
            </div>

            <hr class="my-4">

            <div class="migration-steps">
                <?php foreach ($results as $result): ?>
                    <div class="step-item <?php echo $result['status']; ?>">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <strong>
                                    <?php echo $result['step']; ?>
                                </strong>
                                <?php if (isset($result['message'])): ?>
                                    <div class="small text-muted mt-1">
                                        <?php echo $result['message']; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div>
                                <?php if ($result['status'] === 'success'): ?>
                                    <i class="bi bi-check-circle-fill text-success" style="font-size: 1.5rem;"></i>
                                <?php elseif ($result['status'] === 'error'): ?>
                                    <i class="bi bi-x-circle-fill text-danger" style="font-size: 1.5rem;"></i>
                                <?php elseif ($result['status'] === 'skipped'): ?>
                                    <i class="bi bi-dash-circle-fill text-warning" style="font-size: 1.5rem;"></i>
                                <?php else: ?>
                                    <i class="bi bi-arrow-repeat text-primary" style="font-size: 1.5rem;"></i>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <hr class="my-4">

            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>
                <strong>Próximos pasos:</strong> La base de datos está lista. Ahora se procederá a actualizar los
                módulos de la aplicación.
            </div>

            <div class="text-center mt-4">
                <a href="recetas.php" class="btn btn-primary">
                    <i class="bi bi-arrow-left me-2"></i>Volver a Recetas
                </a>
            </div>
        </div>
    </div>
</body>

</html>