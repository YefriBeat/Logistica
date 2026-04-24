<?php
/**
 * includes/sidebar.php — Sidebar de navegación compartida.
 *
 * Antes de incluir, define la página activa:
 *   $activePage = 'dashboard'; // dashboard, clientes, paquetes, rutas,
 *                              // optimizacion, flota, arbol, simulacion
 *
 * Usa rutas absolutas (desde raíz web) para funcionar en cualquier carpeta.
 */
$activePage = $activePage ?? '';
$userEmail  = htmlspecialchars($_SESSION['usuario_email'] ?? 'admin@logistica.com', ENT_QUOTES, 'UTF-8');
$userName   = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Administrador', ENT_QUOTES, 'UTF-8');
$inicial    = strtoupper(substr($userEmail, 0, 1));

function sideNavItem(string $href, string $icon, string $label, string $key, string $current): string {
    $active = ($key === $current);
    $cls  = $active
        ? 'flex items-center gap-3 px-4 py-3 text-[#1B3A57] font-bold bg-[#d9f2ff] rounded-lg text-sm'
        : 'flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium';
    $fill = $active ? "font-variation-settings:'FILL' 1;" : '';
    return '<a class="' . $cls . '" href="' . $href . '">'
         . '<span class="material-symbols-outlined" style="' . $fill . '">' . $icon . '</span>'
         . $label . '</a>';
}
?>
<aside class="fixed left-0 top-0 h-screen w-64 bg-slate-50 flex flex-col p-4 z-50 shadow-sm border-r border-slate-100">
    <!-- Logo -->
    <div class="mb-8 px-4 pt-2">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[#1B3A57]" style="font-variation-settings:'FILL' 1;">local_shipping</span>
            <h1 class="text-xl font-bold text-[#1B3A57]">Logistica Sureste</h1>
        </div>
        <p class="text-xs font-medium text-slate-400 tracking-wider mt-1 ml-7">Panel de Control</p>
    </div>

    <!-- Navegación -->
    <nav class="flex-1 space-y-1 overflow-y-auto no-scrollbar">
        <p class="text-[10px] font-bold uppercase text-slate-400 tracking-widest px-4 mb-2">Principal</p>
        <?php echo sideNavItem('/pages/dashboard.php',                'dashboard',         'Dashboard',             'dashboard',    $activePage); ?>
        <?php echo sideNavItem('/views/clientes/index.php',    'group',              'Clientes',              'clientes',     $activePage); ?>
        <?php echo sideNavItem('/views/paquetes/index_consolidated.php',    'package_2',          'Paquetes',              'paquetes',     $activePage); ?>
        <?php echo sideNavItem('/views/rutas/index.php',       'route',              'Asignación de Rutas',   'rutas',        $activePage); ?>
        <?php echo sideNavItem('/views/monitoreo/index.php',   'local_shipping',     'Monitoreo de Flota',    'monitoreo',    $activePage); ?>

        <p class="text-[10px] font-bold uppercase text-slate-400 tracking-widest px-4 mb-2 mt-4">Investigación de Operaciones</p>
        <?php echo sideNavItem('/views/io/flota.php',          'local_shipping',     'Flota & Ruta Crítica',  'flota',        $activePage); ?>
        <?php echo sideNavItem('/views/io/arbol.php',          'account_tree',       'Árbol de Decisión',     'arbol',        $activePage); ?>
        <?php echo sideNavItem('/views/io/redes.php',          'hub',                'Análisis de Redes',     'redes',        $activePage); ?>
    </nav>

    <!-- Usuario -->
    <div class="mt-4 p-4 bg-surface-container rounded-xl border border-outline-variant/10">
        <div class="flex items-center gap-3 mb-3">
            <div class="h-9 w-9 rounded-full bg-primary flex items-center justify-center text-white font-bold text-sm flex-shrink-0">
                <?php echo $inicial; ?>
            </div>
            <div class="overflow-hidden">
                <p class="text-sm font-bold text-on-surface truncate"><?php echo $userName; ?></p>
                <p class="text-xs text-on-surface-variant">Administrador</p>
            </div>
        </div>
        <a href="/actions/auth.php?accion=logout"
           class="block text-center w-full py-2 bg-white rounded-lg text-xs font-bold text-primary shadow-sm hover:bg-primary-container transition-colors">
            Cerrar Sesión
        </a>
    </div>
</aside>
<!-- Global toast container + script (available in all pages via sidebar include) -->
<div id="toast-container" class="fixed top-4 right-4 z-[9999] flex flex-col gap-2" aria-live="polite"></div>
<script src="/assets/js/toast.js"></script>
