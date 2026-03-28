<?php
/**
 * Funciones de Ayuda y Gestión de Permisos
 */

require_once __DIR__ . '/../../db/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verifica si el usuario actual tiene permiso para una acción en un módulo específico.
 *
 * @param string $modulo_slug El slug del módulo (ej: 'paquetes', 'usuarios')
 * @param string $accion La acción a verificar (ej: 'ver', 'crear', 'editar', 'eliminar')
 * @return bool True si tiene permiso, False si no.
 */
function check_permission($modulo_slug, $accion = 'ver')
{
    global $pdo;

    // Si es admin (rol string 'admin'), tiene acceso total
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        return true;
    }

    if (!isset($_SESSION['user_role_id'])) {
        return false;
    }

    $rol_id = $_SESSION['user_role_id'];

    // Consultar permisos
    // Usamos prepared statements para seguridad
    $stmt = $pdo->prepare("
        SELECT p.acciones 
        FROM permisos p
        JOIN modulos m ON p.modulo_id = m.id
        WHERE p.rol_id = ? AND m.slug = ?
    ");
    $stmt->execute([$rol_id, $modulo_slug]);
    $permiso = $stmt->fetchColumn();

    if (!$permiso) {
        return false;
    }

    // Verificar si la acción está en la lista de acciones permitidas
    $acciones_permitidas = explode(',', $permiso);
    return in_array($accion, $acciones_permitidas);
}

/**
 * Obtiene todos los módulos a los que tiene acceso el usuario actual (para el navbar).
 *
 * @return array Lista de módulos permitidos.
 */
function get_allowed_modules()
{
    global $pdo;

    // Admin tiene acceso a todo
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        $stmt = $pdo->query("SELECT * FROM modulos ORDER BY orden ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Para otros roles, consultar permisos usando user_role_id
    if (isset($_SESSION['user_role_id'])) {
        $rol_id = $_SESSION['user_role_id'];
    } else {
        return [];
    }

    // Consulta JOIN para obtener solo módulos permitidos con permiso 'ver'
    $sql = "SELECT m.* 
            FROM modulos m
            JOIN permisos p ON m.id = p.modulo_id
            WHERE p.rol_id = ? AND p.acciones LIKE '%ver%'
            ORDER BY m.orden ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$rol_id]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Exige permiso para ver una página. Si no tiene, redirige o detiene.
 * 
 * @param string $modulo_slug
 * @param string $accion
 */
function require_permission($modulo_slug, $accion = 'ver')
{
    if (!check_permission($modulo_slug, $accion)) {
        // Si es una petición AJAX, devolver JSON
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'No autorizado']);
            exit;
        }

        // Si no, mostrar error y detener
        die("<h1>Acceso Denegado</h1><p>No tienes permiso para acceder a este módulo.</p><a href='dashboard.php'>Volver al Dashboard</a>");
    }
}

/**
 * Registra un cambio en el historial de paquetes.
 *
 * @param int $paquete_id
 * @param string $nuevo_estado
 * @param string|null $estado_anterior (Opcional)
 * @param string|null $detalles JSON o texto libre
 */
function registrar_historial_paquete($paquete_id, $nuevo_estado, $estado_anterior = null, $detalles = null)
{
    global $pdo;

    if (!$paquete_id)
        return;

    $usuario_id = $_SESSION['user_id'] ?? null;

    try {
        $stmt = $pdo->prepare("
            INSERT INTO historial_paquetes (paquete_id, estado_anterior, nuevo_estado, usuario_id, fecha_cambio, detalles)
            VALUES (?, ?, ?, ?, NOW(), ?)
        ");
        $stmt->execute([$paquete_id, $estado_anterior, $nuevo_estado, $usuario_id, $detalles]);
    } catch (Exception $e) {
        // Silently fail logging to not disrupt main flow
        error_log("Error registrando historial paquete $paquete_id: " . $e->getMessage());
    }
}
?>