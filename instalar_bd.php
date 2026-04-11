<?php
include("conexiones/conexion.php");

echo "<h2>🛠️ Configurando Base de Datos en Docker...</h2>";

// 1. Crear tabla de Usuarios (La que te está dando el error)
$sql_usuarios = "CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100)
)";

// 2. Crear las tablas del proyecto (Logística)
$sql_camiones = "CREATE TABLE IF NOT EXISTS camiones (
    id_camion VARCHAR(10) PRIMARY KEY,
    capacidad INT,
    centro_base VARCHAR(50),
    estado VARCHAR(50) DEFAULT 'En Espera',
    ruta_asignada VARCHAR(100) DEFAULT 'Sin Asignar'
)";

$sql_clientes = "CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100),
    correo VARCHAR(100),
    direccion TEXT
);";

// Ejecutar las creaciones
if ($conn->query($sql_usuarios) && $conn->query($sql_camiones) && $conn->query($sql_clientes)) {
    echo "✅ Tablas creadas o verificadas con éxito.<br>";
} else {
    die("❌ Error creando tablas: " . $conn->error);
}

// 3. Crear un usuario de prueba (Si no existe)
// Nota: 'admin123' es la contraseña. En un sistema real usaríamos password_hash.
$email_admin = "admin@logistica.com";
$pass_admin = password_hash("admin123", PASSWORD_DEFAULT);

$check_user = $conn->query("SELECT id FROM usuarios WHERE email = '$email_admin'");
if ($check_user->num_rows == 0) {
    $conn->query("INSERT INTO usuarios (email, password, nombre) VALUES ('$email_admin', '$pass_admin', 'Administrador')");
    echo "👤 Usuario administrador creado: <b>admin@logistica.com</b> / <b>admin123</b><br>";
}

// 4. Insertar los camiones de tu imagen (PDF)
$conn->query("INSERT IGNORE INTO camiones (id_camion, capacidad, centro_base) VALUES 
('T1', 40, 'C1'), ('T2', 40, 'C1'), ('T3', 50, 'C2'), ('T4', 50, 'C2'), ('T5', 60, 'C3'), ('T6', 60, 'C3')");
echo "🚛 Flota de camiones T1-T6 inicializada.<br>";

echo "<br>🚀 <b>¡Todo listo! Ya puedes intentar iniciar sesión.</b>";
?>