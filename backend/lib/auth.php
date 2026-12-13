<?php
/**
 * Gestión de sesiones, usuario autenticado y protección CSRF.
 */

require_once __DIR__ . '/http.php';

function iniciar_sesion_segura(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function usuario_actual(): ?array
{
    iniciar_sesion_segura();
    if (empty($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
        return null;
    }
    return $_SESSION['usuario'];
}

function exigir_usuario(): array
{
    $usuario = usuario_actual();
    if ($usuario === null) {
        responder_error('NO_AUTENTICADO', 'Debes iniciar sesión para continuar.', 401);
    }
    return $usuario;
}

function generar_token_csrf(): string
{
    iniciar_sesion_segura();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verificar_csrf(?string $token_recibido): void
{
    iniciar_sesion_segura();
    $token_sesion = $_SESSION['csrf_token'] ?? '';
    $token_cabecera = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $token = $token_recibido ?: $token_cabecera;

    if ($token_sesion === '' || !hash_equals($token_sesion, (string) $token)) {
        responder_error('CSRF_INVALIDO', 'Token de seguridad CSRF inválido o ausente.', 403);
    }
}

function cerrar_sesion_segura(): void
{
    iniciar_sesion_segura();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}
