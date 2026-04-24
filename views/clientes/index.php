<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';

$ok = $_GET['ok'] ?? '';

// Consultas
$clientes = $conn->query(
    "SELECT id, cliente, contacto, email, telefono, zona, direccion, fecha_registro FROM clientes ORDER BY id DESC"
)->fetch_all(MYSQLI_ASSOC);

$total = count($clientes);

$pageTitle  = 'Clientes';
$activePage = 'clientes';
require_once __DIR__ . '/../../includes/head.php';
?>
<body class="bg-surface text-on-surface flex min-h-screen">
<?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

<main class="flex-1 ml-64 flex flex-col min-h-screen">

<!-- Header -->
<header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
    <div class="flex items-center gap-4 flex-1">
        <div class="relative w-80">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg">search</span>
            <input id="buscarCliente" class="w-full bg-surface-container-lowest border-none outline-none focus:ring-2 focus:ring-primary/20 pl-10 pr-4 py-2 rounded-xl text-sm" placeholder="Buscar cliente o zona..." type="text"/>
        </div>
    </div>
    <a href="/views/clientes/crear.php" class="flex items-center gap-2 px-5 py-2 bg-primary text-white rounded-xl text-sm font-bold shadow hover:bg-primary-dim transition-colors">
        <span class="material-symbols-outlined text-sm">person_add</span> Nuevo Cliente
    </a>
</header>

<div class="p-8 flex-1 space-y-6">

    <!-- Toast -->
    <?php if ($ok === '1'): ?>
    <div class="bg-tertiary-container border border-tertiary/20 text-on-tertiary-container rounded-xl px-6 py-4 flex items-center gap-3">
        <span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1;">check_circle</span>
        <span class="font-semibold">Cliente registrado exitosamente.</span>
    </div>
    <?php elseif ($ok === 'editado'): ?>
    <div class="bg-primary-container border border-primary/20 text-on-primary-container rounded-xl px-6 py-4 flex items-center gap-3">
        <span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1;">check_circle</span>
        <span class="font-semibold">Cliente actualizado correctamente.</span>
    </div>
    <?php elseif ($ok === 'eliminado'): ?>
    <div class="bg-error-container border border-error/20 text-on-error-container rounded-xl px-6 py-4 flex items-center gap-3">
        <span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1;">info</span>
        <span class="font-semibold">Cliente eliminado del sistema.</span>
    </div>
    <?php endif; ?>

    <!-- Encabezado -->
    <div class="flex justify-between items-end">
        <div>
            <h2 class="text-3xl font-extrabold text-on-surface tracking-tight">Gestión de Clientes</h2>
            <p class="text-on-surface-variant mt-1">Directorio de clientes registrados en el sistema.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="/pages/exportar_reporte.php" class="flex items-center gap-2 px-4 py-2 bg-surface-container-lowest border border-outline-variant/20 rounded-xl text-sm font-medium hover:bg-surface-container transition-colors">
                <span class="material-symbols-outlined text-sm">download</span> Exportar CSV
            </a>
        </div>
    </div>

    <!-- KPIs -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <?php
        $por_zona = [];
        foreach ($clientes as $c) {
            $z = $c['zona'];
            $por_zona[$z] = ($por_zona[$z] ?? 0) + 1;
        }
        arsort($por_zona);
        $zona_top = array_key_first($por_zona) ?? '—';
        ?>
        <div class="bg-surface-container-lowest rounded-2xl p-5 border border-outline-variant/10 shadow-sm">
            <p class="text-xs text-on-surface-variant font-semibold uppercase tracking-widest">Total Clientes</p>
            <h3 class="text-3xl font-black text-on-surface mt-2"><?php echo $total; ?></h3>
        </div>
        <div class="bg-surface-container-lowest rounded-2xl p-5 border border-outline-variant/10 shadow-sm">
            <p class="text-xs text-on-surface-variant font-semibold uppercase tracking-widest">Zona con más clientes</p>
            <h3 class="text-3xl font-black text-primary mt-2"><?php echo htmlspecialchars($zona_top); ?></h3>
        </div>
        <?php foreach(array_slice($por_zona, 0, 2, true) as $z => $cnt): ?>
        <div class="bg-surface-container-low rounded-2xl p-5 border border-outline-variant/5">
            <p class="text-xs text-on-surface-variant font-semibold uppercase tracking-widest">Clientes en <?php echo htmlspecialchars($z); ?></p>
            <h3 class="text-3xl font-black text-on-surface mt-2"><?php echo $cnt; ?></h3>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Tabla -->
    <section class="bg-surface-container-lowest rounded-3xl shadow-sm border border-outline-variant/10 overflow-hidden">
        <div class="p-6 border-b border-surface-container flex justify-between items-center">
            <div>
                <h3 class="text-lg font-extrabold text-on-surface">Directorio de Clientes</h3>
                <p class="text-xs text-on-surface-variant"><?php echo $total; ?> clientes registrados</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left" id="tablaClientes">
                <thead class="bg-secondary text-on-secondary text-[10px] font-bold uppercase tracking-widest">
                    <tr>
                        <th class="px-6 py-4">Cliente</th>
                        <th class="px-6 py-4">Contacto</th>
                        <th class="px-6 py-4">Zona</th>
                        <th class="px-6 py-4">Email</th>
                        <th class="px-6 py-4">Teléfono</th>
                        <th class="px-6 py-4">Registro</th>
                        <th class="px-6 py-4 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container">
                <?php if (empty($clientes)): ?>
                    <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-on-surface-variant">
                        No hay clientes registrados. <a href="/views/clientes/crear.php" class="text-primary font-bold hover:underline">Registrar el primero</a>
                    </td></tr>
                <?php else: ?>
                    <?php foreach ($clientes as $c):
                        $ini = strtoupper(substr($c['cliente'], 0, 1));
                        $fecha = date('d/m/Y', strtotime($c['fecha_registro']));
                        $zona_colors = ['Z1'=>'bg-blue-100 text-blue-800','Z2'=>'bg-emerald-100 text-emerald-800','Z3'=>'bg-amber-100 text-amber-800','Z4'=>'bg-purple-100 text-purple-800','Z5'=>'bg-rose-100 text-rose-800'];
                        $zc = $zona_colors[$c['zona']] ?? 'bg-slate-100 text-slate-800';
                    ?>
                    <tr class="hover:bg-surface-container-low transition-colors group"
                        data-search="<?php echo strtolower(htmlspecialchars($c['cliente'].' '.$c['zona'].' '.$c['email'])); ?>">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="h-9 w-9 rounded-full bg-primary-container flex items-center justify-center text-primary font-bold text-sm flex-shrink-0">
                                    <?php echo $ini; ?>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-on-surface"><?php echo htmlspecialchars($c['cliente']); ?></p>
                                    <p class="text-[10px] text-on-surface-variant"><?php echo htmlspecialchars($c['direccion'] ?? 'Sin dirección'); ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-on-surface-variant"><?php echo htmlspecialchars($c['contacto'] ?? '—'); ?></td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 <?php echo $zc; ?> text-[10px] font-black rounded-full"><?php echo htmlspecialchars($c['zona']); ?></span>
                        </td>
                        <td class="px-6 py-4 text-sm text-on-surface-variant"><?php echo htmlspecialchars($c['email'] ?? '—'); ?></td>
                        <td class="px-6 py-4 text-sm text-on-surface-variant"><?php echo htmlspecialchars($c['telefono'] ?? '—'); ?></td>
                        <td class="px-6 py-4 text-xs text-on-surface-variant"><?php echo $fecha; ?></td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                <a href="/actions/clientes.php?accion=editar&id=<?php echo $c['id']; ?>"
                                   class="p-2 bg-primary-container text-on-primary-container rounded-lg hover:bg-primary hover:text-white transition-colors">
                                    <span class="material-symbols-outlined text-sm">edit</span>
                                </a>
                                <button onclick="confirmarEliminar(<?php echo $c['id']; ?>, '<?php echo addslashes($c['cliente']); ?>')"
                                   class="p-2 bg-error-container text-on-error-container rounded-lg hover:bg-error hover:text-white transition-colors">
                                    <span class="material-symbols-outlined text-sm">delete</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>

<footer class="p-6 text-center text-xs text-on-surface-variant opacity-60">
    © 2026 Logistica Sureste — v3.0.0
</footer>
</main>

<script>
document.getElementById('buscarCliente').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#tablaClientes tbody tr[data-search]').forEach(tr => {
        tr.style.display = tr.dataset.search.includes(q) ? '' : 'none';
    });
});

function confirmarEliminar(id, nombre) {
    if (confirm(`¿Eliminar al cliente "${nombre}"?\n\nEsta acción no se puede deshacer.`)) {
        window.location.href = `/actions/clientes.php?accion=eliminar&id=${id}`;
    }
}
</script>
</body>
</html>
