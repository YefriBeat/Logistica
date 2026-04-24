<?php
/**
 * conexiones/login.php
 * Procesador de autenticación. Solo acepta POST.
 */
session_start();
session_regenerate_id(true); // Prevenir session fixation

require_once __DIR__ . '/conexion.php';

// Solo procesar si viene por POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../login.html");
    exit();
}

$email    = trim($_POST['email']    ?? '');
$password = trim($_POST['password'] ?? '');

// Validación básica de entrada
if (empty($email) || empty($password) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../login.html?error=invalido");
    exit();
}

$sql  = "SELECT id, email, password, nombre FROM usuarios WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();

    if (password_verify($password, $row['password'])) {
        $_SESSION['logueado']      = true;
        $_SESSION['usuario_email'] = htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8');
        $_SESSION['usuario_nombre']= htmlspecialchars($row['nombre'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
        $_SESSION['usuario_id']    = (int)$row['id'];
        $stmt->close();
        header("Location: ../pages/dashboard.php");
        exit();
    }
}

$stmt->close();
$conn->close();

// Credenciales incorrectas — redirigir con mensaje genérico (no revelar cuál falló)
header("Location: ../login.html?error=credenciales");
exit();
