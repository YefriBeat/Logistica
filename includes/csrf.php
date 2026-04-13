<?php
/**
 * includes/csrf.php — Protección CSRF para formularios POST.
 *
 * Uso en formularios:  <?php echo csrf_field(); ?>
 * Validación POST:     csrf_verify();
 */
if (session_status() === PHP_SESSION_NONE) session_start();

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_verify(): void {
    if (!hash_equals(csrf_token(), $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        die('Solicitud inválida (token CSRF incorrecto). <a href="javascript:history.back()">Volver</a>');
    }
}
