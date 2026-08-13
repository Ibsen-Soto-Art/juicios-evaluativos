<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Competencia.php';

requerirLogin();

$modelo = new Competencia();
$id     = enteroDesde($_GET, 'id');

if ($id === 0) {
    mensajeFlash('error', 'ID de competencia no especificado.');
    redirigir('/modulos/competencias/listar.php');
}

$competencia = $modelo->obtenerPorId($id);
if (!$competencia) {
    mensajeFlash('error', 'La competencia no existe.');
    redirigir('/modulos/competencias/listar.php');
}

$errores = [];
$datos   = $competencia;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['codigoCompetencia'] = cadenaDesde($_POST, 'codigoCompetencia', 30);
    $datos['nombreCompetencia'] = cadenaDesde($_POST, 'nombreCompetencia', 255);
    $datos['idPrograma']        = cadenaDesde($_POST, 'idPrograma', 10);

    if ($datos['codigoCompetencia'] === '') $errores['codigoCompetencia'] = 'El código es obligatorio.';
    if ($datos['nombreCompetencia'] === '') $errores['nombreCompetencia'] = 'El nombre es obligatorio.';
    if ($datos['idPrograma']        === '') $errores['idPrograma']        = 'Selecciona el programa.';

    if (empty($errores)) {
        if ($modelo->actualizar($id, $datos)) {
            mensajeFlash('exito', 'Competencia actualizada correctamente.');
            redirigir('/modulos/competencias/listar.php');
        } else {
            $errores['general'] = 'No se pudo actualizar la competencia.';
        }
    }
}

$programas = $modelo->programas();
$titulo    = 'Editar competencia';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Editar competencia</h2>
        <p>Modificando: <strong><?= escapar($competencia['codigoCompetencia']) ?></strong></p>
    </div>
    <a href="/modulos/competencias/listar.php" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        Volver
    </a>
</div>

<?php if (!empty($errores['general'])): ?>
    <div class="alerta alerta-error"><?= escapar($errores['general']) ?></div>
<?php endif; ?>

<div class="tarjeta" style="max-width:720px;">
    <div class="tarjeta-cabecera"><h2>Datos de la competencia</h2></div>
    <div class="tarjeta-cuerpo">
        <form method="POST" action="" novalidate id="formCompetencia">

            <div class="form-grupo">
                <label class="form-etiqueta" for="idPrograma">Programa de formación <span class="requerido">*</span></label>
                <select id="idPrograma" name="idPrograma"
                        class="form-control <?= isset($errores['idPrograma'])?'error-campo':'' ?>" required>
                    <option value="">Seleccionar…</option>
                    <?php foreach ($programas as $p): ?>
                        <option value="<?= $p['idPrograma'] ?>"
                            <?= $datos['idPrograma']==$p['idPrograma']?'selected':'' ?>>
                            <?= escapar($p['nombrePrograma'].' ('.$p['nivel'].')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errores['idPrograma'])): ?>
                    <span class="form-error"><?= escapar($errores['idPrograma']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-grid form-grid-2">
                <div class="form-grupo">
                    <label class="form-etiqueta" for="codigoCompetencia">Código <span class="requerido">*</span></label>
                    <input type="text" id="codigoCompetencia" name="codigoCompetencia"
                           class="form-control <?= isset($errores['codigoCompetencia'])?'error-campo':'' ?>"
                           value="<?= escapar($datos['codigoCompetencia']) ?>"
                           maxlength="30" required>
                    <?php if (isset($errores['codigoCompetencia'])): ?>
                        <span class="form-error"><?= escapar($errores['codigoCompetencia']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-grupo" style="grid-column: 1 / -1;">
                    <label class="form-etiqueta" for="nombreCompetencia">Nombre <span class="requerido">*</span></label>
                    <input type="text" id="nombreCompetencia" name="nombreCompetencia"
                           class="form-control <?= isset($errores['nombreCompetencia'])?'error-campo':'' ?>"
                           value="<?= escapar($datos['nombreCompetencia']) ?>"
                           maxlength="255" required>
                    <?php if (isset($errores['nombreCompetencia'])): ?>
                        <span class="form-error"><?= escapar($errores['nombreCompetencia']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-acciones">
                <button type="submit" class="btn btn-primario">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                    Guardar cambios
                </button>
                <a href="/modulos/competencias/listar.php" class="btn btn-secundario">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
