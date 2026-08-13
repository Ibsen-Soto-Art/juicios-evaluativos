<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Usuario.php';

requerirLogin();

$modelo = new Usuario();
$id     = idUsuarioActual();
$perfil = $modelo->obtenerPorId($id);

if (!$perfil) {
    cerrarSesion();
}

$erroresDatos = [];
$erroresClave = [];
$email        = $perfil['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'datos') {
    $email = cadenaDesde($_POST, 'email', 150);

    if ($email === '') {
        $erroresDatos['email'] = 'El correo es obligatorio.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erroresDatos['email'] = 'El formato del correo no es válido.';
    } else {
        $existente = $modelo->obtenerPorEmail($email);
        if ($existente && (int)$existente['idUsuario'] !== $id) {
            $erroresDatos['email'] = 'Ese correo ya está en uso por otra cuenta.';
        }
    }

    if (empty($erroresDatos)) {
        $modelo->actualizarPerfil($id, $email, $perfil['rol']);
        $_SESSION['usuario']['email'] = $email;
        mensajeFlash('exito', 'Perfil actualizado correctamente.');
        redirigir('/modulos/perfiles/mi_perfil.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'clave') {
    $claveActual   = cadenaDesde($_POST, 'claveActual', 100);
    $claveNueva    = cadenaDesde($_POST, 'claveNueva', 100);
    $claveConfirma = cadenaDesde($_POST, 'claveConfirma', 100);

    if (!$modelo->verificarClaveActual($id, $claveActual)) {
        $erroresClave['claveActual'] = 'La contraseña actual no es correcta.';
    }
    if (strlen($claveNueva) < 8) {
        $erroresClave['claveNueva'] = 'La nueva contraseña debe tener al menos 8 caracteres.';
    } elseif ($claveNueva !== $claveConfirma) {
        $erroresClave['claveConfirma'] = 'Las contraseñas no coinciden.';
    }

    if (empty($erroresClave)) {
        $modelo->actualizarClave($id, $claveNueva);
        mensajeFlash('exito', 'Contraseña actualizada correctamente.');
        redirigir('/modulos/perfiles/mi_perfil.php');
    }
}

$titulo = 'Mi perfil';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div><h2>Mi perfil</h2><p>Actualiza tus datos de acceso</p></div>
    <a href="/modulos/perfiles/ver.php?id=<?= $id ?>" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        Volver
    </a>
</div>

<div class="tarjeta">
    <div class="tarjeta-cabecera"><h2>Correo electrónico</h2></div>
    <div class="tarjeta-cuerpo">
        <form method="POST" action="" novalidate>
            <input type="hidden" name="accion" value="datos">
            <div class="form-grupo">
                <label class="form-etiqueta" for="email">Correo electrónico <span class="requerido">*</span></label>
                <input type="email" id="email" name="email"
                       class="form-control <?= isset($erroresDatos['email'])?'error-campo':'' ?>"
                       value="<?= escapar($email) ?>" maxlength="150" required>
                <?php if (isset($erroresDatos['email'])): ?>
                    <span class="form-error"><?= escapar($erroresDatos['email']) ?></span>
                <?php endif; ?>
            </div>
            <div class="form-acciones">
                <button type="submit" class="btn btn-primario">Guardar correo</button>
            </div>
        </form>
    </div>
</div>

<div class="tarjeta" style="margin-top:1.5rem;">
    <div class="tarjeta-cabecera"><h2>Cambiar contraseña</h2></div>
    <div class="tarjeta-cuerpo">
        <form method="POST" action="" novalidate>
            <input type="hidden" name="accion" value="clave">
            <div class="form-grid form-grid-2">
                <div class="form-grupo" style="grid-column:1/-1;">
                    <label class="form-etiqueta" for="claveActual">Contraseña actual <span class="requerido">*</span></label>
                    <input type="password" id="claveActual" name="claveActual"
                           class="form-control <?= isset($erroresClave['claveActual'])?'error-campo':'' ?>"
                           autocomplete="current-password" required>
                    <?php if (isset($erroresClave['claveActual'])): ?>
                        <span class="form-error"><?= escapar($erroresClave['claveActual']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="form-grupo">
                    <label class="form-etiqueta" for="claveNueva">Nueva contraseña <span class="requerido">*</span></label>
                    <input type="password" id="claveNueva" name="claveNueva"
                           class="form-control <?= isset($erroresClave['claveNueva'])?'error-campo':'' ?>"
                           minlength="8" autocomplete="new-password" required>
                    <?php if (isset($erroresClave['claveNueva'])): ?>
                        <span class="form-error"><?= escapar($erroresClave['claveNueva']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="form-grupo">
                    <label class="form-etiqueta" for="claveConfirma">Confirmar nueva contraseña <span class="requerido">*</span></label>
                    <input type="password" id="claveConfirma" name="claveConfirma"
                           class="form-control <?= isset($erroresClave['claveConfirma'])?'error-campo':'' ?>"
                           minlength="8" autocomplete="new-password" required>
                    <?php if (isset($erroresClave['claveConfirma'])): ?>
                        <span class="form-error"><?= escapar($erroresClave['claveConfirma']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-acciones">
                <button type="submit" class="btn btn-primario">Actualizar contraseña</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
