<?php
require_once __DIR__ . '/functions.php';

// Ensure $modulos is available
if (!isset($modulos)) {
    $modulos = get_allowed_modules();
}

/**
 * Helper to determine the relative path from the current script to the target module content.
 * Assumes standard structure:
 * /admin
 * /bodega
 * /repartidor
 * 
 * Target example: 'admin/paquetes.php'
 */
if (!function_exists('resolve_url')) {
    function resolve_url($target_path_from_root)
    {
        // Get current directory name (e.g., 'admin', 'bodega')
        $current_dir = basename(dirname($_SERVER['PHP_SELF']));

        // If we are in the root or unknown, assume standard linking
        // But usually we are in /admin, /bodega, or /repartidor.
        // If target starts with the same dir, it's local.

        $target_parts = explode('/', $target_path_from_root);
        $target_dir = $target_parts[0]; // 'admin', 'bodega', etc.

        if ($current_dir === $target_dir) {
            // Same directory, just return the filename
            return basename($target_path_from_root);
        } else {
            // Different directory. Go up one level (../) then into target.
            // Assuming depth 1 (e.g. /admin/script.php)
            // If we are deeper, this might need adjustment, but for this project structure it seems standard.
            return '../' . $target_path_from_root;
        }
    }
}

// 2. URL Mapping Definition (Source of Truth)
// Maps slug => path relative to project root
if (!function_exists('get_module_root_path')) {
    function get_module_root_path($slug)
    {
        switch ($slug) {
            // Admin Modules
            case 'dashboard':
                // Role-aware Dashboard Redirect
                $role = $_SESSION['user_role'] ?? 'admin';
                if ($role === 'bodega')
                    return 'bodega/dashboard.php';
                if ($role === 'repartidor')
                    return 'repartidor/dashboard.php';
                return 'admin/dashboard.php';
            case 'paquetes':
                return 'admin/paquetes.php';
            case 'recetas':
                return 'admin/recetas.php';
            case 'despacho':
                $role = $_SESSION['user_role'] ?? 'admin';
                if ($role === 'repartidor')
                    return 'repartidor/despacho.php';
                if ($role === 'bodega' || $role === 'logistica')
                    return 'bodega/despacho.php';
                return 'admin/despacho.php';
            case 'rutas':
                return 'admin/ver_ruta.php';
            case 'usuarios':
                return 'admin/usuarios.php';
            case 'configuracion':
                return 'admin/configuracion.php';
            case 'etiquetas':
                return 'admin/generar_etiqueta.php';
            case 'ver-ruta':
                return 'admin/ver_ruta.php';
            case 'optimizar':
                return 'admin/optimizar_ruta.php';
            case 'ordenar-menu':
                return 'admin/ordenar_menu.php';

            // Bodega Modules
            case 'bodega':
                return 'bodega/dashboard.php';
            case 'inventario':
                return 'bodega/inventario.php';
            case 'ingreso':
                return 'bodega/ingreso.php';
            case 'alistamiento':
                return 'bodega/alistamiento.php';
            case 'preparacion-paquetes':
                return 'admin/asignacion_paquetes.php';
            case 'historial-alistamiento':
                return 'bodega/historial_alistamiento.php';

            // Repartidor Modules
            case 'entregas':
                return 'repartidor/entregas.php';
            case 'historial':
                return 'repartidor/historial.php';
            case 'mi-ruta':
                return 'repartidor/ruta.php';

            default:
                // Fallback: try to guess it's an admin file
                return 'admin/' . $slug . '.php';
        }
    }
}

// 3. Define Menu Structure
// Consolidated structure for all users. Visibility is filtered by permissions ($modulos).
$menu_structure = [
    'PRINCIPAL' => ['dashboard'], // 'bodega' removed from here
    'OPERACIONES' => [
        'paquetes',
        'recetas',
        'alistamiento', // This stays in Bodega context usually? Or maybe Admin sees it too.
        'preparacion-paquetes', // Moved to Admin/Logistics logic
        'historial-alistamiento', // Added as requested
        'despacho',
        'rutas',
        'optimizar',
        'entregas',
        'mi-ruta',
        // 'historial' removed from here as requested
    ],
    'ADMINISTRACIÓN' => ['usuarios', 'bodega', 'inventario'], // 'bodega' moved back
    'SISTEMA' => ['configuracion', 'etiquetas', 'ordenar-menu']
];

?>

<!-- DESKTOP SIDEBAR :: PURPLE HORIZON STYLE -->
<aside class="admin-sidebar d-none d-lg-flex flex-column">

    <!-- Brand -->
    <div class="brand-section w-100 mb-4 text-center">
        <?php $dashboard_url = resolve_url('admin/dashboard.php'); // Default home ?>
        <a href="<?php echo $dashboard_url; ?>" class="text-decoration-none zoom-hover-link" style="display: block;">
            <div class="d-flex flex-column align-items-center justify-content-center">
                <!-- Logo -->
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="white"
                    class="mb-2 opacity-75">
                    <path
                        d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9l1.96 2.5H17V9.5h2.5zm-1.5 9c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z" />
                </svg>
                <div class="d-flex align-items-center justify-content-center gap-2">
                    <span class="text-white fw-bold fs-4" style="letter-spacing: -0.5px;">Logistic</span>
                    <span class="bg-white text-primary fw-bold px-2 py-1 rounded-2 fs-6">PRO</span>
                </div>
            </div>
        </a>
    </div>

    <!-- Navigation Menu -->
    <div class="flex-grow-1 overflow-auto w-100 custom-scrollbar px-1">
        <style>
            /* Collapsible Menu Styles */
            .nav-link.collapsed .chevron-icon {
                transform: rotate(0deg);
                transition: transform 0.2s;
            }

            .nav-link:not(.collapsed) .chevron-icon {
                transform: rotate(90deg);
                transition: transform 0.2s;
            }

            .sub-menu-container {
                background: rgba(255, 255, 255, 0.03);
                border-radius: 8px;
                margin-top: 2px;
            }

            .sub-nav-link {
                padding-left: 2.5rem !important;
                font-size: 0.9rem;
            }

            .nav-category-header {
                font-weight: 600 !important;
                color: rgba(255, 255, 255, 0.8) !important;
                letter-spacing: 0.5px;
            }

            .nav-category-header:hover {
                color: white !important;
                background-color: rgba(255, 255, 255, 0.1);
            }
        </style>
        <ul class="nav flex-column gap-1">
            <?php
            // 1. Index allowed modules
            $allowed_modules_map = [];
            foreach ($modulos as $m) {
                $allowed_modules_map[$m['slug']] = $m;
            }

            // 4. Render Menu
            foreach ($menu_structure as $category_name => $slugs) {
                // Filter Visible
                $visible_slugs = array_filter($slugs, function ($slug) use ($allowed_modules_map) {
                    return isset($allowed_modules_map[$slug]);
                });

                if (empty($visible_slugs))
                    continue;

                // SPECIAL CASE: Principal items (Render flat)
                if ($category_name === 'PRINCIPAL') {
                    foreach ($visible_slugs as $slug) {
                        $modulo = $allowed_modules_map[$slug];
                        $root_path = get_module_root_path($slug);
                        $url = resolve_url($root_path);
                        $active = (basename($_SERVER['PHP_SELF']) == basename($root_path)) ? 'active' : '';
                        ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active; ?>" href="<?php echo $url; ?>">
                                <i class="<?php echo htmlspecialchars($modulo['icono'] ?? 'bi-box'); ?>"></i>
                                <span><?php echo htmlspecialchars($modulo['nombre']); ?></span>
                            </a>
                        </li>
                        <?php
                    }
                    continue;
                }

                // ACCORDION CATEGORIES
                $is_category_open = false;
                foreach ($visible_slugs as $slug) {
                    $root_path = get_module_root_path($slug);
                    if (basename($_SERVER['PHP_SELF']) == basename($root_path)) {
                        $is_category_open = true;
                        break;
                    }
                }

                // Force Expand "OPERACIONES" for operational roles
                if ($category_name === 'OPERACIONES' && isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['repartidor', 'bodega', 'logistica'])) {
                    $is_category_open = true;
                }

                $collapse_id = 'menu-' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $category_name));
                ?>

                <li class="nav-item">
                    <a class="nav-link nav-category-header d-flex justify-content-between align-items-center <?php echo $is_category_open ? '' : 'collapsed'; ?>"
                        href="#<?php echo $collapse_id; ?>" data-bs-toggle="collapse"
                        aria-expanded="<?php echo $is_category_open ? 'true' : 'false'; ?>">
                        <span><?php echo htmlspecialchars($category_name); ?></span>
                        <i class="bi bi-chevron-right chevron-icon small" style="font-size: 0.75rem;"></i>
                    </a>
                    <div class="collapse <?php echo $is_category_open ? 'show' : ''; ?>" id="<?php echo $collapse_id; ?>">
                        <ul class="nav flex-column sub-menu-container">
                            <?php foreach ($visible_slugs as $slug):
                                $modulo = $allowed_modules_map[$slug];
                                $root_path = get_module_root_path($slug);
                                $url = resolve_url($root_path);
                                $active = (basename($_SERVER['PHP_SELF']) == basename($root_path)) ? 'active' : '';
                                ?>
                                <li class="nav-item">
                                    <a class="nav-link sub-nav-link <?php echo $active; ?>" href="<?php echo $url; ?>">
                                        <i
                                            class="<?php echo htmlspecialchars($modulo['icono'] ?? 'bi-circle'); ?> opacity-75 small me-2"></i>
                                        <span><?php echo htmlspecialchars($modulo['nombre']); ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </li>
                <?php
            }
            ?>
        </ul>
    </div>

    <!-- Sidebar Footer / User Profile -->
    <div class="sidebar-footer w-100 mt-3">
        <div class="user-avatar-placeholder">
            <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?>
        </div>
        <div class="d-flex flex-column" style="min-width: 0;">
            <div class="text-white fw-bold lh-sm mb-1" style="font-size: 0.95rem;">
                <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Usuario'); ?>
            </div>
            <div class="d-flex gap-3 align-items-center">
                <a href="<?php echo resolve_url('logout.php'); // Assuming logout is in root? No, usually in admin or similar. Let's assume ../logout.php relative to admin. But wait, where is logout? ?>"
                    class="text-white text-decoration-none small opacity-75 hover-opacity-100 d-inline-flex align-items-center gap-1"
                    style="font-size: 0.85rem;"
                    onclick="event.preventDefault(); window.location.href='<?php echo resolve_url('logout.php'); ?>';">
                    <!-- Fix logout path safely -->
                    <!-- Actually logout.php is usually in root? Let's check previously used files. '../logout.php' from admin suggests it is in root. -->
                    <?php
                    // Quick fix for logout path:
                    // If we are in admin, ../logout.php -> root/logout.php
                    // If we are in bodega, ../logout.php -> root/logout.php
                    // So ../logout.php is safe if depth is 1.
                    ?>
                    <i class="bi bi-box-arrow-right"></i> Salir
                </a>
                <button class="btn btn-link p-0 text-white opacity-75 hover-opacity-100 theme-toggle"
                    title="Cambiar Tema">
                    <i class="bi bi-moon-stars-fill"></i>
                </button>
            </div>
        </div>
    </div>
</aside>

<!-- MOBILE HEADER -->
<nav class="navbar fixed-top d-lg-none bg-white shadow-sm px-3">
    <div class="d-flex align-items-center">
        <button class="btn btn-link text-primary p-0 me-3" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu">
            <i class="bi bi-list fs-1"></i>
        </button>
        <span class="fw-bold text-primary fs-4">LogisticPRO</span>
    </div>
</nav>

<!-- MOBILE MENU OFFCANVAS -->
<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileMenu"
    style="background: var(--brand-gradient); color: white;">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title fw-bold">Menú</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <ul class="nav flex-column gap-2">
            <?php foreach ($modulos as $modulo):
                $slug = $modulo['slug'] ?? '';
                if (!$slug)
                    continue;
                $root_path = get_module_root_path($slug);
                $url = resolve_url($root_path);
                ?>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?php echo $url; ?>">
                        <i class="<?php echo htmlspecialchars($modulo['icono'] ?? 'bi-box'); ?> me-2"></i>
                        <?php echo htmlspecialchars($modulo['nombre']); ?>
                    </a>
                </li>
            <?php endforeach; ?>
            <li class="nav-item mt-4 pt-4 border-top border-white-50">
                <a href="../logout.php" class="nav-link text-white">
                    <i class="bi bi-box-arrow-right me-2"></i> Cerrar Sesión
                </a>
            </li>
        </ul>
    </div>
</div>