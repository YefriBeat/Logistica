<?php
// Garantizar que la variable exista aunque el archivo no la defina
$activePage = $activePage ?? 'dashboard';

// Definición del menú. IMPORTANTE: Los IDs deben coincidir con la variable $activePage de cada vista.
$menuItems = [
    ['id' => 'dashboard', 'url' => '/pages/dashboard.php', 'icon' => 'grid_view', 'text' => 'Dashboard', 'section' => 'PRINCIPAL'],
    ['id' => 'clientes', 'url' => '/views/clientes/index.php', 'icon' => 'group', 'text' => 'Clientes', 'section' => ''],
    ['id' => 'paquetes', 'url' => '/views/paquetes/index_consolidated.php', 'icon' => 'package_2', 'text' => 'Paquetes', 'section' => ''],
    ['id' => 'rutas', 'url' => '/views/rutas/index.php', 'icon' => 'route', 'text' => 'Asignación de Rutas', 'section' => ''],
    ['id' => 'monitoreo', 'url' => '/views/monitoreo/index.php', 'icon' => 'local_shipping', 'text' => 'Monitoreo de Flota', 'section' => ''],
    ['id' => 'redes', 'url' => '/views/io/redes.php', 'icon' => 'hub', 'text' => 'Redes de Distribución', 'section' => ''],
    ['id' => 'ruta_critica', 'url' => '/pages/ruta_critica.php', 'icon' => 'alt_route', 'text' => 'Ruta Crítica', 'section' => ''],
    ['id' => 'arbol', 'url' => '/views/io/arbol.php', 'icon' => 'account_tree', 'text' => 'Árbol de Decisión', 'section' => ''],
];
?>

<aside id="main-sidebar" class="w-64 bg-[#f8fafc] border-r border-[#e2e8f0] h-screen fixed left-0 top-0 flex flex-col justify-between z-50">
    <div class="p-6 flex items-center gap-3">
        <span class="material-symbols-outlined text-[#0a3747] text-3xl" style="font-variation-settings:'FILL' 1;">local_shipping</span>
        <div>
            <h2 class="text-xl font-black text-[#0a3747] leading-tight">Logistica<br>Sureste</h2>
            <p class="text-[10px] font-bold text-[#446180] uppercase tracking-widest mt-1">Panel de Control</p>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto px-4 space-y-1 custom-scrollbar-sidebar pb-4">
        <?php foreach ($menuItems as $item): ?>
            <?php if ($item['section'] !== ''): ?>
                <p class="text-[10px] font-bold text-[#94a3b8] uppercase tracking-widest mt-6 mb-2 px-3"><?php echo $item['section']; ?></p>
            <?php endif; ?>

            <?php
                $isActive = ($activePage === $item['id']);
                $activeClass = $isActive
                    ? 'bg-[#e0f2fe] text-[#0a3747] font-bold shadow-sm'
                    : 'text-[#475569] hover:bg-[#f1f5f9] hover:text-[#0f172a] font-medium';
            ?>
            <a href="<?php echo $item['url']; ?>"
               id="menu-item-<?php echo $item['id']; ?>"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 <?php echo $activeClass; ?>">
                <span class="material-symbols-outlined text-xl <?php echo $isActive ? 'text-[#0a3747]' : 'text-[#64748b]'; ?>" <?php echo $isActive ? "style=\"font-variation-settings:'FILL' 1;\"" : ""; ?>>
                    <?php echo $item['icon']; ?>
                </span>
                <span class="text-sm"><?php echo $item['text']; ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="p-4 border-t border-[#e2e8f0] bg-[#f8fafc] shrink-0">
        <div class="bg-[#eef8ff] rounded-2xl p-4 border border-[#d9f2ff]">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 min-w-[40px] shrink-0 rounded-xl bg-[#446180] text-white flex items-center justify-center font-bold text-lg shadow-inner">
                    A
                </div>
                <div class="overflow-hidden min-w-0">
                    <p class="text-sm font-bold text-[#0a3747] truncate">Administrador</p>
                    <p class="text-xs text-[#446180] truncate">Administrador</p>
                </div>
            </div>
            <a href="/logout.php" class="block w-full py-2 bg-white text-center text-xs font-bold text-[#0a3747] border border-[#d9f2ff] rounded-lg hover:bg-[#f4faff] transition-colors shadow-sm">
                Cerrar Sesión
            </a>
        </div>
    </div>
</aside>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const activeItem = document.getElementById("menu-item-<?php echo $activePage; ?>");
    if (activeItem) {
        activeItem.scrollIntoView({ behavior: "smooth", block: "center" });
    }
});
</script>

<style>
.custom-scrollbar-sidebar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar-sidebar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar-sidebar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
.custom-scrollbar-sidebar:hover::-webkit-scrollbar-thumb { background: #94a3b8; }
</style>
