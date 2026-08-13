<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/ResultadoAprendizaje.php';
require_once __DIR__ . '/../../modelos/Competencia.php';

requerirLogin();

$modelo     = new ResultadoAprendizaje();
$modeloComp = new Competencia();
$id         = enteroDesde($_GET, 'id');

if ($id === 0) {
    mensajeFlash('error', 'ID no especificado.');
    redirigir('/modulos/resultados/listar.php');
}

$resultado = $modelo->obtenerPorId($id);
if (!$resultado) {
    mensajeFlash('error', 'El resultado no existe.');
    redirigir('/modulos/resultados/listar.php');
}

$errores = [];
$datos   = $resultado;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['codigoResultado']            = cadenaDesde($_POST, 'codigoResultado', 30);
    $datos['nombreResultadoAprendizaje'] = cadenaDesde($_POST, 'nombreResultadoAprendizaje', 500);
    $datos['idCompetencia']              = cadenaDesde($_POST, 'idCompetencia', 10);

    if ($datos['codigoResultado']            === '') $errores['codigoResultado']            = 'El código es obligatorio.';
    if ($datos['nombreResultadoAprendizaje'] === '') $errores['nombreResultadoAprendizaje'] = 'El nombre es obligatorio.';
    if ($datos['idCompetencia']              === '') $errores['idCompetencia']              = 'Selecciona la competencia.';

    if (empty($errores)) {
        if ($modelo->actualizar($id, $datos)) {
            mensajeFlash('exito', 'Resultado actualizado correctamente.');
            redirigir('/modulos/resultados/listar.php');
        } else {
            $errores['general'] = 'No se pudo actualizar el resultado.';
        }
    }
}

$competencias = $modeloComp->listarParaSelector();
$titulo       = 'Editar resultado de aprendizaje';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Editar resultado de aprendizaje</h2>
        <p>Modificando: <strong><?= escapar($resultado['codigoResultado']) ?></strong></p>
    </div>
    <a href="/modulos/resultados/listar.php" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        Volver
    </a>
</div>

<?php if (!empty($errores['general'])): ?>
    <div class="alerta alerta-error"><?= escapar($errores['general']) ?></div>
<?php endif; ?>

<div class="tarjeta" style="max-width:720px;">
    <div class="tarjeta-cabecera"><h2>Datos del resultado</h2></div>
    <div class="tarjeta-cuerpo">
        <form method="POST" action="" novalidate id="formResultado">

            <div class="form-grupo">
                <label class="form-etiqueta" for="idCompetencia">Competencia <span class="requerido">*</span></label>
                <select id="idCompetencia" name="idCompetencia"
                        class="form-control <?= isset($errores['idCompetencia'])?'error-campo':'' ?>" required>
                    <option value="">Seleccionar…</option>
                    <?php foreach ($competencias as $c): ?>
                        <option value="<?= $c['idCompetencia'] ?>"
                            <?= $datos['idCompetencia']==$c['idCompetencia']?'selected':'' ?>>
                            <?= escapar($c['etiqueta']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errores['idCompetencia'])): ?>
                    <span class="form-error"><?= escapar($errores['idCompetencia']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-grupo">
                <label class="form-etiqueta" for="codigoResultado">Código <span class="requerido">*</span></label>
                <input type="text" id="codigoResultado" name="codigoResultado"
                       class="form-control <?= isset($errores['codigoResultado'])?'error-campo':'' ?>"
                       value="<?= escapar($datos['codigoResultado']) ?>" maxlength="30" required>
                <?php if (isset($errores['codigoResultado'])): ?>
                    <span class="form-error"><?= escapar($errores['codigoResultado']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-grupo">
                <label class="form-etiqueta" for="nombreResultadoAprendizaje">Nombre <span class="requerido">*</span></label>
                <textarea id="nombreResultadoAprendizaje" name="nombreResultadoAprendizaje"
                          class="form-control <?= isset($errores['nombreResultadoAprendizaje'])?'error-campo':'' ?>"
                          maxlength="500" rows="3" required><?= escapar($datos['nombreResultadoAprendizaje']) ?></textarea>
                <?php if (isset($errores['nombreResultadoAprendizaje'])): ?>
                    <span class="form-error"><?= escapar($errores['nombreResultadoAprendizaje']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-acciones">
                <button type="submit" class="btn btn-primario">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                    Guardar cambios
                </button>
                <a href="/modulos/resultados/listar.php" class="btn btn-secundario">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
