<?php
session_start();

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: ../login.html");
    exit();
}

require_once __DIR__ . '/../includes/csrf.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Agregar Cliente - Logistica Sureste</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-surface text-on-surface">
<aside>
  <nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="clientes.php">Clientes</a>
  </nav>
  <a href="../actions/auth.php?accion=logout">Cerrar Sesión</a>
</aside>
<main class="ml-64 p-8">
  <h2>Agregar Nuevo Cliente</h2>
  <form action="../actions/clientes.php" method="POST">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="accion" value="guardar">
    <label>Nombre: <input name="cliente" required></label><br>
    <label>Contacto: <input name="contacto" required></label><br>
    <label>Email: <input name="email" type="email" required></label><br>
    <label>Teléfono: <input name="telefono" type="tel"></label><br>
    <label>Zona: <select name="zona" required><option value="Z1">Z1</option><option value="Z2">Z2</option></select></label><br>
    <label>Dirección: <textarea name="direccion"></textarea></label><br>
    <button type="submit">Guardar Cliente</button>
    <a href="clientes.php">Cancelar</a>
  </form>
</main>
</body>
</html>
