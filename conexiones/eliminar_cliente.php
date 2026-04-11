<?php
session_start();
if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: ../login.html");
    exit(); 
}

include("conexion.php");

// Verificamos si se envió un ID por la URL
if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Preparamos la consulta para borrar
    $sql = "DELETE FROM clientes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id); // "i" significa Integer (número)

    if ($stmt->execute()) {
        echo "<script>
                alert('Cliente eliminado correctamente.');
                window.location.href = '../clientes.php'; 
              </script>";
    } else {
        echo "<script>
                alert('Error al eliminar: " . $stmt->error . "');
                window.history.back();
              </script>";
    }
    
    $stmt->close();
} else {
    header("Location: ../clientes.php");
}
$conn->close();
?>