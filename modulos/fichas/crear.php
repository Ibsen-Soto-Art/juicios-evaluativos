<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Ficha.php';

requerirLogin();

$modelo  = new Ficha();
$errores = [];
$datos   = [
    'numeroFicha' => '', 'estadoFicha'  => '', 'etapa'      => '',
    'jornada'     => '', 'modalidad'    => '', 'fechaInicio' => '',
    'fechaFin'    => '', 'idPrograma'   => '', 'idRegional'  => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['numeroFicha']  = cadenaDesde($_POST, 'numeroFicha', 20);
    $datos['estadoFicha']  = cadenaDesde($_POST, 'estadoFicha', 20);
    $datos['etapa']        = cadenaDesde($_POST, 'etapa', 20);
    $datos['jornada']      = cadenaDesde($_POST, 'jornada', 20);
    $datos['modalidad']    = cadenaDesde($_POST, 'modalidad', 30);
    $datos['fechaInicio']  = cadenaDesde($_POST, 'fechaInicio', 10);
    $datos['fechaFin']     = cadenaDesde($_POST, 'fechaFin', 10);
    $datos['idPrograma']   = cadenaDesde($_POST, 'idPrograma', 10);
    $datos['idRegional']   = cadenaDesde($_POST, 'idRegional', 10);

    if ($datos['numeroFicha'] === '')
        $errores['numeroFicha'] = 'El número de ficha es obligatorio.';
    elseif (!preg_match('/^\d{4,10}$/', $datos['numeroFicha']))
        $errores['numeroFicha'] = 'El número de ficha debe contener entre 4 y 10 dígitos.';

    if ($datos['estadoFicha'] === '') $errores['estadoFicha'] = 'Selecciona el estado.';
    if ($datos['idPrograma']  === '') $errores['idPrograma']  = 'Selecciona el programa.';

    if ($datos['fechaInicio'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $datos['fechaInicio']))
        $errores['fechaInicio'] = 'Formato de fecha inválido.';

    if ($datos['fechaFin'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $datos['fechaFin']))
        $errores['fechaFin'] = 'Formato de fecha inválido.';

    if (empty($errores)) {
        if ($modelo->crear($datos)) {
            mensajeFlash('exito', 'Ficha ' . $datos['numeroFicha'] . ' creada exitosamente.');
            redirigir('/modulos/fichas/listar.php');
        } else {
            $errores['general'] = 'No se pudo crear la ficha. Verifica que el número no esté en uso.';
        }
    }
}

$programas  = $modelo->programas();
$regionales = $modelo->regionales();
$estados    = $modelo->estadosFicha();
$etapas     = $modelo->etapas();
$jornadas   = $modelo->jornadas();
$modalidades = $modelo->modalidades();

$titulo = 'Nueva ficha';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div><h2>Nueva ficha</h2><p>Registra un nuevo grupo de formación</p></div>
    <a href="/modulos/fichas/listar.php" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        Volver
    </a>
</div>

<?php if (!empty($errores['general'])): ?>
    <div class="alerta alerta-error"><?= escapar($errores['general']) ?></div>
<?php endif; ?>

<div class="tarjeta">
    <div class="tarjeta-cabecera"><h2>Datos de la ficha</h2></div>
    <div class="tarjeta-cuerpo">
        <form method="POST" action="" novalidate id="formFicha">
            <div class="form-grid form-grid-2">

                <div class="form-grupo">
                    <label class="form-etiqueta" for="numeroFicha">Número de ficha <span class="requerido">*</span></label>
                    <input type="text" id="numeroFicha" name="numeroFicha"
                           class="form-control <?= isset($errores['numeroFicha'])?'error-campo':'' ?>"
                           value="<?= escapar($datos['numeroFicha']) ?>"
                           maxlength="10" pattern="\d{4,10}" placeholder="Ej: 2750123" required>
                    <?php if (isset($errores['numeroFicha'])): ?>
                        <span class="form-error"><?= escapar($errores['numeroFicha']) ?></span>
                    <?php endif; ?>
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
                    <input type="date" id="fechaInicio" name="fechaInicio"
                           class="form-control <?= isset($errores['fechaInicio'])?'error-campo':'' ?>"
                           value="<?= escapar($datos['fechaInicio']) ?>">
                    <?php if (isset($errores['fechaInicio'])): ?>
                        <span class="form-error"><?= escapar($errores['fechaInicio']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="fechaFin">Fecha de fin</label>
                    <input type="date" id="fechaFin" name="fechaFin"
                           class="form-control <?= isset($errores['fechaFin'])?'error-campo':'' ?>"
                           value="<?= escapar($datos['fechaFin']) ?>">
                    <?php if (isset($errores['fechaFin'])): ?>
                        <span class="form-error"><?= escapar($errores['fechaFin']) ?></span>
                    <?php endif; ?>
                </div>

            </div>
            <div class="form-acciones">
                <button type="submit" class="btn btn-primario">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                    Guardar ficha
                </button>
                <a href="/modulos/fichas/listar.php" class="btn btn-secundario">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
