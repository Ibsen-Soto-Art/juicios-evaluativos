<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Usuario.php';

requerirLogin();

if (rolActual() !== 'admin') {
    mensajeFlash('error', 'No tienes permisos para crear usuarios.');
    redirigir('/modulos/perfiles/listar.php');
}

$modelo  = new Usuario();
$errores = [];
$datos   = ['documentoFuncionario' => '', 'email' => '', 'rol' => 'evaluador'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['documentoFuncionario'] = cadenaDesde($_POST, 'documentoFuncionario', 20);
    $datos['email']                = cadenaDesde($_POST, 'email', 150);
    $datos['rol']                  = cadenaDesde($_POST, 'rol', 20);
    $clave                         = cadenaDesde($_POST, 'clave', 100);

    if ($datos['email'] === '') {
        $errores['email'] = 'El correo es obligatorio.';
    } elseif (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = 'El formato del correo no es válido.';
    } elseif ($modelo->obtenerPorEmail($datos['email'])) {
        $errores['email'] = 'Ya existe una cuenta con ese correo.';
    }

    if (!in_array($datos['rol'], ['admin', 'evaluador'], true)) {
        $errores['rol'] = 'Selecciona un rol válido.';
    }

    if (strlen($clave) < 8) {
        $errores['clave'] = 'La contraseña debe tener al menos 8 caracteres.';
    }

    if (empty($errores)) {
        $modelo->crear([
            'documentoFuncionario' => $datos['documentoFuncionario'],
            'email'                => $datos['email'],
            'clave'                => $clave,
            'rol'                  => $datos['rol'],
        ]);
        mensajeFlash('exito', 'Usuario creado exitosamente.');
        redirigir('/modulos/perfiles/listar.php');
    }
}

$funcionarios = $modelo->funcionariosSinCuenta();
$titulo       = 'Nuevo usuario';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div><h2>Nuevo usuario</h2><p>Crea una cuenta de acceso al panel</p></div>
    <a href="/modulos/perfiles/listar.php" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        Volver
    </a>
</div>

<div class="tarjeta">
    <div class="tarjeta-cabecera"><h2>Datos de la cuenta</h2></div>
    <div class="tarjeta-cuerpo">
        <form method="POST" action="" novalidate>
            <div class="form-grid form-grid-2">

                <div class="form-grupo" style="grid-column:1/-1;">
                    <label class="form-etiqueta" for="documentoFuncionario">Funcionario asociado (opcional)</label>
                    <select id="documentoFuncionario" name="documentoFuncionario" class="form-control">
                        <option value="">Sin vincular a un funcionario…</option>
                        <?php foreach ($funcionarios as $f): ?>
                            <option value="<?= escapar($f['documentoFuncionario']) ?>"
                                <?= $datos['documentoFuncionario']===$f['documentoFuncionario']?'selected':'' ?>>
                                <?= escapar($f['nombreCompleto']) ?> — <?= escapar($f['documentoFuncionario']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="email">Correo electrónico <span class="requerido">*</span></label>
                    <input type="email" id="email" name="email"
                           class="form-control <?= isset($errores['email'])?'error-campo':'' ?>"
                           value="<?= escapar($datos['email']) ?>" maxlength="150" required>
                    <?php if (isset($errores['email'])): ?>
                        <span class="form-error"><?= escapar($errores['email']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="rol">Rol <span class="requerido">*</span></label>
                    <select id="rol" name="rol" class="form-control <?= isset($errores['rol'])?'error-campo':'' ?>" required>
                        <option value="evaluador" <?= $datos['rol']==='evaluador'?'selected':'' ?>>Evaluador</option>
                        <option value="admin" <?= $datos['rol']==='admin'?'selected':'' ?>>Administrador</option>
                    </select>
                    <?php if (isset($errores['rol'])): ?>
                        <span class="form-error"><?= escapar($errores['rol']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-grupo" style="grid-column:1/-1;">
                    <label class="form-etiqueta" for="clave">Contraseña inicial <span class="requerido">*</span></label>
                    <input type="password" id="clave" name="clave"
                           class="form-control <?= isset($errores['clave'])?'error-campo':'' ?>"
                           minlength="8" placeholder="Mínimo 8 caracteres" autocomplete="new-password" required>
                    <?php if (isset($errores['clave'])): ?>
                        <span class="form-error"><?= escapar($errores['clave']) ?></span>
                    <?php endif; ?>
                </div>

            </div>
            <div class="form-acciones">
                <button type="submit" class="btn btn-primario">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                    Crear usuario
                </button>
                <a href="/modulos/perfiles/listar.php" class="btn btn-secundario">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
