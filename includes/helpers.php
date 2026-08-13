<?php
/**
 * helpers.php — Funciones de utilidad globales
 * Proyecto: Sistema de Gestión de Juicios Evaluativos
 */

declare(strict_types=1);

/**
 * Escapa una cadena para salida HTML segura.
 */
function escapar(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Redirige a la URL indicada y detiene la ejecución.
 */
function redirigir(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Formatea una fecha MySQL (Y-m-d H:i:s o Y-m-d) a d/m/Y H:i.
 * Devuelve '—' si la fecha es nula o vacía.
 */
function formatearFecha(?string $fecha): string
{
    if ($fecha === null || $fecha === '') {
        return '—';
    }

    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $fecha)
        ?: DateTime::createFromFormat('Y-m-d', $fecha);

    return $dt ? $dt->format('d/m/Y H:i') : escapar($fecha);
}

/**
 * Guarda un mensaje flash en sesión.
 *
 * @param string $tipo  'exito' | 'error' | 'advertencia' | 'info'
 * @param string $texto Mensaje a mostrar al usuario.
 */
function mensajeFlash(string $tipo, string $texto): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['flash'] = ['tipo' => $tipo, 'texto' => $texto];
}

/**
 * Imprime el mensaje flash almacenado en sesión y lo elimina.
 * Devuelve HTML seguro listo para incrustar en la vista.
 */
function mostrarFlash(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['flash'])) {
        return '';
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    $tipo  = escapar($flash['tipo']);
    $texto = escapar($flash['texto']);

    return "<div class=\"alerta alerta-{$tipo}\" role=\"alert\">{$texto}</div>";
}

/**
 * Devuelve la URL base del proyecto apuntando a /public/.
 */
function urlBase(): string
{
    $protocolo = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host      = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $protocolo . '://' . $host . '/public/';
}

/**
 * Construye una URL relativa desde la raíz del proyecto.
 * Ej: urlRuta('modulos/aprendices/listar.php')
 */
function urlRuta(string $ruta): string
{
    return '/' . ltrim($ruta, '/');
}

/**
 * Sanitiza y devuelve un entero desde $_GET o $_POST.
 * Devuelve $defecto si el valor no existe o no es entero válido.
 */
function enteroDesde(array $origen, string $clave, int $defecto = 0): int
{
    if (!isset($origen[$clave])) {
        return $defecto;
    }
    $filtrado = filter_var($origen[$clave], FILTER_VALIDATE_INT);
    return $filtrado !== false ? (int)$filtrado : $defecto;
}

/**
 * Sanitiza y devuelve una cadena desde $_GET o $_POST.
 * Aplica trim y limita la longitud.
 */
function cadenaDesde(array $origen, string $clave, int $maxLen = 500): string
{
    if (!isset($origen[$clave])) {
        return '';
    }
    return mb_substr(trim((string)$origen[$clave]), 0, $maxLen);
}
