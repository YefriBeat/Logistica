<?php
/**
 * conexiones/csrf.php
 * Funciones de protección CSRF (Cross-Site Request Forgery).
 *
 * Uso en formularios:
 *   <?php require_once 'conexiones/csrf.php'; echo csrf_field(); ?>
 *
 * Validación en el procesador POST:
 *   csrf_verify();   // lanza excepción si el token no es válido
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Genera (o reutiliza) el token CSRF de la sesión actual.
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Devuelve el campo hidden HTML listo para insertar en un <form>.
 */
function csrf_field(): string {
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Valida el token enviado en POST.
 * Si falla, termina la ejecución con 403.
 */
function csrf_verify(): void {
    $sent = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        die('Solicitud inválida (token CSRF incorrecto). <a href="javascript:history.back()">Volver</a>');
    }
}
