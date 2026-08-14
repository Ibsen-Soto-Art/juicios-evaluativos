<?php
/**
 * index.php — Página de inicio pública, con el login como modal
 */
declare(strict_types=1);

session_start();

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$haySesion = !empty($_SESSION['usuario']);

$error        = '';
$abrirModal   = false;
$emailPrevio  = '';

if (!$haySesion && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $abrirModal  = true;
    $emailPrevio = cadenaDesde($_POST, 'email', 150);
    $clave       = cadenaDesde($_POST, 'clave', 100);

    if ($emailPrevio === '' || $clave === '') {
        $error = 'Por favor completa todos los campos.';
    } elseif (!filter_var($emailPrevio, FILTER_VALIDATE_EMAIL)) {
        $error = 'El formato del correo electrónico no es válido.';
    } elseif (iniciarSesion($emailPrevio, $clave)) {
        mensajeFlash('exito', '¡Bienvenido, ' . usuarioActual() . '!');
        redirigir('/public/index.php');
    } else {
        $error = 'Correo o contraseña incorrectos. Verifica tus datos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Juicios Evaluativos — SENA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        body { background: var(--color-fondo); }

        .home-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 1120px;
            margin: 0 auto;
            padding: var(--espacio-6) var(--espacio-6) 0;
        }
        .home-nav__marca {
            display: flex;
            align-items: center;
            gap: var(--espacio-3);
        }
        .home-nav__logo {
            width: 42px; height: 42px;
            background: var(--color-primario);
            border-radius: var(--radio-md);
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .home-nav__titulo { font-weight: 700; font-size: var(--tam-lg); color: var(--color-texto); line-height: 1.1; }
        .home-nav__sub { font-size: var(--tam-xs); color: var(--color-texto-suave); }

        .home-hero {
            max-width: 1120px;
            margin: 0 auto;
            padding: var(--espacio-12) var(--espacio-6) var(--espacio-10);
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: var(--espacio-10);
            align-items: center;
        }
        .home-hero__badge {
            display: inline-flex;
            align-items: center;
            gap: var(--espacio-2);
            background: var(--color-primario-claro);
            color: var(--color-primario-oscuro);
            font-size: var(--tam-xs);
            font-weight: 600;
            padding: var(--espacio-2) var(--espacio-4);
            border-radius: 999px;
            margin-bottom: var(--espacio-5);
        }
        .home-hero h1 {
            font-size: clamp(1.9rem, 3.2vw, 2.75rem);
            line-height: 1.15;
            color: var(--color-texto);
            margin-bottom: var(--espacio-5);
        }
        .home-hero h1 span { color: var(--color-primario); }
        .home-hero p {
            font-size: var(--tam-lg);
            color: var(--color-texto-suave);
            line-height: 1.6;
            margin-bottom: var(--espacio-8);
            max-width: 46ch;
        }
        .home-hero__acciones { display: flex; align-items: center; gap: var(--espacio-4); }

        .home-hero__panel {
            background: var(--color-blanco);
            border: 1px solid var(--color-borde);
            border-radius: var(--radio-xl);
            box-shadow: var(--sombra-lg);
            padding: var(--espacio-8);
        }
        .home-hero__panel h3 {
            font-size: var(--tam-sm);
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--color-texto-suave);
            margin-bottom: var(--espacio-5);
        }
        .home-stat {
            display: flex;
            align-items: center;
            gap: var(--espacio-4);
            padding: var(--espacio-4) 0;
            border-bottom: 1px solid var(--color-borde);
        }
        .home-stat:last-child { border-bottom: none; }
        .home-stat__icono {
            width: 40px; height: 40px;
            border-radius: var(--radio-md);
            background: var(--color-primario-claro);
            color: var(--color-primario);
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .home-stat__titulo { font-weight: 600; color: var(--color-texto); font-size: var(--tam-sm); }
        .home-stat__desc { font-size: var(--tam-xs); color: var(--color-texto-suave); }

        .home-features {
            max-width: 1120px;
            margin: 0 auto;
            padding: 0 var(--espacio-6) var(--espacio-12);
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: var(--espacio-6);
        }
        .home-feature {
            background: var(--color-blanco);
            border: 1px solid var(--color-borde);
            border-radius: var(--radio-lg);
            padding: var(--espacio-6);
        }
        .home-feature__icono {
            width: 44px; height: 44px;
            border-radius: var(--radio-md);
            background: var(--color-primario-claro);
            color: var(--color-primario);
            display: flex; align-items: center; justify-content: center;
            margin-bottom: var(--espacio-4);
        }
        .home-feature h3 { font-size: var(--tam-base); color: var(--color-texto); margin-bottom: var(--espacio-2); }
        .home-feature p { font-size: var(--tam-sm); color: var(--color-texto-suave); line-height: 1.55; }

        .home-footer {
            text-align: center;
            padding: var(--espacio-8) var(--espacio-6);
            font-size: var(--tam-xs);
            color: var(--color-texto-tenue);
            border-top: 1px solid var(--color-borde);
        }

        @media (max-width: 860px) {
            .home-hero { grid-template-columns: 1fr; padding-top: var(--espacio-8); }
            .home-features { grid-template-columns: 1fr; }
        }

        /* ── Modal de login ─────────────────────────────────────────────── */
        .modal-fondo {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .55);
            backdrop-filter: blur(2px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: var(--espacio-6);
            z-index: 100;
        }
        .modal-fondo.abierto { display: flex; }
        .modal-caja {
            position: relative;
            background: var(--color-blanco);
            border-radius: var(--radio-xl);
            box-shadow: var(--sombra-lg);
            padding: var(--espacio-10);
            width: 100%;
            max-width: 420px;
            animation: modal-aparecer .18s ease-out;
        }
        @keyframes modal-aparecer {
            from { opacity: 0; transform: translateY(8px) scale(.98); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        .modal-cerrar {
            position: absolute;
            top: var(--espacio-4);
            right: var(--espacio-4);
            width: 32px; height: 32px;
            border: none;
            background: transparent;
            border-radius: var(--radio-sm, 6px);
            color: var(--color-texto-tenue);
            cursor: pointer;
            display: flex; align-items: center; justify-content: center;
        }
        .modal-cerrar:hover { background: var(--color-fondo); color: var(--color-texto); }

        .login-campo-icono { position: relative; }
        .login-campo-icono > svg {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            color: var(--color-texto-tenue); pointer-events: none;
        }
        .login-campo-icono .form-control { padding-left: 42px; padding-right: 42px; }
        .login-toggle-clave {
            position: absolute; right: 6px; top: 50%; transform: translateY(-50%);
            width: 30px; height: 30px; background: none; border: none;
            border-radius: var(--radio-sm, 6px); color: var(--color-texto-tenue);
            padding: 0; cursor: pointer; display: flex; align-items: center; justify-content: center;
            transition: background var(--transicion), color var(--transicion);
        }
        .login-toggle-clave svg { pointer-events: none; }
        .login-toggle-clave:hover { color: var(--color-primario); background: var(--color-primario-claro, #eafbe0); }
    </style>
</head>
<body>

<nav class="home-nav">
    <div class="home-nav__marca">
        <div class="home-nav__logo">
            <svg width="22" height="22" viewBox="0 0 40 40" fill="none">
                <path d="M8 30 L20 10 L32 30 Z" fill="white" opacity="0.95"/>
                <rect x="14" y="23" width="12" height="3.5" rx="1.75" fill="white"/>
            </svg>
        </div>
        <div>
            <div class="home-nav__titulo">Juicios Evaluativos</div>
            <div class="home-nav__sub">Sistema de Gestión — SENA</div>
        </div>
    </div>
    <?php if ($haySesion): ?>
        <a href="/public/index.php" class="btn btn-primario">
            Ir al panel
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg>
        </a>
    <?php else: ?>
        <button type="button" class="btn btn-primario" onclick="abrirModalLogin()">
            Iniciar sesión
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
        </button>
    <?php endif; ?>
</nav>

<section class="home-hero">
    <div>
        <span class="home-hero__badge">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            Formación profesional integral
        </span>
        <h1>Gestiona los <span>juicios evaluativos</span> de tus aprendices en un solo lugar</h1>
        <p>
            Reemplaza los reportes planos en Excel por una base de datos relacional con interfaz web:
            registra aprendices, fichas, competencias y resultados, y sigue el avance académico en
            tiempo real con reportes y analítica de deserción.
        </p>
        <div class="home-hero__acciones">
            <?php if ($haySesion): ?>
                <a href="/public/index.php" class="btn btn-primario btn-lg">Ir al panel</a>
            <?php else: ?>
                <button type="button" class="btn btn-primario btn-lg" onclick="abrirModalLogin()">Iniciar sesión</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="home-hero__panel">
        <h3>Qué encontrarás dentro</h3>

        <div class="home-stat">
            <div class="home-stat__icono">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
            <div>
                <div class="home-stat__titulo">Aprendices y fichas</div>
                <div class="home-stat__desc">Matrícula, traslados y estado académico</div>
            </div>
        </div>

        <div class="home-stat">
            <div class="home-stat__icono">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            </div>
            <div>
                <div class="home-stat__titulo">Juicios evaluativos</div>
                <div class="home-stat__desc">Registro por competencia y resultado</div>
            </div>
        </div>

        <div class="home-stat">
            <div class="home-stat__icono">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            </div>
            <div>
                <div class="home-stat__titulo">Reportes y analítica</div>
                <div class="home-stat__desc">Avance, aprobación y deserción en vivo</div>
            </div>
        </div>
    </div>
</section>

<section class="home-features">
    <div class="home-feature">
        <div class="home-feature__icono">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        </div>
        <h3>Importación masiva</h3>
        <p>Carga aprendices por CSV o procesa directamente los reportes de Sofía Plus y el Proyecto Formativo.</p>
    </div>
    <div class="home-feature">
        <div class="home-feature__icono">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        </div>
        <h3>Acceso por roles</h3>
        <p>Perfiles de administrador y evaluador, con control de sesión y recuperación de contraseña.</p>
    </div>
    <div class="home-feature">
        <div class="home-feature__icono">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 1 7 7c0 2.5-1.3 4.7-3.3 6H8.3A7 7 0 0 1 12 2z"/></svg>
        </div>
        <h3>Análisis de deserción</h3>
        <p>Identifica en qué punto de la formación se retiran los aprendices y por qué competencia.</p>
    </div>
</section>

<footer class="home-footer">
    &copy; <?= date('Y') ?> SENA — Sistema de Gestión de Juicios Evaluativos
</footer>

<!-- ── Modal de login ────────────────────────────────────────────────── -->
<div class="modal-fondo" id="modalLogin" role="dialog" aria-modal="true" aria-labelledby="modalLoginTitulo">
    <div class="modal-caja">
        <button type="button" class="modal-cerrar" onclick="cerrarModalLogin()" aria-label="Cerrar">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>

        <div class="login-logo">
            <div class="login-logo__circulo">
                <svg width="36" height="36" viewBox="0 0 40 40" fill="none">
                    <path d="M8 30 L20 10 L32 30 Z" fill="white" opacity="0.95"/>
                    <rect x="14" y="23" width="12" height="3.5" rx="1.75" fill="white"/>
                </svg>
            </div>
            <div>
                <div class="login-logo__titulo" id="modalLoginTitulo">Juicios Evaluativos</div>
                <div class="login-logo__sub">Sistema de Gestión — SENA</div>
            </div>
        </div>

        <?php if ($error !== ''): ?>
        <div class="alerta alerta-error" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <?= escapar($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="/" novalidate id="formLoginModal">

            <div class="form-grupo">
                <label class="form-etiqueta" for="modalEmail">
                    Correo electrónico <span class="requerido">*</span>
                </label>
                <div class="login-campo-icono">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                        <polyline points="22,6 12,13 2,6"/>
                    </svg>
                    <input
                        type="email"
                        id="modalEmail"
                        name="email"
                        class="form-control<?= $error !== '' ? ' error-campo' : '' ?>"
                        value="<?= escapar($emailPrevio) ?>"
                        placeholder="correo@sena.edu.co"
                        autocomplete="email"
                        required
                    >
                </div>
            </div>

            <div class="form-grupo">
                <label class="form-etiqueta" for="modalClave">
                    Contraseña <span class="requerido">*</span>
                </label>
                <div class="login-campo-icono">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    <input
                        type="password"
                        id="modalClave"
                        name="clave"
                        class="form-control<?= $error !== '' ? ' error-campo' : '' ?>"
                        placeholder="••••••••"
                        autocomplete="current-password"
                        required
                    >
                    <button type="button" class="login-toggle-clave" id="btnToggleClaveModal" aria-label="Mostrar contraseña">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="mt-6">
                <button type="submit" class="btn btn-primario btn-lg btn-bloque">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                        <polyline points="10 17 15 12 10 7"/>
                        <line x1="15" y1="12" x2="3" y2="12"/>
                    </svg>
                    Ingresar al sistema
                </button>
            </div>

            <div style="text-align:center; margin-top:1rem;">
                <a href="/public/recuperar_clave.php" class="texto-sm">¿Olvidaste tu contraseña?</a>
            </div>

        </form>
    </div>
</div>

<script>
(function () {
    const modal      = document.getElementById('modalLogin');
    const btnToggle   = document.getElementById('btnToggleClaveModal');
    const inputClave  = document.getElementById('modalClave');

    window.abrirModalLogin = function () {
        modal.classList.add('abierto');
        document.getElementById('modalEmail').focus();
    };
    window.cerrarModalLogin = function () {
        modal.classList.remove('abierto');
    };

    modal.addEventListener('click', function (e) {
        if (e.target === modal) cerrarModalLogin();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('abierto')) cerrarModalLogin();
    });

    if (btnToggle && inputClave) {
        btnToggle.addEventListener('click', function () {
            const visible = inputClave.type === 'text';
            inputClave.type = visible ? 'password' : 'text';
            btnToggle.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
        });
    }

    <?php if ($abrirModal): ?>
    abrirModalLogin();
    <?php endif; ?>
}());
</script>

</body>
</html>
