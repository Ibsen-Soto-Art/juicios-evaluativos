<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Ficha.php';

requerirLogin();

$modelo     = new Ficha();
$numeroFicha = cadenaDesde($_GET, 'id', 20);

if ($numeroFicha === '') {
    mensajeFlash('error', 'Número de ficha no especificado.');
    redirigir('/modulos/fichas/listar.php');
}

$ficha = $modelo->obtenerPorId($numeroFicha);
if (!$ficha) {
    mensajeFlash('error', 'La ficha no existe.');
    redirigir('/modulos/fichas/listar.php');
}

$errores = [];
$datos   = $ficha;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['estadoFicha']  = cadenaDesde($_POST, 'estadoFicha', 20);
    $datos['etapa']        = cadenaDesde($_POST, 'etapa', 20);
    $datos['jornada']      = cadenaDesde($_POST, 'jornada', 20);
    $datos['modalidad']    = cadenaDesde($_POST, 'modalidad', 30);
    $datos['fechaInicio']  = cadenaDesde($_POST, 'fechaInicio', 10);
    $datos['fechaFin']     = cadenaDesde($_POST, 'fechaFin', 10);
    $datos['idPrograma']   = cadenaDesde($_POST, 'idPrograma', 10);
    $datos['idRegional']   = cadenaDesde($_POST, 'idRegional', 10);

    if ($datos['estadoFicha'] === '') $errores['estadoFicha'] = 'Selecciona el estado.';
    if ($datos['idPrograma']  === '') $errores['idPrograma']  = 'Selecciona el programa.';

    if (empty($errores)) {
        if ($modelo->actualizar($numeroFicha, $datos)) {
            mensajeFlash('exito', 'Ficha actualizada correctamente.');
            redirigir('/modulos/fichas/listar.php');
        } else {
            $errores['general'] = 'No se pudo actualizar la ficha.';
        }
    }
}

$programas   = $modelo->programas();
$regionales  = $modelo->regionales();
$estados     = $modelo->estadosFicha();
$etapas      = $modelo->etapas();
$jornadas    = $modelo->jornadas();
$modalidades = $modelo->modalidades();

$titulo = 'Editar ficha';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Editar ficha</h2>
        <p>Modificando ficha: <strong><?= escapar($numeroFicha) ?></strong></p>
    </div>
    <a href="/modulos/fichas/listar.php" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        Volver
    </a>
</div>

<?php if (!empty($errores['general'])): ?>
    <div class="alerta alerta-error"><?= escapar($errores['general']) ?></div>
<?php endif; ?>

<div class="tarjeta">
    <div class="tarjeta-cabecera">
        <h2>Datos de la ficha</h2>
        <span class="badge badge-info"><?= escapar($numeroFicha) ?></span>
    </div>
    <div class="tarjeta-cuerpo">
        <form method="POST" action="" novalidate id="formFicha">
            <div class="form-grid form-grid-2">

                <div class="form-grupo">
                    <label class="form-etiqueta">Número de ficha</label>
                    <input type="text" class="form-control" value="<?= escapar($numeroFicha) ?>" disabled>
                    <span class="form-ayuda">El número de ficha no se puede modificar.</span>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="estadoFicha">Estado <span class="requerido">*</span></label>
                    <select id="estadoFicha" name="estadoFicha"
                            class="form-control <?= isset($errores['estadoFicha'])?'error-campo':'' ?>" required>
                        <option value="">Seleccionar…</option>
                        <?php foreach ($estados as $e): ?>
                            <option value="<?= $e ?>" <?= $datos['estadoFicha']===$e?'selected':'' ?>><?= escapar($e) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errores['estadoFicha'])): ?>
                        <span class="form-error"><?= escapar($errores['estadoFicha']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-grupo" style="grid-column:1/-1;">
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

                <div class="form-grupo">
                    <label class="form-etiqueta" for="etapa">Etapa</label>
                    <select id="etapa" name="etapa" class="form-control">
                        <option value="">Sin especificar</option>
                        <?php foreach ($etapas as $e): ?>
                            <option value="<?= $e ?>" <?= $datos['etapa']===$e?'selected':'' ?>><?= escapar($e) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="jornada">Jornada</label>
                    <select id="jornada" name="jornada" class="form-control">
                        <option value="">Sin especificar</option>
                        <?php foreach ($jornadas as $j): ?>
                            <option value="<?= $j ?>" <?= $datos['jornada']===$j?'selected':'' ?>><?= escapar($j) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="modalidad">Modalidad</label>
                    <select id="modalidad" name="modalidad" class="form-control">
                        <option value="">Sin especificar</option>
                        <?php foreach ($modalidades as $m): ?>
                            <option value="<?= $m ?>" <?= $datos['modalidad']===$m?'selected':'' ?>><?= escapar($m) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="idRegional">Regional</label>
                    <select id="idRegional" name="idRegional" class="form-control">
                        <option value="">Sin asignar</option>
                        <?php foreach ($regionales as $r): ?>
                            <option value="<?= $r['idRegional'] ?>"
                                <?= $datos['idRegional']==$r['idRegional']?'selected':'' ?>>
                                <?= escapar($r['nombreRegional'].' ('.$r['departamento'].')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="fechaInicio">Fecha de inicio</label>
                    <input type="date" id="fechaInicio" name="fechaInicio" class="form-control"
                           value="<?= escapar($datos['fechaInicio'] ?? '') ?>">
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="fechaFin">Fecha de fin</label>
                    <input type="date" id="fechaFin" name="fechaFin" class="form-control"
                           value="<?= escapar($datos['fechaFin'] ?? '') ?>">
                </div>

            </div>
            <div class="form-acciones">
                <button type="submit" class="btn btn-primario">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                    Guardar cambios
                </button>
                <a href="/modulos/fichas/listar.php" class="btn btn-secundario">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
