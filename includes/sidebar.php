<?php
/**
 * sidebar.php — Menú lateral de navegación
 * Detecta la página activa comparando la URL actual.
 */
$rutaActual = $_SERVER['REQUEST_URI'] ?? '';

/**
 * Devuelve la clase 'activo' si la ruta contiene el segmento indicado.
 */
function esActivo(string $segmento, string $rutaActual): string
{
    return str_contains($rutaActual, $segmento) ? ' activo' : '';
}
?>

<aside class="sidebar" id="sidebar">

    <!-- Logo / marca -->
    <div class="sidebar-marca">
        <div class="sidebar-logo">
            <svg width="32" height="32" viewBox="0 0 40 40" fill="none">
                <rect width="40" height="40" rx="8" fill="#39A900"/>
                <path d="M10 28 L20 12 L30 28 Z" fill="white" opacity="0.9"/>
                <rect x="15" y="22" width="10" height="3" rx="1.5" fill="white"/>
            </svg>
        </div>
        <div class="sidebar-marca-texto">
            <span class="sidebar-marca-nombre">Juicios</span>
            <span class="sidebar-marca-sub">Evaluativos SENA</span>
        </div>
    </div>

    <nav class="sidebar-nav" aria-label="Navegación principal">
        <ul>

            <!-- Dashboard -->
            <li>
                <a href="/public/index.php"
                   class="sidebar-enlace<?= esActivo('/public/index', $rutaActual) ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                        <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                    </svg>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="sidebar-separador"><span>Gestión</span></li>

            <!-- Aprendices -->
            <li>
                <a href="/modulos/aprendices/listar.php"
                   class="sidebar-enlace<?= esActivo('/aprendices', $rutaActual) ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    <span>Aprendices</span>
                </a>
            </li>

            <!-- Juicios Evaluativos -->
            <li>
                <a href="/modulos/juicios/listar.php"
                   class="sidebar-enlace<?= esActivo('/modulos/juicios', $rutaActual) ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
                        <polyline points="10 9 9 9 8 9"/>
                    </svg>
                    <span>Juicios Evaluativos</span>
                </a>
            </li>

            <!-- Fichas -->
            <li>
                <a href="/modulos/fichas/listar.php"
                   class="sidebar-enlace<?= esActivo('/fichas', $rutaActual) ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="7" width="20" height="14" rx="2"/>
                        <path d="M16 3H8a2 2 0 0 0-2 2v2h12V5a2 2 0 0 0-2-2z"/>
                    </svg>
                    <span>Fichas</span>
                </a>
            </li>

            <!-- Funcionarios -->
            <li>
                <a href="/modulos/funcionarios/listar.php"
                   class="sidebar-enlace<?= esActivo('/funcionarios', $rutaActual) ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                    <span>Funcionarios</span>
                </a>
            </li>

            <!-- Regionales -->
            <li>
                <a href="/modulos/regionales/listar.php"
                   class="sidebar-enlace<?= esActivo('/regionales', $rutaActual) ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/>
                        <circle cx="12" cy="9" r="2.5"/>
                    </svg>
                    <span>Regionales</span>
                </a>
            </li>

            <li class="sidebar-separador"><span>Académico</span></li>

            <!-- Programas de Formación -->
            <li>
                <a href="/modulos/programas/listar.php"
                   class="sidebar-enlace<?= esActivo('/programas', $rutaActual) ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                    </svg>
                    <span>Programas de Formación</span>
                </a>
            </li>

            <!-- Competencias -->
            <li>
                <a href="/modulos/competencias/listar.php"
                   class="sidebar-enlace<?= esActivo('/competencias', $rutaActual) ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                    </svg>
                    <span>Competencias</span>
                </a>
            </li>

            <!-- Resultados de Aprendizaje -->
            <li>
                <a href="/modulos/resultados/listar.php"
                   class="sidebar-enlace<?= esActivo('/resultados', $rutaActual) ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                    </svg>
                    <span>Resultados de Aprendizaje</span>
                </a>
            </li>

            <li class="sidebar-separador"><span>Cuenta</span></li>

            <!-- Perfiles -->
            <li>
                <a href="/modulos/perfiles/listar.php"
                   class="sidebar-enlace<?= esActivo('/perfiles', $rutaActual) ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="8" r="5"/>
                        <path d="M20 21a8 8 0 0 0-16 0"/>
                    </svg>
                    <span>Perfiles</span>
                </a>
            </li>

            <li class="sidebar-separador"><span>Importación</span></li>

            <!-- Importar de Sofía Plus -->
            <li>
                <a href="/modulos/importacion/sofia_plus.php"
                   class="sidebar-enlace<?= esActivo('/importacion/sofia', $rutaActual) ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="16 16 12 12 8 16"/>
                        <line x1="12" y1="12" x2="12" y2="21"/>
                        <path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/>
                    </svg>
                    <span>Importar Sofía Plus</span>
                </a>
            </li>

            <!-- Importar Proyecto Formativo -->
            <li>
                <a href="/modulos/importacion/proyecto_formativo.php"
                   class="sidebar-enlace<?= esActivo('/importacion/proyecto', $rutaActual) ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="12" y1="18" x2="12" y2="12"/>
                        <polyline points="9 15 12 12 15 15"/>
                    </svg>
                    <span>Proyecto Formativo PDF</span>
                </a>
            </li>


        </ul>
    </nav>

    <!-- Pie del sidebar -->
    <div class="sidebar-pie"></div>

</aside>

<!-- Overlay para cerrar sidebar en móvil -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
