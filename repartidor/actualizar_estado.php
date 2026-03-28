<?php
/**
 * Actualizar Estado (API Endpoint)
 * 
 * Este archivo actúa como un endpoint de API para actualizar el estado de los paquetes
 * desde la interfaz del repartidor.
 * 
 * Funcionalidades principales:
 * - Recepción de datos JSON (ID paquete, nuevo estado, coordenadas, notas).
 * - Procesamiento y guardado de evidencias (foto y firma en Base64).
 * - Actualización transaccional del estado del paquete en la base de datos.
 * - Registro detallado en el historial de seguimiento (`historial_seguimiento`).
 * - Validación de permisos de sesión (solo repartidores).
 */
session_start();
require_once '../db/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'repartidor') {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    $paquete_id = $input['paquete_id'] ?? null;
    $nuevo_estado = $input['estado'] ?? null;
    $lat = $input['lat'] ?? 0;
    $lon = $input['lon'] ?? 0;
    $notas = $input['notas'] ?? '';
    $foto_base64 = $input['foto'] ?? null;
    $firma_base64 = $input['firma'] ?? null;

    if (empty($paquete_id) || empty($nuevo_estado)) {
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Obtener estado anterior
        $stmt = $pdo->prepare("SELECT estado FROM paquetes WHERE id = ?");
        $stmt->execute([$paquete_id]);
        $estado_anterior = $stmt->fetchColumn();

        // Procesar imágenes
        $foto_path = null;
        $firma_path = null;
        $upload_dir = '../uploads/entregas/';

        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        if ($foto_base64) {
            $foto_parts = explode(',', $foto_base64);
            if (count($foto_parts) == 2) {
                $foto_data = base64_decode($foto_parts[1]);
                $foto_filename = 'foto_' . $paquete_id . '_' . time() . '.jpg';
                if (file_put_contents($upload_dir . $foto_filename, $foto_data) === false) {
                    throw new Exception('No se pudo guardar la foto de evidencia.');
                }
                $foto_path = 'uploads/entregas/' . $foto_filename;
            }
        }

        if ($firma_base64) {
            $firma_parts = explode(',', $firma_base64);
            if (count($firma_parts) == 2) {
                $firma_data = base64_decode($firma_parts[1]);
                $firma_filename = 'firma_' . $paquete_id . '_' . time() . '.png';
                if (file_put_contents($upload_dir . $firma_filename, $firma_data) === false) {
                    throw new Exception('No se pudo guardar la firma digital.');
                }
                $firma_path = 'uploads/entregas/' . $firma_filename;
            }
        }

        // Actualizar paquete
        $stmt = $pdo->prepare("UPDATE paquetes SET estado = ? WHERE id = ? AND repartidor_id = ?");
        $result = $stmt->execute([$nuevo_estado, $paquete_id, $_SESSION['user_id']]);

        if ($stmt->rowCount() === 0) {
            // Verificar si ya estaba en ese estado para no lanzar error
            if ($estado_anterior !== $nuevo_estado) {
                throw new Exception('No se pudo actualizar el paquete o no pertenece al repartidor');
            }
        }

        // Insertar historial completo
        $sql = "INSERT INTO historial_seguimiento 
                (paquete_id, estado_anterior, estado_nuevo, latitud, longitud, comentario, foto_entrega, firma_entrega, notas_entrega) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $paquete_id,
            $estado_anterior,
            $nuevo_estado,
            $lat,
            $lon,
            $notas, // comentario (legacy)
            $foto_path,
            $firma_path,
            $notas // notas_entrega (new)
        ]);

        if ($nuevo_estado === 'entregado') {
            $stmt_receta = $pdo->prepare("UPDATE recetas SET estado = 'entregado' WHERE id = (SELECT receta_id FROM paquetes WHERE id = ?)");
            $stmt_receta->execute([$paquete_id]);
        }

        // Registrar en historial_paquetes (Tabla Nueva)
        require_once '../admin/includes/functions.php';
        registrar_historial_paquete($paquete_id, $nuevo_estado, $estado_anterior, json_encode([
            'notas' => $notas,
            'lat' => $lat,
            'lon' => $lon
        ]));

        $pdo->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>