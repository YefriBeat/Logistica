<?php

session_start();

include("conexion.php");


$email = $_POST['email'];
$password = $_POST['password'];

$sql = "SELECT id, email FROM usuarios WHERE email=? AND password=?";
$stmt = $conn->prepare($sql);

$stmt->bind_param("ss", $email, $password);


$stmt->execute();
$result = $stmt->get_result();


if ($result->num_rows > 0) {
    
    $row = $result->fetch_assoc();
    
    
    $_SESSION['logueado'] = true;
    $_SESSION['usuario_email'] = $row['email'];
    
    
    header("Location: ../dashboard.php");
    exit(); 
} else {
    echo "Correo o contraseña incorrectos";
}


$stmt->close();
$conn->close();
?>