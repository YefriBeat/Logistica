<?php
session_start();
// Agregamos ../ para regresar a la carpeta principal
if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: ../login.html");
    exit(); 
}

// Como ya estamos en la carpeta "conexiones", conexion.php está aquí al lado
include("conexion.php");

// 1. Si enviamos el formulario, ACTUALIZAMOS los datos
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_editar'])) {
    $id = $_POST['id_editar'];
    $cliente = $_POST['cliente'];
    $contacto = $_POST['contacto'];
    $email = $_POST['email'];
    $telefono = $_POST['telefono'];
    $zona = $_POST['zona'];
    $direccion = $_POST['direccion'];

    $sql = "UPDATE clientes SET cliente=?, contacto=?, email=?, telefono=?, zona=?, direccion=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssi", $cliente, $contacto, $email, $telefono, $zona, $direccion, $id);

    if ($stmt->execute()) {
        // Al tener éxito, regresamos a la carpeta principal con ../
        echo "<script>alert('Cliente actualizado con éxito.'); window.location.href='../clientes.php';</script>";
        exit();
    }
}

// 2. Si acabamos de entrar a la página, CARGAMOS los datos del cliente
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $sql = "SELECT * FROM clientes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows > 0) {
        $datos = $resultado->fetch_assoc();
    } else {
        echo "<script>alert('Cliente no encontrado.'); window.location.href='../clientes.php';</script>";
        exit();
    }
} else {
    header("Location: ../clientes.php");
    exit();
}
?>
<!DOCTYPE html>
<html class="light" lang="es"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Logistica Sureste - Editar Cliente</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        "on-surface": "#0a3747", "primary-dim": "#375573", "surface-container-low": "#e7f6ff",
                        "primary": "#446180", "surface-container-lowest": "#ffffff", "surface-container": "#d9f2ff",
                        "error": "#9f403d", "on-surface-variant": "#3e6475"
                    }
                }
            }
        }
    </script>
<style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, .headline { font-family: 'Manrope', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    </style>
</head>
<body class="bg-[#f4faff] text-on-surface flex min-h-screen items-center justify-center p-6">

<div class="bg-surface-container-lowest rounded-xl shadow-lg border border-outline-variant/10 overflow-hidden w-full max-w-4xl">
    <div class="p-8 border-b border-surface-container flex justify-between items-center bg-surface-container-low">
        <div>
            <h3 class="text-2xl font-bold text-on-surface headline-sm">Editar Cliente: #<?php echo str_pad($datos['id'], 5, "0", STR_PAD_LEFT); ?></h3>
            <p class="text-on-surface-variant mt-1 text-sm">Modifica los datos del cliente y guarda los cambios.</p>
        </div>
        <a href="../clientes.php" class="p-2 text-on-surface-variant hover:text-error transition-colors rounded-lg bg-white shadow-sm"><span class="material-symbols-outlined">close</span></a>
    </div>

    <form class="p-8 space-y-6" method="POST" action="editar_cliente.php">
        <input type="hidden" name="id_editar" value="<?php echo $datos['id']; ?>">
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="space-y-2">
                <label class="text-sm font-semibold text-on-surface">Nombre del contacto principal *</label>
                <input class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface" name="cliente" value="<?php echo htmlspecialchars($datos['cliente']); ?>" required type="text"/>
            </div>
            <div class="space-y-2">
                <label class="text-sm font-semibold text-on-surface">Nombre del Contacto Secundario *</label>
                <input class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface" name="contacto" value="<?php echo htmlspecialchars($datos['contacto']); ?>" required type="text"/>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="space-y-2">
                <label class="text-sm font-semibold text-on-surface">Correo Electrónico *</label>
                <input class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface" name="email" value="<?php echo htmlspecialchars($datos['email']); ?>" required type="email"/>
            </div>
            <div class="space-y-2">
                <label class="text-sm font-semibold text-on-surface">Teléfono</label>
                <input class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface" name="telefono" value="<?php echo htmlspecialchars($datos['telefono']); ?>" type="tel"/>
            </div>
        </div>

        <div class="space-y-2">
            <label class="text-sm font-semibold text-on-surface">Zona de Entrega *</label>
            <select class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface" name="zona" required>
                <option value="Z1" <?php if($datos['zona']=='Z1') echo 'selected'; ?>>Zona 1</option>
                <option value="Z2" <?php if($datos['zona']=='Z2') echo 'selected'; ?>>Zona 2</option>
                <option value="Z3" <?php if($datos['zona']=='Z3') echo 'selected'; ?>>Zona 3</option>
                <option value="Z4" <?php if($datos['zona']=='Z4') echo 'selected'; ?>>Zona 4</option>
                <option value="Z5" <?php if($datos['zona']=='Z5') echo 'selected'; ?>>Zona 5</option>
            </select>
        </div>

        <div class="space-y-2">
            <label class="text-sm font-semibold text-on-surface">Dirección Fiscal</label>
            <textarea class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface resize-none" name="direccion" rows="3"><?php echo htmlspecialchars($datos['direccion']); ?></textarea>
        </div>

        <div class="pt-8 border-t border-surface-container flex flex-col-reverse sm:flex-row justify-end gap-4">
            <a href="../clientes.php" class="px-8 py-3 rounded-xl font-bold text-on-surface-variant hover:bg-surface-container transition-all text-center">Cancelar</a>
            <button class="px-10 py-3 rounded-xl font-bold text-white bg-primary shadow-lg shadow-primary/20 hover:scale-[1.02] transition-all flex items-center justify-center gap-2" type="submit">
                <span class="material-symbols-outlined text-sm">save_as</span> Actualizar Cliente
            </button>
        </div>
    </form>
</div>

</body></html>