<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Aprendiz.php';

requerirLogin();

$modelo    = new Aprendiz();
$documento = cadenaDesde($_GET, 'id', 20);

if ($documento === '') {
    mensajeFlash('error', 'Documento de aprendiz no especificado.');
    redirigir('/modulos/aprendices/listar.php');
}

$aprendiz = $modelo->obtenerPorId($documento);
if (!$aprendiz) {
    mensajeFlash('error', 'El aprendiz solicitado no existe.');
    redirigir('/modulos/aprendices/listar.php');
}

$subestadosTraslado = $modelo->subestadosTraslado();
$regionales         = $modelo->regionales();

// Quitar la regional actual del aprendiz de la lista de destino posibles
$idRegionalActual    = (int)($aprendiz['idRegional'] ?? 0);
$regionalesDestino   = array_filter($regionales, fn($r) => (int)$r['idRegional'] !== $idRegionalActual);

$errores = [];
$datos   = ['idSubEstado' => '', 'idRegionalDestino' => '', 'observacion' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['idSubEstado']        = cadenaDesde($_POST, 'idSubEstado', 5);
    $datos['idRegionalDestino']  = cadenaDesde($_POST, 'idRegionalDestino', 5);
    $datos['observacion']        = cadenaDesde($_POST, 'observacion', 255);

    if ($datos['idSubEstado'] === '') {
        $errores['idSubEstado'] = 'Selecciona el tipo de traslado.';
    } else {
        // Anti-tampering: debe ser un subestado de traslado real
        $idsValidos = array_column($subestadosTraslado, 'idSubEstado');
        if (!in_array($datos['idSubEstado'], array_map('strval', $idsValidos), true)) {
            $errores['idSubEstado'] = 'Tipo de traslado no válido.';
        }
    }

    if ($datos['idRegionalDestino'] === '') {
        $errores['idRegionalDestino'] = 'Selecciona la regional de destino.';
    } else {
        $idsRegValidos = array_column($regionales, 'idRegional');
        if (!in_array($datos['idRegionalDestino'], array_map('strval', $idsRegValidos), true)) {
            $errores['idRegionalDestino'] = 'Regional de destino no válida.';
        }
        if ((int)$datos['idRegionalDestino'] === $idRegionalActual) {
            $errores['idRegionalDestino'] = 'La regional de destino debe ser diferente a la actual.';
        }
    }

    if (empty($errores)) {
        try {
            $modelo->trasladar(
                $documento,
                (int)$datos['idSubEstado'],
                (int)$datos['idRegionalDestino'],
                $datos['observacion']
            );
            mensajeFlash('exito', 'Traslado registrado correctamente.');
            redirigir('/modulos/aprendices/ver.php?id=' . urlencode($documento));
        } catch (RuntimeException $e) {
            $errores['general'] = $e->getMessage();
        } catch (PDOException) {
            $errores['general'] = 'No se pudo registrar el traslado. Intenta nuevamente.';
        }
    }
}

// Datos de la regional actual para mostrar en el resumen
$regionalActualNombre = '—';
foreach ($regionales as $r) {
    if ((int)$r['idRegional'] === $idRegionalActual) {
        $regionalActualNombre = $r['nombreRegional'] . ' (' . $r['departamento'] . ')';
        break;
    }
}

$titulo = 'Registrar traslado';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Registrar traslado</h2>
        <p>
            <span class="badge badge-info"><?= escapar($aprendiz['siglaTipoDocumento'] ?? '') ?></span>
            <?= escapar($documento) ?> —
            <strong><?= escapar($aprendiz['nombres'] . ' ' . $aprendiz['apellidos']) ?></strong>
        </p>
    </div>
    <a href="/modulos/aprendices/ver.php?id=<?= urlencode($documento) ?>"
       class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        Volver al detalle
    </a>
</div>

<?php if (!empty($errores['general'])): ?>
    <div class="alerta alerta-error"><?= escapar($errores['general']) ?></div>
<?php endif; ?>

<!-- Resumen del aprendiz -->
<div class="tarjeta" style="margin-bottom:1.5rem;">
    <div class="tarjeta-cabecera">
        <h2>Situación actual</h2>
    </div>
    <div class="tarjeta-cuerpo">
        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(200px,1fr)); gap:1rem;">
            <div class="detalle-campo">
                <span class="detalle-campo__etiqueta">Estado</span>
                <span class="detalle-campo__valor">
                    <span class="badge badge-activo"><?= escapar($aprendiz['estado'] ?? '—') ?></span>
                </span>
            </div>
            <div class="detalle-campo">
                <span class="detalle-campo__etiqueta">Regional actual</span>
                <span class="detalle-campo__valor negrita"><?= escapar($regionalActualNombre) ?></span>
            </div>
            <?php
            $subActual = $modelo->obtenerSubestadoActual($documento);
            if ($subActual):
            ?>
            <div class="detalle-campo">
                <span class="detalle-campo__etiqueta">Subestado activo</span>
                <span class="detalle-campo__valor">
                    <span class="badge badge-warning"><?= escapar($subActual['nombreSubEstado']) ?></span>
                </span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Alerta informativa -->
        <div class="alerta alerta-advertencia" style="margin-top:1.25rem; margin-bottom:0;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="flex-shrink:0;">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <div>
                El aprendiz <strong>mantendrá su estado "En formación"</strong>. El traslado solo cambia
                su regional y queda registrado en el historial. Esta acción no se puede deshacer.
            </div>
        </div>
    </div>
</div>

<!-- Formulario de traslado -->
<div class="tarjeta">
    <div class="tarjeta-cabecera">
        <h2>Datos del traslado</h2>
    </div>
    <div class="tarjeta-cuerpo">
        <form method="POST" action="" novalidate>

            <div class="form-grid form-grid-2">

                <div class="form-grupo">
                    <label class="form-etiqueta" for="idSubEstado">
                        Tipo de traslado <span class="requerido">*</span>
                    </label>
                    <select id="idSubEstado" name="idSubEstado"
                            class="form-control <?= isset($errores['idSubEstado']) ? 'error-campo' : '' ?>" required>
                        <option value="">Seleccionar…</option>
                        <?php foreach ($subestadosTraslado as $st): ?>
                            <option value="<?= $st['idSubEstado'] ?>"
                                <?= $datos['idSubEstado'] === (string)$st['idSubEstado'] ? 'selected' : '' ?>>
                                <?= escapar($st['nombreSubEstado']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errores['idSubEstado'])): ?>
                        <span class="form-error"><?= escapar($errores['idSubEstado']) ?></span>
                    <?php endif; ?>
                    <small class="form-ayuda">
                        <strong>Interno:</strong> dentro de la misma entidad. &nbsp;
                        <strong>Externo:</strong> hacia otra regional o entidad.
                    </small>
                </div>

                <div class="form-grupo">
                    <label class="form-etiqueta" for="idRegionalDestino">
                        Regional de destino <span class="requerido">*</span>
                    </label>
                    <select id="idRegionalDestino" name="idRegionalDestino"
                            class="form-control <?= isset($errores['idRegionalDestino']) ? 'error-campo' : '' ?>" required>
                        <option value="">Seleccionar…</option>
                        <?php foreach ($regionalesDestino as $reg): ?>
                            <option value="<?= $reg['idRegional'] ?>"
                                <?= $datos['idRegionalDestino'] === (string)$reg['idRegional'] ? 'selected' : '' ?>>
                                <?= escapar($reg['nombreRegional'] . ' (' . $reg['departamento'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errores['idRegionalDestino'])): ?>
                        <span class="form-error"><?= escapar($errores['idRegionalDestino']) ?></span>
                    <?php endif; ?>
                    <small class="form-ayuda">Solo se listan regionales diferentes a la actual del aprendiz.</small>
                </div>

            </div>

            <!-- Flecha visual origen → destino -->
            <div id="resumenTraslado" style="display:none; margin:1rem 0 1.5rem; padding:1rem 1.25rem;
                 background:var(--color-fondo-alt); border-radius:var(--radio-md);
                 border:1px solid var(--color-borde);">
                <div style="display:flex; align-items:center; gap:1rem; flex-wrap:wrap;">
                    <div style="text-align:center;">
                        <div class="texto-xs texto-suave" style="margin-bottom:.25rem;">Origen</div>
                        <span class="badge badge-info" id="lblOrigen"><?= escapar($regionalActualNombre) ?></span>
                    </div>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--color-primario)"
                         stroke-width="2" stroke-linecap="round" style="flex-shrink:0;">
                        <line x1="5" y1="12" x2="19" y2="12"/>
                        <polyline points="12 5 19 12 12 19"/>
                    </svg>
                    <div style="text-align:center;">
                        <div class="texto-xs texto-suave" style="margin-bottom:.25rem;">Destino</div>
                        <span class="badge badge-activo" id="lblDestino">—</span>
                    </div>
                </div>
            </div>

            <div class="form-grupo">
                <label class="form-etiqueta" for="observacion">Observación</label>
                <textarea id="observacion" name="observacion"
                          class="form-control" rows="3" maxlength="255"
                          placeholder="Motivo o contexto del traslado (opcional)…"><?= escapar($datos['observacion']) ?></textarea>
                <small class="form-ayuda">Máximo 255 caracteres.</small>
            </div>

            <div class="form-acciones">
                <button type="submit" class="btn btn-primario">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                        <polyline points="22 2 11 13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                    </svg>
                    Confirmar traslado
                </button>
                <a href="/modulos/aprendices/ver.php?id=<?= urlencode($documento) ?>"
                   class="btn btn-secundario">Cancelar</a>
            </div>

        </form>
    </div>
</div>

<script>
(function () {
    const selRegional  = document.getElementById('idRegionalDestino');
    const resumen      = document.getElementById('resumenTraslado');
    const lblDestino   = document.getElementById('lblDestino');

    const regionalesMap = <?= json_encode(
        array_combine(
            array_column($regionales, 'idRegional'),
            array_map(fn($r) => $r['nombreRegional'] . ' (' . $r['departamento'] . ')', $regionales)
        )
    ) ?>;

    selRegional.addEventListener('change', function () {
        if (!this.value) {
            resumen.style.display = 'none';
            return;
        }
        lblDestino.textContent = regionalesMap[this.value] ?? '—';
        resumen.style.display = '';
    });

    // Mostrar resumen si ya hay un valor al cargar (tras error de validación)
    if (selRegional.value) selRegional.dispatchEvent(new Event('change'));
}());
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
