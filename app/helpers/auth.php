<?php
declare(strict_types=1);

function iniciarSesionSegura(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('EXPLORAHIDALGOSESSID');
        $conexionHttps = isset($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== ''
            && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        ini_set('session.gc_maxlifetime', '28800');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $conexionHttps,
        ]);
        session_start();
    }
}

function tokenCsrf(): string
{
    iniciarSesionSegura();
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validarCsrf(?string $token): bool
{
    iniciarSesionSegura();
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function usuarioAdministradorActual(): ?array
{
    iniciarSesionSegura();
    return isset($_SESSION['administrador']) && is_array($_SESSION['administrador'])
        ? $_SESSION['administrador']
        : null;
}

function iniciarSesionAdministrador(array $usuario): void
{
    iniciarSesionSegura();
    session_regenerate_id(true);
    $_SESSION['administrador'] = [
        'id' => (int) $usuario['id'],
        'nombre' => (string) $usuario['nombre'],
        'email' => (string) $usuario['email'],
    ];
    session_write_close();
}

function cerrarSesionAdministrador(): void
{
    iniciarSesionSegura();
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

function cerrarSesionAdministradorEnSitioPublico(): void
{
    iniciarSesionSegura();
    unset($_SESSION['administrador']);
}

function requerirAdministrador(): void
{
    if (usuarioAdministradorActual() === null) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

function establecerMensaje(string $tipo, string $mensaje): void
{
    iniciarSesionSegura();
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function obtenerMensaje(): ?array
{
    iniciarSesionSegura();
    $mensaje = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($mensaje) ? $mensaje : null;
}
