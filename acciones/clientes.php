<?php
/**
 * acciones/clientes.php — CRUD de Clientes (guardar / editar / eliminar).
 *
 * Rutas:
 *   POST  accion=guardar           → Insertar nuevo cliente (desde agregar_cliente.php)
 *   POST  accion=editar            → Actualizar cliente existente
 *   GET   ?accion=editar&id=X     → Mostrar formulario de edición
 *   GET   ?accion=eliminar&id=X   → Eliminar cliente y redirigir
 */
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
require_once '../includes/csrf.php';

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
$id     = (int)($_GET['id'] ?? $_POST['id_editar'] ?? 0);

// ═══════════════════════════════════════════════════════════════════════
// POST: GUARDAR nuevo cliente
// ═══════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'guardar') {
    csrf_verify();

    $cliente  = trim($_POST['cliente']   ?? '');
    $contacto = trim($_POST['contacto']  ?? '');
    $email    = trim($_POST['email']     ?? '');
    $telefono = trim($_POST['telefono']  ?? '');
    $zona     = trim($_POST['zona']      ?? 'Z1');
    $direccion= trim($_POST['direccion'] ?? '');

    $errores = [];
    if (empty($cliente))   $errores[] = 'El nombre del cliente es obligatorio.';
    if (empty($contacto))  $errores[] = 'El contacto secundario es obligatorio.';
    if (empty($email))     $errores[] = 'El correo electrónico es obligatorio.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errores[] = 'El correo electrónico no tiene un formato válido.';
    if (empty($zona))      $errores[] = 'La zona de entrega es obligatoria.';

    if (!empty($errores)) {
        $msg = addslashes(implode('\n', $errores));
        echo "<script>alert('{$msg}'); history.back();</script>";
        exit();
    }

    $stmt = $conn->prepare(
        "INSERT INTO clientes (cliente, contacto, email, telefono, zona, direccion)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("ssssss", $cliente, $contacto, $email, $telefono, $zona, $direccion);

    if ($stmt->execute()) {
        header("Location: /views/clientes/crear.php?ok=1");
    } else {
        echo "<script>alert('Error al guardar: " . addslashes($stmt->error) . "'); history.back();</script>";
    }
    $stmt->close();
    exit();
}

// ═══════════════════════════════════════════════════════════════════════
// POST: EDITAR cliente existente
// ═══════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'editar') {
    csrf_verify();

    $cliente  = trim($_POST['cliente']   ?? '');
    $contacto = trim($_POST['contacto']  ?? '');
    $email    = trim($_POST['email']     ?? '');
    $telefono = trim($_POST['telefono']  ?? '');
    $zona     = trim($_POST['zona']      ?? 'Z1');
    $direccion= trim($_POST['direccion'] ?? '');

    $stmt = $conn->prepare(
        "UPDATE clientes SET cliente=?, contacto=?, email=?, telefono=?, zona=?, direccion=? WHERE id=?"
    );
    $stmt->bind_param("ssssssi", $cliente, $contacto, $email, $telefono, $zona, $direccion, $id);

    if ($stmt->execute()) {
        header("Location: /views/clientes/index.php?ok=editado");
    } else {
        echo "<script>alert('Error al actualizar: " . addslashes($stmt->error) . "'); history.back();</script>";
    }
    $stmt->close();
    exit();
}

// ═══════════════════════════════════════════════════════════════════════
// GET: ELIMINAR cliente
// ═══════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $accion === 'eliminar') {
    if ($id <= 0) { header("Location: /views/clientes/index.php"); exit(); }

    $stmt = $conn->prepare("DELETE FROM clientes WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: /views/clientes/index.php?ok=eliminado");
    } else {
        echo "<script>alert('Error al eliminar.'); history.back();</script>";
    }
    $stmt->close();
    exit();
}

// ═══════════════════════════════════════════════════════════════════════
// GET: MOSTRAR FORMULARIO DE EDICIÓN
// ═══════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $accion === 'editar') {
    if ($id <= 0) { header("Location: /views/clientes/index.php"); exit(); }

    $stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo "<script>alert('Cliente no encontrado.'); window.location='/views/clientes/index.php';</script>";
        exit();
    }
    $datos = $result->fetch_assoc();
    $stmt->close();

    // Renderizar formulario de edición
    $pageTitle  = 'Editar Cliente';
    $currentPage= 'clientes';
    require_once '../includes/head.php';
?>
<body class="bg-surface text-on-surface flex min-h-screen">
<?php require_once '../includes/sidebar.php'; ?>

<main class="flex-1 ml-64 flex flex-col min-h-screen">
<header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
    <nav class="flex items-center gap-2 text-xs font-medium text-on-surface-variant">
        <a class="hover:text-primary" href="../dashboard.php">Dashboard</a>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <a class="hover:text-primary" href="/views/clientes/index.php">Clientes</a>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <span class="text-primary font-bold">Editar #<?php echo str_pad($datos['id'], 5, '0', STR_PAD_LEFT); ?></span>
    </nav>
    <a href="/views/clientes/index.php" class="flex items-center gap-2 px-4 py-2 bg-surface-container rounded-lg text-sm font-medium hover:bg-primary-container transition-colors">
        <span class="material-symbols-outlined text-sm">arrow_back</span> Volver
    </a>
</header>

<div class="p-8 flex-1 bg-surface flex items-start justify-center">
<div class="bg-white rounded-xl shadow-sm border border-outline-variant/10 overflow-hidden w-full max-w-3xl">
    <div class="p-6 border-b border-surface-container bg-surface-container-low flex justify-between items-center">
        <div>
            <h3 class="text-xl font-bold text-on-surface font-headline">Editar Cliente</h3>
            <p class="text-on-surface-variant text-sm mt-1">ID #<?php echo str_pad($datos['id'], 5, '0', STR_PAD_LEFT); ?> — <?php echo htmlspecialchars($datos['cliente']); ?></p>
        </div>
    </div>

    <form class="p-8 space-y-6" method="POST" action="clientes.php">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="accion"    value="editar">
        <input type="hidden" name="id_editar" value="<?php echo $datos['id']; ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-2">
                <label class="text-sm font-semibold text-on-surface">Nombre del cliente *</label>
                <input class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface"
                    name="cliente" value="<?php echo htmlspecialchars($datos['cliente']); ?>" required type="text"/>
            </div>
            <div class="space-y-2">
                <label class="text-sm font-semibold text-on-surface">Contacto secundario</label>
                <input class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface"
                    name="contacto" value="<?php echo htmlspecialchars($datos['contacto'] ?? ''); ?>" type="text"/>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-2">
                <label class="text-sm font-semibold text-on-surface">Correo electrónico *</label>
                <input class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface"
                    name="email" value="<?php echo htmlspecialchars($datos['email'] ?? ''); ?>" required type="email"/>
            </div>
            <div class="space-y-2">
                <label class="text-sm font-semibold text-on-surface">Teléfono</label>
                <input class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface"
                    name="telefono" value="<?php echo htmlspecialchars($datos['telefono'] ?? ''); ?>" type="tel"/>
            </div>
        </div>

        <div class="space-y-2">
            <label class="text-sm font-semibold text-on-surface">Zona de entrega *</label>
            <select class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface" name="zona" required>
                <?php foreach(['Z1','Z2','Z3','Z4','Z5'] as $z): ?>
                <option value="<?php echo $z; ?>" <?php if(($datos['zona']??'')===$z) echo 'selected'; ?>>Zona <?php echo substr($z,1); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="space-y-2">
            <label class="text-sm font-semibold text-on-surface">Dirección</label>
            <textarea class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface resize-none"
                name="direccion" rows="3"><?php echo htmlspecialchars($datos['direccion'] ?? ''); ?></textarea>
        </div>

        <div class="pt-6 border-t border-surface-container flex justify-end gap-4">
            <a href="/views/clientes/index.php" class="px-6 py-3 rounded-xl font-bold text-on-surface-variant hover:bg-surface-container transition-all">Cancelar</a>
            <button class="px-8 py-3 rounded-xl font-bold text-white bg-primary shadow-lg hover:bg-primary-dim transition-all flex items-center gap-2" type="submit">
                <span class="material-symbols-outlined text-sm">save_as</span> Actualizar
            </button>
        </div>
    </form>
</div>
</div>
</main>
</body>
</html>
<?php
    exit();
}

// Ruta no reconocida → redirigir
header("Location: /views/clientes/index.php");
exit();
