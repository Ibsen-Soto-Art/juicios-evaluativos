<?php
/**
 * restablecer_clave.php — Define una nueva contraseña a partir de un token válido
 */
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../modelos/Usuario.php';

if (!empty($_SESSION['usuario'])) {
    redirigir('/public/index.php');
}

$modelo = new Usuario();
$token  = cadenaDesde($_GET + $_POST, 'token', 64);
$error  = '';
$exito  = false;

$idUsuario = $token !== '' ? $modelo->validarTokenReset($token) : null;

if ($token === '' || $idUsuario === null) {
    $error = 'El enlace de restablecimiento no es válido o ya expiró. Solicita uno nuevo.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clave        = cadenaDesde($_POST, 'clave', 100);
    $claveConfirma = cadenaDesde($_POST, 'claveConfirma', 100);

    if (strlen($clave) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($clave !== $claveConfirma) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $modelo->actualizarClave($idUsuario, $clave);
        $exito = true;
    }
}

$titulo = 'Restablecer contraseña';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer contraseña — Juicios Evaluativos</title>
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
                <div class="login-logo__titulo">Nueva contraseña</div>
                <div class="login-logo__sub">Sistema de Gestión — SENA</div>
            </div>
        </div>

        <?php if ($exito): ?>

            <div class="alerta alerta-exito" role="alert">
                Tu contraseña se actualizó correctamente. Ya puedes iniciar sesión.
            </div>
            <div style="text-align:center; margin-top:1.5rem;">
                <a href="/public/login.php" class="btn btn-primario btn-bloque">Ir a iniciar sesión</a>
            </div>

        <?php elseif ($idUsuario === null): ?>

            <div class="alerta alerta-error" role="alert"><?= escapar($error) ?></div>
            <div style="text-align:center; margin-top:1.5rem;">
                <a href="/public/recuperar_clave.php" class="btn btn-primario btn-bloque">Solicitar nuevo enlace</a>
            </div>

        <?php else: ?>

            <?php if ($error !== ''): ?>
            <div class="alerta alerta-error" role="alert"><?= escapar($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="?token=<?= urlencode($token) ?>" novalidate>
                <div class="form-grupo">
                    <label class="form-etiqueta" for="clave">Nueva contraseña <span class="requerido">*</span></label>
                    <input type="password" id="clave" name="clave" class="form-control"
                           minlength="8" placeholder="Mínimo 8 caracteres" autocomplete="new-password" required autofocus>
                </div>
                <div class="form-grupo">
                    <label class="form-etiqueta" for="claveConfirma">Confirmar contraseña <span class="requerido">*</span></label>
                    <input type="password" id="claveConfirma" name="claveConfirma" class="form-control"
                           minlength="8" placeholder="Repite la contraseña" autocomplete="new-password" required>
                </div>
                <div class="mt-6">
                    <button type="submit" class="btn btn-primario btn-lg btn-bloque">Guardar nueva contraseña</button>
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
