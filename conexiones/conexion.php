<?php
// En Docker, el servidor es el nombre del servicio de la base de datos (db)
$servername = "db"; 
$username = "logistica_user"; // Usuario definido en Docker
$password = "logistica_pass"; // Contraseña definida en Docker
$dbname = "logistica";        // Nombre de tu base de datos

// Crear la conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    die("Conexión fallida en Docker: " . $conn->connect_error);
}

// Configurar el conjunto de caracteres a UTF-8 para evitar problemas con acentos (ñ, á)
$conn->set_charset("utf8mb4");
?>