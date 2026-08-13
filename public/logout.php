<?php
/**
 * logout.php — Cierra la sesión y redirige al login
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

cerrarSesion();
