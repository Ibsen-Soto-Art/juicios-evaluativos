<?php
/**
 * recuperar_clave.php — Solicitud de restablecimiento de contraseña
 *
 * No hay servidor SMTP configurado en este entorno, así que en vez de enviar
 * un correo el enlace de restablecimiento se muestra directamente en pantalla.
 * Para producción: reemplazar el bloque marcado por un envío real de correo.
 */
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../modelos/Usuario.php';

if (!empty($_SESSION['usuario'])) {
    redirigir('/public/index.php');
}

$error   = '';
$enlace  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = cadenaDesde($_POST, 'email', 150);

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Ingresa un correo electrónico válido.';
    } else {
        $modelo = new Usuario();
        $token  = $modelo->generarTokenReset($email);

        // Mensaje neutro: no revela si el correo existe o no en el sistema.
        if ($token !== null) {
            $enlace = urlBase() . 'restablecer_clave.php?token=' . urlencode($token);
        } else {
            $enlace = '';
        }
    }
}

$titulo = 'Recuperar contraseña';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña — Juicios Evaluativos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="login-fondo">
    <div class="login-caja">

        <div class="login-logo">
            <div class="login-logo__circulo">
                <svg width="36" height="36" viewBox="0 0 40 40" fill="none">
                    <path d="M8 30 L20 10 L32 30 Z" fill="white" opacity="0.95"/>
                    <rect x="14" y="23" width="12" height="3.5" rx="1.75" fill="white"/>
                </svg>
            </div>
            <div>
                <div class="login-logo__titulo">Recuperar contraseña</div>
                <div class="login-logo__sub">Sistema de Gestión — SENA</div>
            </div>
        </div>

        <?php if ($error !== ''): ?>
        <div class="alerta alerta-error" role="alert"><?= escapar($error) ?></div>
        <?php endif; ?>

        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === ''): ?>

            <div class="alerta alerta-exito" role="alert">
                Si el correo está registrado, se generó un enlace de restablecimiento válido por 1 hora.
            </div>

            <?php if ($enlace !== ''): ?>
            <!-- No hay SMTP configurado: el enlace se muestra aquí en vez de enviarse por correo -->
            <div class="tarjeta" style="margin-top:1rem;">
                <div class="tarjeta-cuerpo">
                    <p class="texto-sm texto-suave" style="margin-bottom:.5rem;">Enlace de restablecimiento (modo desarrollo):</p>
                    <p class="texto-sm" style="word-break:break-all;">
                        <a href="<?= escapar($enlace) ?>"><?= escapar($enlace) ?></a>
                    </p>
                </div>
            </div>
            <?php endif; ?>

            <div style="text-align:center; margin-top:1.5rem;">
                <a href="/public/login.php" class="btn btn-secundario">Volver a iniciar sesión</a>
            </div>

        <?php else: ?>

            <p class="texto-sm texto-suave" style="margin-bottom:1.25rem;">
                Ingresa tu correo electrónico y te generaremos un enlace para definir una nueva contraseña.
            </p>

            <form method="POST" action="" novalidate>
                <div class="form-grupo">
                    <label class="form-etiqueta" for="email">Correo electrónico <span class="requerido">*</span></label>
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

                <div class="mt-6">
                    <button type="submit" class="btn btn-primario btn-lg btn-bloque">Enviar enlace de restablecimiento</button>
                </div>

                <div style="text-align:center; margin-top:1rem;">
                    <a href="/public/login.php" class="texto-sm">Volver a iniciar sesión</a>
                </div>
            </form>

        <?php endif; ?>

        <div class="login-pie">
            &copy; <?= date('Y') ?> SENA — Sistema de Gestión de Juicios Evaluativos
        </div>

    </div>
</div>

</body>
</html>
