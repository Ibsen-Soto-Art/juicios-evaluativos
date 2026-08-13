<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Regional.php';

requerirLogin();

$modelo     = new Regional();
$busqueda   = cadenaDesde($_GET, 'busqueda');
$regionales = $modelo->listar($busqueda);

$titulo = 'Regionales';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Regionales</h2>
        <p>Gestión de regionales del SENA</p>
    </div>
    <div style="display:flex;gap:.75rem;">
        <a href="importar.php" class="btn btn-secundario">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            Importación masiva
        </a>
        <a href="crear.php" class="btn btn-primario">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nueva regional
        </a>
    </div>
</div>

<?php mostrarFlash(); ?>

<!-- Barra de acciones masivas -->
<div id="barraAcciones" class="seleccion-toolbar oculto">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round"><rect x="3" y="5" width="6" height="6" rx="1"/><path d="M3 17h.01M9 17h.01M15 17h.01M21 17h.01M15 5h6M15 9h4"/></svg>
    <span class="seleccion-toolbar__info"><strong id="contadorSeleccion">0</strong> seleccionadas</span>
    <span class="seleccion-toolbar__sep"></span>
    <div class="seleccion-toolbar__acciones">
        <button type="button" class="btn btn-peligro btn-sm" id="btnEliminarSeleccionados" disabled>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
            Eliminar seleccionadas
        </button>
        <button type="button" class="btn btn-secundario btn-sm" id="btnLimpiarSeleccion">Cancelar</button>
    </div>
</div>

<!-- Filtro de búsqueda -->
<form method="GET" style="margin-bottom:1.25rem;">
    <div class="filtros-barra">
        <div class="form-grupo">
            <div class="busqueda-rapida">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" name="busqueda" class="form-control"
                       placeholder="Buscar por nombre o departamento…"
                       value="<?= escapar($busqueda) ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-secundario">Filtrar</button>
        <?php if ($busqueda !== ''): ?>
            <a href="listar.php" class="btn btn-texto">Limpiar</a>
        <?php endif; ?>
    </div>
</form>

<!-- Tabla -->
<div class="tabla-contenedor">
    <table class="tabla" id="tablaRegionales">
        <thead>
            <tr>
                <th style="width:38px;"><input type="checkbox" id="checkTodos" title="Seleccionar todo"></th>
                <th>#</th>
                <th>Regional</th>
                <th>Departamento</th>
                <th style="text-align:center;">Aprendices</th>
                <th style="text-align:center;">Fichas</th>
                <th style="text-align:center;">Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($regionales)): ?>
            <tr class="tabla-vacia"><td colspan="7">No se encontraron regionales.</td></tr>
        <?php else: ?>
            <?php foreach ($regionales as $r): ?>
            <tr>
                <td><input type="checkbox" class="check-fila" value="<?= (int)$r['idRegional'] ?>"></td>
                <td class="texto-sm texto-suave"><?= (int)$r['idRegional'] ?></td>
                <td style="font-weight:600;"><?= escapar($r['nombreRegional']) ?></td>
                <td class="texto-sm"><?= escapar($r['departamento']) ?></td>
                <td style="text-align:center;"><span class="badge badge-info"><?= (int)$r['totalAprendices'] ?></span></td>
                <td style="text-align:center;"><span class="badge badge-info"><?= (int)$r['totalFichas'] ?></span></td>
                <td style="text-align:center;">
                    <div class="acciones-celda">
                        <a href="editar.php?id=<?= (int)$r['idRegional'] ?>"
                           class="btn btn-xs btn-editar" title="Editar">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            Editar
                        </a>
                        <a href="eliminar.php?id=<?= (int)$r['idRegional'] ?>"
                           class="btn btn-xs btn-eliminar-suave btn-eliminar"
                           data-nombre="la regional «<?= escapar($r['nombreRegional']) ?>»">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                            Eliminar
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
inicializarSeleccionMultiple({ urlEliminar: '/modulos/regionales/eliminar_lote.php' });
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
