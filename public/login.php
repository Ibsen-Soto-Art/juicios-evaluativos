<?php
/**
 * login.php — Página de autenticación
 */
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

// Si ya hay sesión activa, ir al dashboard
if (!empty($_SESSION['usuario'])) {
    redirigir('/public/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = cadenaDesde($_POST, 'email', 150);
    $clave = cadenaDesde($_POST, 'clave', 100);

    if ($email === '' || $clave === '') {
        $error = 'Por favor completa todos los campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El formato del correo electrónico no es válido.';
    } elseif (iniciarSesion($email, $clave)) {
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
    <title>Iniciar sesión — Juicios Evaluativos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        /* Estilos exclusivos del login para no contaminar style.css */
        .login-campo-icono {
            position: relative;
        }
        .login-campo-icono > svg {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--color-texto-tenue);
            pointer-events: none;
        }
        .login-campo-icono .form-control {
            padding-left: 42px;
            padding-right: 42px;
        }
        .login-toggle-clave {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 30px;
            height: 30px;
            background: none;
            border: none;
            border-radius: var(--radio-sm, 6px);
            color: var(--color-texto-tenue);
            padding: 0;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background var(--transicion), color var(--transicion);
        }
        .login-toggle-clave svg {
            pointer-events: none;
        }
        .login-toggle-clave:hover {
            color: var(--color-primario);
            background: var(--color-primario-claro, #eafbe0);
        }
        .login-pie {
            margin-top: 2rem;
            text-align: center;
            font-size: 0.75rem;
            color: var(--color-texto-tenue);
        }
    </style>
</head>
<body>

<div class="login-fondo">
    <div class="login-caja">

        <!-- Logo -->
        <div class="login-logo">
            <div class="login-logo__circulo">
                <svg width="36" height="36" viewBox="0 0 40 40" fill="none">
                    <path d="M8 30 L20 10 L32 30 Z" fill="white" opacity="0.95"/>
                    <rect x="14" y="23" width="12" height="3.5" rx="1.75" fill="white"/>
                </svg>
            </div>
            <div>
                <div class="login-logo__titulo">Juicios Evaluativos</div>
                <div class="login-logo__sub">Sistema de Gestión — SENA</div>
            </div>
        </div>

        <!-- Mensaje de error -->
        <?php if ($error !== ''): ?>
        <div class="alerta alerta-error" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <?= escapar($error) ?>
        </div>
        <?php endif; ?>

        <!-- Formulario -->
        <form method="POST" action="" novalidate id="formLogin">

            <div class="form-grupo">
                <label class="form-etiqueta" for="email">
                    Correo electrónico <span class="requerido">*</span>
                </label>
                <div class="login-campo-icono">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                        <polyline points="22,6 12,13 2,6"/>
                    </svg>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control<?= $error !== '' ? ' error-campo' : '' ?>"
                        value="<?= escapar(cadenaDesde($_POST, 'email')) ?>"
                        placeholder="correo@sena.edu.co"
                        autocomplete="email"
                        required
                        autofocus
                    >
                </div>
            </div>

            <div class="form-grupo">
                <label class="form-etiqueta" for="clave">
                    Contraseña <span class="requerido">*</span>
                </label>
                <div class="login-campo-icono">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    <input
                        type="password"
                        id="clave"
                        name="clave"
                        class="form-control<?= $error !== '' ? ' error-campo' : '' ?>"
                        placeholder="••••••••"
                        autocomplete="current-password"
                        required
                    >
                    <button type="button" class="login-toggle-clave" id="btnToggleClave" aria-label="Mostrar contraseña">
                        <svg id="iconoOjo" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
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

        <div class="login-pie">
            &copy; <?= date('Y') ?> SENA — Sistema de Gestión de Juicios Evaluativos
        </div>

    </div>
</div>

<script>
(function () {
    // Toggle mostrar/ocultar contraseña
    const btnToggle = document.getElementById('btnToggleClave');
    const inputClave = document.getElementById('clave');

    if (btnToggle && inputClave) {
        btnToggle.addEventListener('click', function () {
            const visible = inputClave.type === 'text';
            inputClave.type = visible ? 'password' : 'text';
            btnToggle.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
        });
    }

    // Validación básica antes del submit
    const form = document.getElementById('formLogin');
    if (form) {
        form.addEventListener('submit', function (e) {
            const email = document.getElementById('email').value.trim();
            const clave = document.getElementById('clave').value;
            if (!email || !clave) {
                e.preventDefault();
                alert('Por favor completa todos los campos.');
            }
        });
    }
}());
</script>

</body>
</html>
