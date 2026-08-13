<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Aprendiz.php';
require_once __DIR__ . '/../../modelos/Ficha.php';

requerirLogin();

$modelo       = new Aprendiz();
$modeloFicha  = new Ficha();
$fichasActivas = $modeloFicha->listarActivas();

// Índice para validación anti-tampering
$fichasValidas = array_column($fichasActivas, 'numeroFicha');

$errores = [];
$datos   = [
    'documentoAprendiz' => '',
    'idTipoDocumento'   => '',
    'nombres'           => '',
    'apellidos'         => '',
    'email'             => '',
    'telefono'          => '',
    'idEstadoAprendiz'  => '',
    'idSubEstado'       => '',
    'idRegional'        => '',
    'numeroFicha'       => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['documentoAprendiz'] = cadenaDesde($_POST, 'documentoAprendiz', 20);
    $datos['idTipoDocumento']   = cadenaDesde($_POST, 'idTipoDocumento', 5);
    $datos['nombres']           = cadenaDesde($_POST, 'nombres', 100);
    $datos['apellidos']         = cadenaDesde($_POST, 'apellidos', 100);
    $datos['email']             = cadenaDesde($_POST, 'email', 150);
    $datos['telefono']          = cadenaDesde($_POST, 'telefono', 20);
    $datos['idEstadoAprendiz']  = cadenaDesde($_POST, 'idEstadoAprendiz', 5);
    $datos['idSubEstado']       = cadenaDesde($_POST, 'idSubEstado', 5);
    $datos['idRegional']        = cadenaDesde($_POST, 'idRegional', 5);
    $datos['numeroFicha']       = cadenaDesde($_POST, 'numeroFicha', 50);

    // Validaciones
    if ($datos['documentoAprendiz'] === '') {
        $errores['documentoAprendiz'] = 'El número de documento es obligatorio.';
    } elseif (!preg_match('/^\d{5,20}$/', $datos['documentoAprendiz'])) {
        $errores['documentoAprendiz'] = 'El documento debe contener entre 5 y 20 dígitos.';
    }
    if ($datos['idTipoDocumento'] === '') {
        $errores['idTipoDocumento'] = 'Selecciona el tipo de documento.';
    }
    if ($datos['nombres'] === '') {
        $errores['nombres'] = 'Los nombres son obligatorios.';
    }
    if ($datos['apellidos'] === '') {
        $errores['apellidos'] = 'Los apellidos son obligatorios.';
    }
    if ($datos['email'] === '') {
        $errores['email'] = 'El correo electrónico es obligatorio.';
    } elseif (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = 'El formato del correo no es válido.';
    }
    if ($datos['idEstadoAprendiz'] === '') {
        $errores['idEstadoAprendiz'] = 'Selecciona el estado del aprendiz.';
    } elseif ((int)$datos['idEstadoAprendiz'] === $modelo->idEstadoTrasladado()) {
        $errores['idEstadoAprendiz'] = "El estado 'Trasladado' no se puede asignar directamente. Si deseas registrar un traslado, selecciona el subestado correspondiente.";
    }
    // Validación anti-tampering de la ficha
    if ($datos['numeroFicha'] === '') {
        $errores['numeroFicha'] = 'Selecciona una ficha de formación.';
    } elseif (!in_array($datos['numeroFicha'], $fichasValidas, true)) {
        $errores['numeroFicha'] = 'La ficha seleccionada no es válida o no está activa.';
    }

    if (empty($errores)) {
        try {
            $modelo->crear($datos);
            mensajeFlash('exito', 'Aprendiz registrado y matriculado en la ficha exitosamente.');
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
                    $errores['general'] = 'El número de documento ya está registrado en el sistema.';
                }
            } else {
                $errores['general'] = 'No se pudo guardar el aprendiz. Intenta nuevamente.';
                error_log('[crear aprendiz] ' . $e->getMessage());
            }
        }
    }
}

$tiposDoc   = $modelo->tiposDocumento();
$estados    = $modelo->estadosParaFormulario();
$regionales = $modelo->regionales();

$titulo = 'Nuevo aprendiz';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Nuevo aprendiz</h2>
        <p>Completa el formulario para registrar un nuevo aprendiz</p>
    </div>
    <a href="/modulos/aprendices/listar.php" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        Volver al listado
    </a>
</div>

<?php if (!empty($errores['general'])): ?>
    <div class="alerta alerta-error"><?= escapar($errores['general']) ?></div>
<?php endif; ?>

<div class="tarjeta">
    <div class="tarjeta-cabecera"><h2>Datos del aprendiz</h2></div>
    <div class="tarjeta-cuerpo">
        <form method="POST" action="" novalidate id="formAprendiz">

            <div class="form-grid form-grid-2">
                <!-- Tipo de documento -->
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

                <!-- Número de documento -->
                <div class="form-grupo">
                    <label class="form-etiqueta" for="documentoAprendiz">
                        Número de documento <span class="requerido">*</span>
                    </label>
                    <input type="text" id="documentoAprendiz" name="documentoAprendiz"
                           class="form-control <?= isset($errores['documentoAprendiz']) ? 'error-campo' : '' ?>"
                           value="<?= escapar($datos['documentoAprendiz']) ?>"
                           maxlength="20" pattern="\d{5,20}" required>
                    <?php if (isset($errores['documentoAprendiz'])): ?>
                        <span class="form-error"><?= escapar($errores['documentoAprendiz']) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Nombres -->
                <div class="form-grupo">
                    <label class="form-etiqueta" for="nombres">
                        Nombres <span class="requerido">*</span>
                    </label>
                    <input type="text" id="nombres" name="nombres"
                           class="form-control <?= isset($errores['nombres']) ? 'error-campo' : '' ?>"
                           value="<?= escapar($datos['nombres']) ?>"
                           maxlength="100" required>
                    <?php if (isset($errores['nombres'])): ?>
                        <span class="form-error"><?= escapar($errores['nombres']) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Apellidos -->
                <div class="form-grupo">
                    <label class="form-etiqueta" for="apellidos">
                        Apellidos <span class="requerido">*</span>
                    </label>
                    <input type="text" id="apellidos" name="apellidos"
                           class="form-control <?= isset($errores['apellidos']) ? 'error-campo' : '' ?>"
                           value="<?= escapar($datos['apellidos']) ?>"
                           maxlength="100" required>
                    <?php if (isset($errores['apellidos'])): ?>
                        <span class="form-error"><?= escapar($errores['apellidos']) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Email -->
                <div class="form-grupo">
                    <label class="form-etiqueta" for="email">
                        Correo electrónico <span class="requerido">*</span>
                    </label>
                    <input type="email" id="email" name="email"
                           class="form-control <?= isset($errores['email']) ? 'error-campo' : '' ?>"
                           value="<?= escapar($datos['email']) ?>"
                           maxlength="150" required>
                    <?php if (isset($errores['email'])): ?>
                        <span class="form-error"><?= escapar($errores['email']) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Teléfono -->
                <div class="form-grupo">
                    <label class="form-etiqueta" for="telefono">Teléfono</label>
                    <input type="tel" id="telefono" name="telefono"
                           class="form-control"
                           value="<?= escapar($datos['telefono']) ?>"
                           maxlength="20" placeholder="Ej: 3001234567">
                </div>

                <!-- Estado -->
                <div class="form-grupo">
                    <label class="form-etiqueta" for="idEstadoAprendiz">
                        Estado <span class="requerido">*</span>
                    </label>
                    <select id="idEstadoAprendiz" name="idEstadoAprendiz"
                            class="form-control <?= isset($errores['idEstadoAprendiz']) ? 'error-campo' : '' ?>" required>
                        <option value="">Seleccionar…</option>
                        <?php foreach ($estados as $est): ?>
                            <option value="<?= $est['idEstadoAprendiz'] ?>"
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

                <!-- Regional -->
                <div class="form-grupo">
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
                </div>
            </div>

            <!-- Ficha de formación (ancho completo) -->
            <div class="form-grupo<?= isset($errores['numeroFicha']) ? ' error' : '' ?>">
                <label class="form-etiqueta" for="numeroFicha">
                    Ficha de formación <span class="requerido">*</span>
                </label>
                <select id="numeroFicha" name="numeroFicha"
                        class="form-control <?= isset($errores['numeroFicha']) ? 'error-campo' : '' ?>" required>
                    <option value="">— Selecciona una ficha activa —</option>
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
                <small class="form-ayuda">El aprendiz quedará matriculado en esta ficha desde hoy.</small>
            </div>

            <div class="form-acciones">
                <button type="submit" class="btn btn-primario">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                    Guardar aprendiz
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
                if (lista.length === 0) {
                    grupoSub.style.display = 'none';
                    return;
                }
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

    // Cargar subestados si venía un estado previo (rebote de validación)
    if (selEstado.value) {
        cargarSubestados(selEstado.value, subPrevio);
    }
}());
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
