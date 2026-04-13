<?php
/**
 * acciones/auth.php — Login y Logout en un solo archivo.
 *
 * POST (desde login.html)        → autenticar usuario
 * GET  ?accion=logout            → cerrar sesión
 */
session_start();

require_once '../includes/conexion.php';

$accion = $_GET['accion'] ?? ($_POST['accion'] ?? '');

// ═══════════════════════════════════════════════════════════════════════
// LOGOUT
// ═══════════════════════════════════════════════════════════════════════
if ($accion === 'logout') {
    session_unset();
    session_destroy();
    header("Location: /index.html");
    exit();
}

// ═══════════════════════════════════════════════════════════════════════
// LOGIN (solo POST)
// ═══════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /index.html");
    exit();
}

$email    = trim($_POST['email']    ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($email) || empty($password) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../login.html?error=invalido");
    exit();
}

$stmt = $conn->prepare("SELECT id, email, password, nombre FROM usuarios WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();

    if (password_verify($password, $row['password'])) {
        session_regenerate_id(true);
        $_SESSION['logueado']       = true;
        $_SESSION['usuario_email']  = htmlspecialchars($row['email'],  ENT_QUOTES, 'UTF-8');
        $_SESSION['usuario_nombre'] = htmlspecialchars($row['nombre'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
        $_SESSION['usuario_id']     = (int)$row['id'];
        $stmt->close();
        header("Location: /dashboard.php");
        exit();
    }
}

$stmt->close();
$conn->close();

// Credenciales incorrectas — mensaje genérico (no revelar cuál campo falló)
header("Location: /index.html?error=credenciales");
exit();
