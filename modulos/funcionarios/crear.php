<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Funcionario.php';

requerirLogin();

$modelo  = new Funcionario();
$errores = [];
$datos   = ['documentoFuncionario' => '', 'idTipoDocumento' => '',
            'nombres' => '', 'apellidos' => '', 'email' => '', 'cargo' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['documentoFuncionario'] = cadenaDesde($_POST, 'documentoFuncionario', 20);
    $datos['idTipoDocumento']      = cadenaDesde($_POST, 'idTipoDocumento', 5);
    $datos['nombres']              = cadenaDesde($_POST, 'nombres', 100);
    $datos['apellidos']            = cadenaDesde($_POST, 'apellidos', 100);
    $datos['email']                = cadenaDesde($_POST, 'email', 150);
    $datos['cargo']                = cadenaDesde($_POST, 'cargo', 100);

    if ($datos['documentoFuncionario'] === '')
        $errores['documentoFuncionario'] = 'El documento es obligatorio.';
    elseif (!preg_match('/^\d{5,15}$/', $datos['documentoFuncionario']))
        $errores['documentoFuncionario'] = 'El documento debe tener entre 5 y 15 dígitos.';

    if ($datos['idTipoDocumento'] === '') $errores['idTipoDocumento'] = 'Selecciona el tipo de documento.';
    if ($datos['nombres']   === '')       $errores['nombres']   = 'Los nombres son obligatorios.';
    if ($datos['apellidos'] === '')       $errores['apellidos'] = 'Los apellidos son obligatorios.';
    if ($datos['email'] === '') {
        $errores['email'] = 'El correo es obligatorio.';
    } elseif (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = 'El formato del correo no es válido.';
    }

    if (empty($errores)) {
        if ($modelo->crear($datos)) {
            mensajeFlash('exito', 'Funcionario registrado exitosamente.');
            redirigir('/modulos/funcionarios/listar.php');
        } else {
            $errores['general'] = 'No se pudo guardar. Verifica que el documento o email no estén en uso.';
        }
    }
}

$tiposDoc = $modelo->tiposDocumento();
$titulo   = 'Nuevo funcionario';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div><h2>Nuevo funcionario</h2><p>Registra un instructor o evaluador</p></div>
    <a href="/modulos/funcionarios/listar.php" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        Volver
    </a>
</div>

<?php if (!empty($errores['general'])): ?>
    <div class="alerta alerta-error"><?= escapar($errores['general']) ?></div>
<?php endif; ?>

<div class="tarjeta">
    <div class="tarjeta-cabecera"><h2>Datos del funcionario</h2></div>
    <div class="tarjeta-cuerpo">
        <form method="POST" action="" novalidate id="formFuncionario">
            <div class="form-grid form-grid-2">

                <div class="form-grupo">
                    <label class="form-etiqueta" for="idTipoDocumento">Tipo de documento <span class="requerido">*</span></label>
                    <select id="idTipoDocumento" name="idTipoDocumento"
                            class="form-control <?= isset($errores['idTipoDocumento'])?'error-campo':'' ?>" required>
                        <option value="">Seleccionar…</option>
                        <?php foreach ($tiposDoc as $td): ?>
                            <option value="<?= $td['idTipoDocumento'] ?>"
                                <?= $datos['idTipoDocumento']==$td['idTipoDocumento']?'selected':'' ?>>
                                <?= escapar($td['sigla'].' — '.$td['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errores['idTipoDocumento'])): ?>
                        <span class="form-error"><?= escapar($errores['idTipoDocumento']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="documentoFuncionario">Número de documento <span class="requerido">*</span></label>
                    <input type="text" id="documentoFuncionario" name="documentoFuncionario"
                           class="form-control <?= isset($errores['documentoFuncionario'])?'error-campo':'' ?>"
                           value="<?= escapar($datos['documentoFuncionario']) ?>"
                           maxlength="15" pattern="\d{5,15}" required>
                    <?php if (isset($errores['documentoFuncionario'])): ?>
                        <span class="form-error"><?= escapar($errores['documentoFuncionario']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="nombres">Nombres <span class="requerido">*</span></label>
                    <input type="text" id="nombres" name="nombres"
                           class="form-control <?= isset($errores['nombres'])?'error-campo':'' ?>"
                           value="<?= escapar($datos['nombres']) ?>" maxlength="100" required>
                    <?php if (isset($errores['nombres'])): ?>
                        <span class="form-error"><?= escapar($errores['nombres']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="apellidos">Apellidos <span class="requerido">*</span></label>
                    <input type="text" id="apellidos" name="apellidos"
                           class="form-control <?= isset($errores['apellidos'])?'error-campo':'' ?>"
                           value="<?= escapar($datos['apellidos']) ?>" maxlength="100" required>
                    <?php if (isset($errores['apellidos'])): ?>
                        <span class="form-error"><?= escapar($errores['apellidos']) ?></span>
                    <?php endif; ?>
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
                    <label class="form-etiqueta" for="cargo">Cargo</label>
                    <input type="text" id="cargo" name="cargo" class="form-control"
                           value="<?= escapar($datos['cargo']) ?>"
                           placeholder="Ej: Instructor, Coordinador…" maxlength="100">
                </div>

            </div>
            <div class="form-acciones">
                <button type="submit" class="btn btn-primario">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                    Guardar funcionario
                </button>
                <a href="/modulos/funcionarios/listar.php" class="btn btn-secundario">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
