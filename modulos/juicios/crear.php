<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Juicio.php';

requerirLogin();

$modelo  = new Juicio();
$errores = [];
$datos   = [
    'documentoAprendiz'      => cadenaDesde($_GET, 'aprendiz', 20), // preselección desde ver.php
    'idResultadoAprendizaje' => '',
    'documentoFuncionario'   => '',
    'estadoJuicio'           => 'Por evaluar',
    'fechaHoraJuicio'        => date('Y-m-d\TH:i'),
    'observacion'            => '',
    'idCompetencia'          => '', // campo auxiliar para cascada
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['documentoAprendiz']      = cadenaDesde($_POST, 'documentoAprendiz', 20);
    $datos['idCompetencia']          = cadenaDesde($_POST, 'idCompetencia', 10);
    $datos['idResultadoAprendizaje'] = cadenaDesde($_POST, 'idResultadoAprendizaje', 10);
    $datos['documentoFuncionario']   = cadenaDesde($_POST, 'documentoFuncionario', 20);
    $datos['estadoJuicio']           = cadenaDesde($_POST, 'estadoJuicio', 20);
    $datos['fechaHoraJuicio']        = cadenaDesde($_POST, 'fechaHoraJuicio', 20);
    $datos['observacion']            = cadenaDesde($_POST, 'observacion', 1000);

    // Normalizar datetime-local → datetime MySQL
    $datos['fechaHoraJuicio'] = str_replace('T', ' ', $datos['fechaHoraJuicio']);

    if ($datos['documentoAprendiz']      === '') $errores['documentoAprendiz']      = 'Selecciona un aprendiz.';
    if ($datos['idCompetencia']          === '') $errores['idCompetencia']          = 'Selecciona la competencia.';
    if ($datos['idResultadoAprendizaje'] === '') $errores['idResultadoAprendizaje'] = 'Selecciona el resultado de aprendizaje.';
    if ($datos['documentoFuncionario']   === '') $errores['documentoFuncionario']   = 'Selecciona el funcionario evaluador.';
    if (!in_array($datos['estadoJuicio'], $modelo->estados(), true))
        $errores['estadoJuicio'] = 'Estado no válido.';

    if (empty($errores)) {
        if ($modelo->crear($datos)) {
            mensajeFlash('exito', 'Juicio evaluativo registrado correctamente.');
            // Retornar al detalle del aprendiz si viene de allí
            $retorno = cadenaDesde($_POST, 'retorno', 10);
            if ($retorno === 'aprendiz' && $datos['documentoAprendiz'] !== '') {
                redirigir('/modulos/aprendices/ver.php?id=' . urlencode($datos['documentoAprendiz']));
            }
            redirigir('/modulos/juicios/listar.php');
        } else {
            $errores['general'] = 'No se pudo guardar el juicio. Intenta de nuevo.';
        }
    }
}

$aprendices   = $modelo->aprendicesParaSelector();
$competencias = $modelo->competenciasParaSelector();
$funcionarios = $modelo->funcionariosParaSelector();
$estados      = $modelo->estados();

// Si hay competencia seleccionada, precargamos sus resultados
$resultados = [];
if (!empty($datos['idCompetencia'])) {
    $resultados = $modelo->resultadosPorCompetencia((int)$datos['idCompetencia']);
}

$titulo = 'Nuevo juicio evaluativo';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div><h2>Nuevo juicio evaluativo</h2><p>Registra la evaluación de un resultado de aprendizaje</p></div>
    <a href="/modulos/juicios/listar.php" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        Volver
    </a>
</div>

<?php if (!empty($errores['general'])): ?>
    <div class="alerta alerta-error"><?= escapar($errores['general']) ?></div>
<?php endif; ?>

<div class="tarjeta">
    <div class="tarjeta-cabecera"><h2>Datos del juicio</h2></div>
    <div class="tarjeta-cuerpo">
        <form method="POST" action="" novalidate id="formJuicio">
            <input type="hidden" name="retorno" value="<?= escapar(cadenaDesde($_GET, 'retorno', 10)) ?>">

            <div class="form-grid form-grid-2">

                <!-- Aprendiz -->
                <div class="form-grupo" style="grid-column:1/-1;">
                    <label class="form-etiqueta" for="documentoAprendiz">
                        Aprendiz <span class="requerido">*</span>
                    </label>
                    <select id="documentoAprendiz" name="documentoAprendiz"
                            class="form-control <?= isset($errores['documentoAprendiz'])?'error-campo':'' ?>" required>
                        <option value="">Seleccionar aprendiz…</option>
                        <?php foreach ($aprendices as $a): ?>
                            <option value="<?= escapar($a['documentoAprendiz']) ?>"
                                <?= $datos['documentoAprendiz']===$a['documentoAprendiz']?'selected':'' ?>>
                                <?= escapar($a['nombreCompleto'].' ('.$a['documentoAprendiz'].')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errores['documentoAprendiz'])): ?>
                        <span class="form-error"><?= escapar($errores['documentoAprendiz']) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Competencia (selector en cascada) -->
                <div class="form-grupo">
                    <label class="form-etiqueta" for="idCompetencia">
                        Competencia <span class="requerido">*</span>
                    </label>
                    <select id="idCompetencia" name="idCompetencia"
                            class="form-control <?= isset($errores['idCompetencia'])?'error-campo':'' ?>" required>
                        <option value="">Seleccionar competencia…</option>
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

                <!-- Resultado de aprendizaje (cargado dinámicamente) -->
                <div class="form-grupo">
                    <label class="form-etiqueta" for="idResultadoAprendizaje">
                        Resultado de aprendizaje <span class="requerido">*</span>
                    </label>
                    <select id="idResultadoAprendizaje" name="idResultadoAprendizaje"
                            class="form-control <?= isset($errores['idResultadoAprendizaje'])?'error-campo':'' ?>" required>
                        <option value="">— Selecciona primero la competencia —</option>
                        <?php foreach ($resultados as $r): ?>
                            <option value="<?= $r['idResultadoAprendizaje'] ?>"
                                <?= $datos['idResultadoAprendizaje']==$r['idResultadoAprendizaje']?'selected':'' ?>>
                                <?= escapar($r['etiqueta']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errores['idResultadoAprendizaje'])): ?>
                        <span class="form-error"><?= escapar($errores['idResultadoAprendizaje']) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Funcionario evaluador -->
                <div class="form-grupo">
                    <label class="form-etiqueta" for="documentoFuncionario">
                        Funcionario evaluador <span class="requerido">*</span>
                    </label>
                    <select id="documentoFuncionario" name="documentoFuncionario"
                            class="form-control <?= isset($errores['documentoFuncionario'])?'error-campo':'' ?>" required>
                        <option value="">Seleccionar funcionario…</option>
                        <?php foreach ($funcionarios as $f): ?>
                            <option value="<?= escapar($f['documentoFuncionario']) ?>"
                                <?= $datos['documentoFuncionario']===$f['documentoFuncionario']?'selected':'' ?>>
                                <?= escapar($f['nombreCompleto'].(!empty($f['cargo'])?' — '.$f['cargo']:'')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errores['documentoFuncionario'])): ?>
                        <span class="form-error"><?= escapar($errores['documentoFuncionario']) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Estado del juicio -->
                <div class="form-grupo">
                    <label class="form-etiqueta" for="estadoJuicio">
                        Estado del juicio <span class="requerido">*</span>
                    </label>
                    <select id="estadoJuicio" name="estadoJuicio"
                            class="form-control <?= isset($errores['estadoJuicio'])?'error-campo':'' ?>" required>
                        <?php foreach ($estados as $e): ?>
                            <option value="<?= $e ?>" <?= $datos['estadoJuicio']===$e?'selected':'' ?>>
                                <?= escapar($e) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errores['estadoJuicio'])): ?>
                        <span class="form-error"><?= escapar($errores['estadoJuicio']) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Fecha y hora -->
                <div class="form-grupo">
                    <label class="form-etiqueta" for="fechaHoraJuicio">Fecha y hora del juicio</label>
                    <input type="datetime-local" id="fechaHoraJuicio" name="fechaHoraJuicio"
                           class="form-control"
                           value="<?= escapar($datos['fechaHoraJuicio']) ?>">
                </div>

                <!-- Observación -->
                <div class="form-grupo" style="grid-column:1/-1;">
                    <label class="form-etiqueta" for="observacion">Observación</label>
                    <textarea id="observacion" name="observacion" class="form-control"
                              rows="3" maxlength="1000"
                              placeholder="Observaciones adicionales del evaluador…"><?= escapar($datos['observacion']) ?></textarea>
                </div>

            </div>

            <div class="form-acciones">
                <button type="submit" class="btn btn-primario">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                    Guardar juicio
                </button>
                <a href="/modulos/juicios/listar.php" class="btn btn-secundario">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<!-- Carga dinámica de resultados por competencia -->
<script>
(function () {
    const selectComp  = document.getElementById('idCompetencia');
    const selectRes   = document.getElementById('idResultadoAprendizaje');
    const valorActual = '<?= escapar($datos['idResultadoAprendizaje']) ?>';

    function cargarResultados(idCompetencia) {
        if (!idCompetencia) {
            selectRes.innerHTML = '<option value="">— Selecciona primero la competencia —</option>';
            return;
        }

        selectRes.disabled = true;
        selectRes.innerHTML = '<option value="">Cargando…</option>';

        fetch('/modulos/juicios/api_resultados.php?competencia=' + encodeURIComponent(idCompetencia))
            .then(r => r.json())
            .then(data => {
                selectRes.innerHTML = '<option value="">Seleccionar resultado…</option>';
                data.forEach(function (item) {
                    const opt = document.createElement('option');
                    opt.value = item.idResultadoAprendizaje;
                    opt.textContent = item.etiqueta;
                    if (String(item.idResultadoAprendizaje) === valorActual) {
                        opt.selected = true;
                    }
                    selectRes.appendChild(opt);
                });
                selectRes.disabled = false;
            })
            .catch(function () {
                selectRes.innerHTML = '<option value="">Error al cargar</option>';
                selectRes.disabled = false;
            });
    }

    selectComp.addEventListener('change', function () {
        cargarResultados(this.value);
    });

    // Si hay competencia preseleccionada al cargar la página, disparar la carga
    if (selectComp.value) {
        cargarResultados(selectComp.value);
    }
}());
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
