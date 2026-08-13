<?php
/**
 * header.php — Cabecera HTML común a todas las páginas privadas
 * La variable $titulo debe definirse antes de incluir este archivo.
 * La variable $cssExtra (opcional) permite cargar un CSS adicional.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$tituloPagina = isset($titulo) ? $titulo . ' — Juicios Evaluativos' : 'Juicios Evaluativos';
$nombreUsuario = usuarioActual();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistema de Gestión de Juicios Evaluativos — SENA">
    <title><?= escapar($tituloPagina) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <?php if (!empty($cssExtra)): ?>
    <link rel="stylesheet" href="/assets/css/<?= escapar($cssExtra) ?>">
    <?php endif; ?>
</head>
<body>

<div class="layout">

    <!-- Sidebar -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <!-- Contenido principal -->
    <div class="layout-contenido">

        <!-- Barra superior -->
        <header class="topbar">
            <button class="topbar-hamburguesa" id="btnMenu" aria-label="Abrir menú" aria-expanded="false">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                    <line x1="3" y1="6"  x2="21" y2="6"/>
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>

            <div class="topbar-titulo">
                <h1><?= escapar($titulo ?? 'Inicio') ?></h1>
            </div>

            <div class="topbar-cuenta">
                <a href="/modulos/perfiles/mi_perfil.php" class="topbar-usuario">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                    <span><?= escapar($nombreUsuario) ?></span>
                </a>
                <a href="/public/logout.php" class="topbar-salir" title="Cerrar sesión" aria-label="Cerrar sesión">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                </a>
            </div>
        </header>

        <!-- Mensajes flash -->
        <?php if (function_exists('mostrarFlash')) echo mostrarFlash(); ?>

        <!-- Zona de contenido de cada página -->
        <main class="contenido-principal">
