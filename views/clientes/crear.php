<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';
require_once __DIR__ . '/../../includes/csrf.php';

$ok = $_GET['ok'] ?? '';

// Zonas con su demanda para mostrar disponibilidad
$zonas_info = $conn->query(
        "SELECT z.nombre, z.demanda_semanal,
            COALESCE(SUM(p.cantidad_paquetes), 0) as ocupado
     FROM zonas z
     LEFT JOIN paquetes p ON p.zona = z.nombre AND p.estado = 'En Almacén'
     GROUP BY z.id, z.nombre, z.demanda_semanal
     ORDER BY z.nombre"
)->fetch_all(MYSQLI_ASSOC);

$pageTitle  = 'Registrar Cliente';
$activePage = 'clientes';
require_once __DIR__ . '/../../includes/head.php';
?>
<body class="bg-surface text-on-surface flex min-h-screen">
<?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

<main class="flex-1 ml-64 flex flex-col min-h-screen">

<header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
    <nav class="flex items-center gap-2 text-xs font-medium text-on-surface-variant">
        <a class="hover:text-primary" href="/pages/dashboard.php">Dashboard</a>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <a class="hover:text-primary" href="/views/clientes/index.php">Clientes</a>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <span class="text-primary font-bold">Nuevo Cliente</span>
    </nav>
    <a href="/views/clientes/index.php" class="flex items-center gap-2 px-4 py-2 bg-surface-container rounded-lg text-sm font-medium hover:bg-primary-container transition-colors">
        <span class="material-symbols-outlined text-sm">arrow_back</span> Volver
    </a>
</header>

<div class="p-8 flex-1 bg-surface">

    <?php if ($ok === '1'): ?>
    <div class="mb-6 bg-tertiary-container border border-tertiary/20 text-on-tertiary-container rounded-xl px-6 py-4 flex items-center gap-3">
        <span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1;">check_circle</span>
        <span class="font-semibold">Cliente registrado correctamente. Puede agregar otro o <a href="/views/clientes/index.php" class="underline">ver la lista</a>.</span>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 max-w-6xl">

        <!-- Formulario principal -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-outline-variant/10 overflow-hidden">
            <div class="p-6 border-b border-surface-container bg-gradient-to-r from-[#1B3A57] to-[#375573] text-white">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-2xl">person_add</span>
                    <div>
                        <h3 class="text-xl font-bold">Nuevo Cliente</h3>
                        <p class="text-xs text-white/70">Registre un cliente para poder asignarle envíos.</p>
                    </div>
                </div>
            </div>

            <form class="p-8 space-y-6" method="POST" action="/actions/clientes.php">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="accion" value="guardar">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="text-sm font-semibold text-on-surface">Nombre del cliente / empresa *</label>
                        <input class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface"
                            name="cliente" required type="text" placeholder="Ej: Comercial García S.A."/>
                    </div>
                    <div class="space-y-2">
                        <label class="text-sm font-semibold text-on-surface">Contacto secundario *</label>
                        <input class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface"
                            name="contacto" required type="text" placeholder="Nombre del contacto"/>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="text-sm font-semibold text-on-surface">Correo electrónico *</label>
                        <input class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface"
                            name="email" required type="email" placeholder="correo@empresa.com"/>
                    </div>
                    <div class="space-y-2">
                        <label class="text-sm font-semibold text-on-surface">Teléfono</label>
                        <input class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface"
                            name="telefono" type="tel" placeholder="999 000 0000"/>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-sm font-semibold text-on-surface">Zona de entrega *</label>
                    <select class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface"
                        name="zona" id="zonaSelect" required onchange="actualizarInfoZona()">
                        <option value="" disabled selected>Seleccione una zona...</option>
                        <?php foreach ($zonas_info as $z):
                            $disponible = $z['demanda_semanal'] - $z['ocupado'];
                            $pct = $z['demanda_semanal'] > 0 ? round($z['ocupado'] / $z['demanda_semanal'] * 100) : 0;
                        ?>
                        <option value="<?php echo $z['nombre']; ?>"
                            data-demanda="<?php echo $z['demanda_semanal']; ?>"
                            data-ocupado="<?php echo $z['ocupado']; ?>"
                            data-disponible="<?php echo $disponible; ?>"
                            data-pct="<?php echo $pct; ?>">
                            <?php echo htmlspecialchars($z['nombre']); ?> — Disponibilidad: <?php echo $disponible; ?>/<?php echo $z['demanda_semanal']; ?> paquetes
                        </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Indicador de ocupación de zona -->
                    <div id="zonaInfo" class="hidden bg-surface-container-low rounded-xl p-4 mt-2">
                        <div class="flex justify-between text-xs font-medium mb-2">
                            <span class="text-on-surface-variant">Ocupación semanal de la zona</span>
                            <span id="pctText" class="font-bold text-on-surface"></span>
                        </div>
                        <div class="w-full bg-surface-container rounded-full h-2">
                            <div id="pctBar" class="h-2 rounded-full transition-all bg-primary"></div>
                        </div>
                        <p class="text-[10px] text-on-surface-variant mt-2" id="zonaDetalle"></p>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-sm font-semibold text-on-surface">Dirección de entrega</label>
                    <textarea class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface resize-none"
                        name="direccion" rows="3" placeholder="Calle, número, colonia, ciudad..."></textarea>
                </div>

                <div class="pt-4 flex justify-end gap-4">
                    <a href="/views/clientes/index.php" class="px-6 py-3 rounded-xl font-bold text-on-surface-variant hover:bg-surface-container transition-all">Cancelar</a>
                    <button type="submit" class="px-8 py-3 rounded-xl font-bold text-white bg-primary shadow-lg hover:bg-primary-dim transition-all flex items-center gap-2">
                        <span class="material-symbols-outlined text-sm">save</span> Registrar Cliente
                    </button>
                </div>
            </form>
        </div>

        <!-- Panel lateral: info de zonas -->
        <div class="space-y-4">
            <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/10 overflow-hidden shadow-sm">
                <div class="p-4 border-b border-surface-container">
                    <h4 class="font-bold text-on-surface">Demanda por Zona</h4>
                    <p class="text-xs text-on-surface-variant mt-1">Capacidad semanal disponible</p>
                </div>
                <div class="p-4 space-y-3">
                    <?php
                    $zona_labels = ['Z1'=>'Norte','Z2'=>'Centro-Norte','Z3'=>'Centro','Z4'=>'Sur','Z5'=>'Sur-Oriente'];
                    foreach ($zonas_info as $z):
                        $disponible = $z['demanda_semanal'] - $z['ocupado'];
                        $pct = $z['demanda_semanal'] > 0 ? ($z['ocupado'] / $z['demanda_semanal'] * 100) : 0;
                        $bar_color = $pct > 80 ? 'bg-error' : ($pct > 60 ? 'bg-amber-400' : 'bg-tertiary');
                    ?>
                    <div>
                        <div class="flex justify-between text-xs font-medium mb-1">
                            <span class="font-bold text-on-surface"><?php echo $z['nombre']; ?> <span class="text-on-surface-variant font-normal"><?php echo $zona_labels[$z['nombre']] ?? ''; ?></span></span>
                            <span class="text-on-surface-variant"><?php echo $disponible; ?>/<?php echo $z['demanda_semanal']; ?></span>
                        </div>
                        <div class="w-full bg-surface-container rounded-full h-1.5">
                            <div class="h-1.5 rounded-full <?php echo $bar_color; ?>" style="width:<?php echo min(100, $pct); ?>%"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="bg-primary-container rounded-2xl p-5">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-primary mt-0.5" style="font-variation-settings:'FILL' 1;">info</span>
                    <div>
                        <h4 class="font-bold text-on-primary-container text-sm mb-1">¿Cómo funciona la zona?</h4>
                        <p class="text-xs text-on-primary-container/80 leading-relaxed">
                            La zona asignada al cliente determina automáticamente el centro de distribución más cercano y la ruta óptima para sus paquetes.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="p-6 text-center text-xs text-on-surface-variant opacity-60">© 2026 Logistica Sureste</footer>
</main>

<script>
function actualizarInfoZona() {
    const sel = document.getElementById('zonaSelect');
    const opt = sel.options[sel.selectedIndex];
    const box = document.getElementById('zonaInfo');
    if (!opt || !opt.value) { box.classList.add('hidden'); return; }

    const pct       = parseInt(opt.dataset.pct);
    const ocupado   = opt.dataset.ocupado;
    const demanda   = opt.dataset.demanda;
    const disponible= opt.dataset.disponible;

    document.getElementById('pctText').textContent = pct + '% ocupado';
    document.getElementById('pctBar').style.width  = Math.min(100, pct) + '%';
    document.getElementById('pctBar').className = 'h-2 rounded-full transition-all ' +
        (pct > 80 ? 'bg-red-500' : pct > 60 ? 'bg-amber-400' : 'bg-tertiary');
    document.getElementById('zonaDetalle').textContent =
        `${ocupado} paquetes asignados de ${demanda} de demanda semanal. Disponibles: ${disponible}.`;
    box.classList.remove('hidden');
}
</script>
</body>
</html>
