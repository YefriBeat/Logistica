<?php
session_start();

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: ../login.html");
    exit(); 
}

require_once __DIR__ . '/../includes/conexion.php';

$sql_clientes = "SELECT * FROM clientes ORDER BY id DESC";
$resultado_clientes = $conn->query($sql_clientes);

$sql_count = "SELECT COUNT(*) as total FROM clientes";
$resultado_count = $conn->query($sql_count);
$fila_count = $resultado_count->fetch_assoc();
$total_clientes = $fila_count['total'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Clientes - Logistica Sureste</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-surface text-on-surface">
<aside>
  <nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="clientes.php">Clientes</a>
    <a href="paquetes.php">Paquetes</a>
    <a href="optimizacion.php">Optimización</a>
    <a href="ruta_critica.php">Ruta Crítica</a>
    <a href="arbol_decision.php">Árboles de Decisión</a>
    <a href="simulacion.php">Simulación</a>
  </nav>
  <a href="../actions/auth.php?accion=logout">Cerrar Sesión</a>
</aside>
<main class="ml-64 p-8">
  <h2>Gestión de Clientes (<?php echo $total_clientes; ?>)</h2>
  <div class="mb-4">
    <a href="exportar_reporte.php">Exportar Reporte</a> |
    <a href="agregar_cliente.php">Nuevo Cliente</a>
  </div>
  <table>
    <thead><tr><th>Cliente</th><th>Contacto</th><th>Zona</th><th>Email</th><th>Teléfono</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php
    if ($resultado_clientes->num_rows > 0) {
        while($row = $resultado_clientes->fetch_assoc()) {
            echo '<tr>';
            echo '<td>'.htmlspecialchars($row['cliente']).'</td>';
            echo '<td>'.htmlspecialchars($row['contacto']).'</td>';
            echo '<td>'.htmlspecialchars($row['zona']).'</td>';
            echo '<td>'.htmlspecialchars($row['email']).'</td>';
            echo '<td>'.htmlspecialchars($row['telefono']).'</td>';
            echo '<td><a href="../actions/clientes.php?accion=editar&id='.$row['id'].'">Editar</a> ';
            echo '<a href="../actions/clientes.php?accion=eliminar&id='.$row['id'].'" onclick="return confirm(\'¿Estás seguro?\')">Eliminar</a></td>';
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="6">No hay clientes registrados.</td></tr>';
    }
    ?>
    </tbody>
  </table>
</main>
</body>
</html>
