<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Aprendiz.php';
require_once __DIR__ . '/../../modelos/Ficha.php';

requerirLogin();

$modelo      = new Aprendiz();
$modeloFicha = new Ficha();
$documento   = cadenaDesde($_GET, 'id', 20);

if ($documento === '') {
    mensajeFlash('error', 'Documento de aprendiz no especificado.');
    redirigir('/modulos/aprendices/listar.php');
}

$aprendiz = $modelo->obtenerPorId($documento);
if (!$aprendiz) {
    mensajeFlash('error', 'El aprendiz solicitado no existe.');
    redirigir('/modulos/aprendices/listar.php');
}

$fichasActivas   = $modeloFicha->listarActivas();
$fichasValidas   = array_column($fichasActivas, 'numeroFicha');
$fichaActual     = $modelo->obtenerFichaActual($documento);
$fichaActualNum  = $fichaActual['numeroFicha'] ?? '';
$subEstadoActual = $modelo->obtenerSubestadoActual($documento);

$tiposDoc   = $modelo->tiposDocumento();
$estados    = $modelo->estadosParaFormulario();
$regionales = $modelo->regionales();

$errores = [];
$datos   = $aprendiz; // Precarga con datos actuales
$datos['numeroFicha'] = $fichaActualNum;
$datos['idSubEstado'] = (string)($subEstadoActual['idSubEstado'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['idTipoDocumento']  = cadenaDesde($_POST, 'idTipoDocumento', 5);
    $datos['nombres']          = cadenaDesde($_POST, 'nombres', 100);
    $datos['apellidos']        = cadenaDesde($_POST, 'apellidos', 100);
    $datos['email']            = cadenaDesde($_POST, 'email', 150);
    $datos['telefono']         = cadenaDesde($_POST, 'telefono', 20);
    $datos['idEstadoAprendiz'] = cadenaDesde($_POST, 'idEstadoAprendiz', 5);
    $datos['idSubEstado']      = cadenaDesde($_POST, 'idSubEstado', 5);
    $datos['idRegional']       = cadenaDesde($_POST, 'idRegional', 5);
    $datos['numeroFicha']      = cadenaDesde($_POST, 'numeroFicha', 50);

    if ($datos['idTipoDocumento'] === '')  $errores['idTipoDocumento']  = 'Selecciona el tipo de documento.';
    if ($datos['nombres'] === '')          $errores['nombres']          = 'Los nombres son obligatorios.';
    if ($datos['apellidos'] === '')        $errores['apellidos']        = 'Los apellidos son obligatorios.';
    if ($datos['email'] === '') {
        $errores['email'] = 'El correo es obligatorio.';
    } elseif (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = 'El formato del correo no es válido.';
    }
    if ($datos['idEstadoAprendiz'] === '') {
        $errores['idEstadoAprendiz'] = 'Selecciona el estado.';
    } elseif ((int)$datos['idEstadoAprendiz'] === $modelo->idEstadoTrasladado()) {
        $errores['idEstadoAprendiz'] = "El estado 'Trasladado' no se puede asignar directamente. Si deseas registrar un traslado, usa el botón 'Trasladar'.";
    }

    // Si el subestado es de tipo traslado, bloquear: debe usarse la acción dedicada
    if ($datos['idSubEstado'] !== '') {
        $subEstados = $modelo->subestadosPorEstado((int)$datos['idEstadoAprendiz']);
        $nombreSubSeleccionado = '';
        foreach ($subEstados as $sub) {
            if ((string)$sub['idSubEstado'] === $datos['idSubEstado']) {
                $nombreSubSeleccionado = $sub['nombreSubEstado'];
                break;
            }
        }
        if (str_contains(strtolower($nombreSubSeleccionado), 'raslado')) {
            $errores['idSubEstado'] = 'Para registrar un traslado usa el botón "Trasladar" desde el detalle del aprendiz.';
        }
    }

    // Si el aprendiz ya tiene ficha, no puede quedar sin ninguna
    if ($datos['numeroFicha'] === '' && $fichaActualNum !== '') {
        $errores['numeroFicha'] = 'El aprendiz debe permanecer matriculado en al menos una ficha.';
    } elseif ($datos['numeroFicha'] !== '' && !in_array($datos['numeroFicha'], $fichasValidas, true)) {
        // Anti-tampering: la ficha enviada debe ser activa (a menos que sea la ficha actual del aprendiz)
        if ($datos['numeroFicha'] !== $fichaActualNum) {
            $errores['numeroFicha'] = 'La ficha seleccionada no es válida o no está activa.';
        }
    }

    if (empty($errores)) {
        try {
            $modelo->actualizar($documento, $datos);
            mensajeFlash('exito', 'Aprendiz actualizado correctamente.');
            redirigir('/modulos/aprendices/listar.php');
        } catch (PDOException $e) {
            $codigo = $e->getCode();
            if ($codigo === '23000') {
                $msg = $e->getMessage();
                if (str_contains($msg, 'uk_aprendiz_ficha')) {
                    $errores['numeroFicha'] = 'Este aprendiz ya está matriculado en esa ficha.';
                } elseif (str_contains($msg, 'uk_aprendiz_email') || str_contains($msg, 'email')) {
                    $errores['email'] = 'El correo electrónico ya está registrado por otro aprendiz.';
                } else {
                    $errores['general'] = 'No se pudo actualizar: dato duplicado.';
                }
            } else {
                $errores['general'] = 'No se pudo actualizar. Intenta nuevamente.';
                error_log('[editar aprendiz] ' . $e->getMessage());
            }
        }
    }
}

$titulo = 'Editar aprendiz';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Editar aprendiz</h2>
        <p>Modificando: <strong><?= escapar($aprendiz['nombres'] . ' ' . $aprendiz['apellidos']) ?></strong></p>
    </div>
    <div style="display:flex; gap:.75rem;">
        <a href="/modulos/aprendices/ver.php?id=<?= urlencode($documento) ?>" class="btn btn-secundario">Ver detalle</a>
        <a href="/modulos/aprendices/listar.php" class="btn btn-secundario">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
            Volver
        </a>
    </div>
</div>

<?php if (!empty($errores['general'])): ?>
    <div class="alerta alerta-error"><?= escapar($errores['general']) ?></div>
<?php endif; ?>

<div class="tarjeta">
    <div class="tarjeta-cabecera">
        <h2>Datos del aprendiz</h2>
        <span class="badge badge-info"><?= escapar($documento) ?></span>
    </div>
    <div class="tarjeta-cuerpo">
        <form method="POST" action="" novalidate id="formAprendiz">

            <div class="form-grid form-grid-2">

                <div class="form-grupo">
                    <label class="form-etiqueta" for="idTipoDocumento">
                        Tipo de documento <span class="requerido">*</span>
                    </label>
                    <select id="idTipoDocumento" name="idTipoDocumento"
                            class="form-control <?= isset($errores['idTipoDocumento']) ? 'error-campo' : '' ?>" required>
                        <option value="">Seleccionar…</option>
                        <?php foreach ($tiposDoc as $td): ?>
                            <option value="<?= $td['idTipoDocumento'] ?>"
                                <?= $datos['idTipoDocumento'] == $td['idTipoDocumento'] ? 'selected' : '' ?>>
                                <?= escapar($td['sigla'] . ' — ' . $td['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errores['idTipoDocumento'])): ?>
                        <span class="form-error"><?= escapar($errores['idTipoDocumento']) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Documento (solo lectura) -->
                <div class="form-grupo">
                    <label class="form-etiqueta">Número de documento</label>
                    <input type="text" class="form-control" value="<?= escapar($documento) ?>" disabled>
                    <small class="form-ayuda">El número de documento no se puede modificar.</small>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="nombres">Nombres <span class="requerido">*</span></label>
                    <input type="text" id="nombres" name="nombres"
                           class="form-control <?= isset($errores['nombres']) ? 'error-campo' : '' ?>"
                           value="<?= escapar($datos['nombres']) ?>" maxlength="100" required>
                    <?php if (isset($errores['nombres'])): ?>
                        <span class="form-error"><?= escapar($errores['nombres']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="apellidos">Apellidos <span class="requerido">*</span></label>
                    <input type="text" id="apellidos" name="apellidos"
                           class="form-control <?= isset($errores['apellidos']) ? 'error-campo' : '' ?>"
                           value="<?= escapar($datos['apellidos']) ?>" maxlength="100" required>
                    <?php if (isset($errores['apellidos'])): ?>
                        <span class="form-error"><?= escapar($errores['apellidos']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="email">Correo electrónico <span class="requerido">*</span></label>
                    <input type="email" id="email" name="email"
                           class="form-control <?= isset($errores['email']) ? 'error-campo' : '' ?>"
                           value="<?= escapar($datos['email']) ?>" maxlength="150" required>
                    <?php if (isset($errores['email'])): ?>
                        <span class="form-error"><?= escapar($errores['email']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="telefono">Teléfono</label>
                    <input type="tel" id="telefono" name="telefono"
                           class="form-control"
                           value="<?= escapar($datos['telefono'] ?? '') ?>" maxlength="20">
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="idEstadoAprendiz">Estado <span class="requerido">*</span></label>
                    <select id="idEstadoAprendiz" name="idEstadoAprendiz"
                            class="form-control <?= isset($errores['idEstadoAprendiz']) ? 'error-campo' : '' ?>" required>
                        <option value="">Seleccionar…</option>
                        <?php foreach ($estados as $est): ?>
                            <option value="<?= $est['idEstadoAprendiz'] ?>"
                                    data-nombre="<?= escapar(strtolower($est['nombreEstado'])) ?>"
                                <?= $datos['idEstadoAprendiz'] == $est['idEstadoAprendiz'] ? 'selected' : '' ?>>
                                <?= escapar($est['nombreEstado']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errores['idEstadoAprendiz'])): ?>
                        <span class="form-error"><?= escapar($errores['idEstadoAprendiz']) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Subestado (se carga dinámicamente al elegir estado) -->
                <div class="form-grupo" id="grupoSubestado" style="display:none;">
                    <label class="form-etiqueta" for="idSubEstado">Subestado</label>
                    <select id="idSubEstado" name="idSubEstado" class="form-control">
                        <option value="">— Sin subestado —</option>
                    </select>
                    <small class="form-ayuda">Opcional. Especifica el subestado dentro del estado seleccionado.</small>
                </div>

                <div class="form-grupo<?= isset($errores['idRegional']) ? ' error' : '' ?>">
                    <label class="form-etiqueta" for="idRegional">Regional</label>
                    <select id="idRegional" name="idRegional" class="form-control">
                        <option value="">Sin asignar</option>
                        <?php foreach ($regionales as $reg): ?>
                            <option value="<?= $reg['idRegional'] ?>"
                                <?= $datos['idRegional'] == $reg['idRegional'] ? 'selected' : '' ?>>
                                <?= escapar($reg['nombreRegional'] . ' (' . $reg['departamento'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errores['idRegional'])): ?>
                        <span class="form-error"><?= escapar($errores['idRegional']) ?></span>
                    <?php endif; ?>
                    <small class="form-ayuda">Para trasladar al aprendiz a otra regional usa el botón "Trasladar".</small>
                </div>

            </div>

            <!-- Ficha de formación (ancho completo) -->
            <div class="form-grupo<?= isset($errores['numeroFicha']) ? ' error' : '' ?>">
                <label class="form-etiqueta" for="numeroFicha">
                    Ficha de formación <span class="requerido">*</span>
                </label>
                <select id="numeroFicha" name="numeroFicha"
                        class="form-control <?= isset($errores['numeroFicha']) ? 'error-campo' : '' ?>">
                    <option value="">— Sin ficha activa —</option>
                    <?php
                    // Incluir la ficha actual aunque no esté en la lista de activas (para no perderla)
                    $fichaEnLista = in_array($fichaActualNum, $fichasValidas, true);
                    if ($fichaActualNum !== '' && !$fichaEnLista):
                    ?>
                        <option value="<?= escapar($fichaActualNum) ?>" selected>
                            Ficha <?= escapar($fichaActualNum) ?> (matrícula actual)
                        </option>
                    <?php endif; ?>
                    <?php foreach ($fichasActivas as $ficha): ?>
                        <option value="<?= escapar($ficha['numeroFicha']) ?>"
                                <?= $datos['numeroFicha'] === $ficha['numeroFicha'] ? 'selected' : '' ?>>
                            Ficha <?= escapar($ficha['numeroFicha']) ?>
                            — <?= escapar($ficha['nombrePrograma']) ?>
                            (<?= escapar($ficha['nivel']) ?>, <?= escapar($ficha['jornada']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errores['numeroFicha'])): ?>
                    <span class="form-error"><?= escapar($errores['numeroFicha']) ?></span>
                <?php endif; ?>
                <small class="form-ayuda">
                    Si cambias la ficha, se cerrará la matrícula actual con la fecha de hoy
                    y se creará una nueva matrícula en la ficha seleccionada.
                </small>
            </div>

            <div class="form-acciones">
                <button type="submit" class="btn btn-primario">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                    Guardar cambios
                </button>
                <a href="/modulos/aprendices/listar.php" class="btn btn-secundario">Cancelar</a>
            </div>

        </form>
    </div>
</div>

<script>
(function () {
    const selEstado    = document.getElementById('idEstadoAprendiz');
    const selSubestado = document.getElementById('idSubEstado');
    const grupoSub     = document.getElementById('grupoSubestado');
    const subPrevio    = <?= json_encode($datos['idSubEstado']) ?>;

    function cargarSubestados(idEstado, seleccionado) {
        if (!idEstado) {
            grupoSub.style.display = 'none';
            selSubestado.innerHTML = '<option value="">— Sin subestado —</option>';
            return;
        }
        fetch('/modulos/aprendices/api_subestados.php?idEstado=' + idEstado)
            .then(function (r) { return r.json(); })
            .then(function (lista) {
                selSubestado.innerHTML = '<option value="">— Sin subestado —</option>';
                if (lista.length === 0) { grupoSub.style.display = 'none'; return; }
                lista.forEach(function (s) {
                    const opt = document.createElement('option');
                    opt.value       = s.idSubEstado;
                    opt.textContent = s.nombreSubEstado;
                    if (String(s.idSubEstado) === String(seleccionado)) opt.selected = true;
                    selSubestado.appendChild(opt);
                });
                grupoSub.style.display = '';
            });
    }

    selEstado.addEventListener('change', function () {
        cargarSubestados(this.value, '');
    });

    if (selEstado.value) {
        cargarSubestados(selEstado.value, subPrevio);
    }
}());
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
