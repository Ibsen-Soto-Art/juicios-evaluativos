<?php
/**
 * auth.php — Control de autenticación y sesión
 * Proyecto: Sistema de Gestión de Juicios Evaluativos
 */

declare(strict_types=1);

require_once __DIR__ . '/../modelos/Usuario.php';

/**
 * Verifica que el usuario tenga sesión activa.
 * Si no la tiene, redirige al login y detiene la ejecución.
 * Debe incluirse al inicio de cada página privada.
 */
function requerirLogin(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['usuario'])) {
        header('Location: /public/login.php');
        exit;
    }
}

/**
 * Devuelve el id del usuario logueado o 0 si no hay sesión.
 */
function idUsuarioActual(): int
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    return (int)($_SESSION['usuario']['idUsuario'] ?? 0);
}

/**
 * Devuelve el nombre del usuario logueado o cadena vacía si no hay sesión.
 */
function usuarioActual(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    return $_SESSION['usuario']['nombre'] ?? 'Sistema';
}

/**
 * Devuelve el email del usuario logueado o cadena vacía.
 */
function emailActual(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    return $_SESSION['usuario']['email'] ?? '';
}

/**
 * Devuelve el rol del usuario logueado ('admin', 'evaluador', ...) o cadena vacía.
 */
function rolActual(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    return $_SESSION['usuario']['rol'] ?? '';
}

/**
 * Inicia sesión validando las credenciales contra la tabla `usuario`.
 *
 * @param string $email
 * @param string $clave  Contraseña en texto plano
 * @return bool          true si las credenciales son válidas
 */
function iniciarSesion(string $email, string $clave): bool
{
    $modelo  = new Usuario();
    $usuario = $modelo->autenticar($email, $clave);

    if ($usuario === null) {
        return false;
    }

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // Regenerar ID de sesión para prevenir fijación de sesión
    session_regenerate_id(true);

    $nombre = trim(($usuario['nombres'] ?? '') . ' ' . ($usuario['apellidos'] ?? ''));

    $_SESSION['usuario'] = [
        'idUsuario'            => (int)$usuario['idUsuario'],
        'email'                => $usuario['email'],
        'nombre'               => $nombre !== '' ? $nombre : $usuario['email'],
        'rol'                  => $usuario['rol'],
        'documentoFuncionario' => $usuario['documentoFuncionario'],
    ];

    return true;
}

/**
 * Cierra la sesión actual y redirige al login.
 */
function cerrarSesion(): never
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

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
    header('Location: /public/login.php');
    exit;
}
