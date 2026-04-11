<?php
// 1. Verificamos la seguridad de la sesión
session_start();
if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: ../login.html");
    exit(); 
}

// 2. Incluimos tu archivo de conexión
include("conexion.php"); 

// 3. Verificamos que los datos vengan por POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Ahora sí, recibimos 'cliente' de tu HTML y lo guardamos en $cliente
    $cliente = $_POST['cliente']; 
    
    $contacto = $_POST['contacto'];
    $email = $_POST['email'];
    $telefono = $_POST['telefono'];
    $zona = $_POST['zona'];
    $direccion = $_POST['direccion'];

    // 4. Preparamos la consulta SQL
    $sql = "INSERT INTO clientes (cliente, contacto, email, telefono, zona, direccion) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    // Vinculamos las 6 variables
    $stmt->bind_param("ssssss", $cliente, $contacto, $email, $telefono, $zona, $direccion);

    // 5. Ejecutamos la consulta y verificamos
    if ($stmt->execute()) {
        // Redirigimos a agregar_cliente.php para que se vacíen los campos automáticamente
        echo "<script>
                alert('¡El cliente " . htmlspecialchars($cliente) . " fue registrado con éxito!');
                window.location.href = '../agregar_cliente.php'; 
              </script>";
    } else {
        echo "<script>
                alert('Hubo un error al guardar: " . $stmt->error . "');
                window.history.back();
              </script>";
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: ../agregar_cliente.php");
    exit();
}
?>