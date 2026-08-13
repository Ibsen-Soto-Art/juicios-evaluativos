<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Ficha.php';

requerirLogin();

$modelo    = new Ficha();
$porPagina = 20;
$pagina    = max(1, enteroDesde($_GET, 'pagina', 1));
$filtros   = [
    'busqueda' => cadenaDesde($_GET, 'busqueda', 100),
    'estado'   => cadenaDesde($_GET, 'estado', 20),
    'programa' => enteroDesde($_GET, 'programa'),
];

$total     = $modelo->contarTotal($filtros);
$totalPags = (int)ceil($total / $porPagina);
$fichas    = $modelo->listar($filtros, $pagina, $porPagina);
$programas = $modelo->programas();
$estados   = $modelo->estadosFicha();

$titulo = 'Fichas';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Fichas de formación</h2>
        <p>Grupos de aprendices por programa y período</p>
    </div>
    <div style="display:flex;gap:.75rem;">
        <a href="/modulos/fichas/importar.php" class="btn btn-secundario">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            Importación masiva
        </a>
        <a href="/modulos/fichas/crear.php" class="btn btn-primario">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nueva ficha
        </a>
    </div>
</div>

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

<form method="GET" action="">
    <div class="filtros-barra">
        <div class="form-grupo">
            <label class="form-etiqueta" for="busqueda">Buscar</label>
            <div class="busqueda-rapida">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="busqueda" name="busqueda" class="form-control"
                       placeholder="Número de ficha o programa…"
                       value="<?= escapar($filtros['busqueda']) ?>">
            </div>
        </div>
        <div class="form-grupo">
            <label class="form-etiqueta" for="estado">Estado</label>
            <select id="estado" name="estado" class="form-control">
                <option value="">Todos</option>
                <?php foreach ($estados as $e): ?>
                    <option value="<?= $e ?>" <?= $filtros['estado']===$e?'selected':'' ?>><?= escapar($e) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-grupo">
            <label class="form-etiqueta" for="programa">Programa</label>
            <select id="programa" name="programa" class="form-control">
                <option value="">Todos</option>
                <?php foreach ($programas as $p): ?>
                    <option value="<?= $p['idPrograma'] ?>"
                        <?= (int)$filtros['programa']===(int)$p['idPrograma']?'selected':'' ?>>
                        <?= escapar($p['nombrePrograma']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-grupo" style="justify-content:flex-end;">
            <label class="form-etiqueta">&nbsp;</label>
            <div style="display:flex;gap:.5rem;">
                <button type="submit" class="btn btn-primario">Filtrar</button>
                <a href="/modulos/fichas/listar.php" class="btn btn-secundario">Limpiar</a>
            </div>
        </div>
    </div>
</form>

<div class="tabla-contenedor">
    <table class="tabla">
        <thead>
            <tr>
                <th style="width:38px;"><input type="checkbox" id="checkTodos" title="Seleccionar todo"></th>
                <th>N° Ficha</th>
                <th>Programa</th>
                <th>Nivel</th>
                <th>Etapa</th>
                <th>Jornada</th>
                <th>Modalidad</th>
                <th>Estado</th>
                <th style="text-align:center;">Aprendices</th>
                <th>Fecha inicio</th>
                <th style="text-align:center;">Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($fichas)): ?>
            <tr class="tabla-vacia"><td colspan="11">No se encontraron fichas.</td></tr>
        <?php else: ?>
            <?php foreach ($fichas as $f): ?>
            <?php
            $estLower = strtolower($f['estadoFicha'] ?? '');
            $clsEst   = match(true) {
                str_contains($estLower, 'activ')    => 'badge-activo',
                str_contains($estLower, 'cancel')   => 'badge-retirado',
                str_contains($estLower, 'terminad') => 'badge-info',
                default                             => 'badge-inactivo',
            };
            ?>
            <tr>
                <td><input type="checkbox" class="check-fila" value="<?= escapar($f['numeroFicha']) ?>"></td>
                <td class="negrita"><?= escapar($f['numeroFicha']) ?></td>
                <td class="texto-sm"><?= escapar($f['nombrePrograma']) ?></td>
                <td class="texto-sm"><?= escapar($f['nivel'] ?? '—') ?></td>
                <td class="texto-sm"><?= escapar($f['etapa'] ?? '—') ?></td>
                <td class="texto-sm"><?= escapar($f['jornada'] ?? '—') ?></td>
                <td class="texto-sm"><?= escapar($f['modalidad'] ?? '—') ?></td>
                <td><span class="badge <?= $clsEst ?>"><?= escapar($f['estadoFicha']) ?></span></td>
                <td style="text-align:center;">
                    <span class="badge badge-info"><?= (int)$f['totalAprendices'] ?></span>
                </td>
                <td class="texto-sm texto-suave">
                    <?= $f['fechaInicio'] ? (new DateTime($f['fechaInicio']))->format('d/m/Y') : '—' ?>
                </td>
                <td>
                    <div class="tabla-acciones" style="justify-content:center;">
                        <a href="/modulos/fichas/editar.php?id=<?= urlencode($f['numeroFicha']) ?>"
                           class="btn btn-xs btn-icono btn-editar" title="Editar">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </a>
                        <a href="/modulos/fichas/eliminar.php?id=<?= urlencode($f['numeroFicha']) ?>"
                           class="btn btn-xs btn-icono btn-eliminar-suave btn-eliminar"
                           data-nombre="ficha <?= escapar($f['numeroFicha']) ?>">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($totalPags > 1): ?>
<div class="paginacion">
    <div class="paginacion-info">
        Mostrando <?= min(($pagina-1)*$porPagina+1,$total) ?>–<?= min($pagina*$porPagina,$total) ?>
        de <strong><?= $total ?></strong> fichas
    </div>
    <nav class="paginacion-lista">
        <?php
        $qBase = http_build_query(array_filter(['busqueda'=>$filtros['busqueda'],'estado'=>$filtros['estado'],'programa'=>$filtros['programa']?:'']));
        $qBase = $qBase ? '&'.$qBase : '';
        ?>
        <a href="?pagina=<?= max(1,$pagina-1) ?><?= $qBase ?>" class="paginacion-enlace <?= $pagina===1?'deshabilitado':'' ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        </a>
        <?php for ($i=max(1,$pagina-2); $i<=min($totalPags,$pagina+2); $i++): ?>
            <a href="?pagina=<?= $i ?><?= $qBase ?>" class="paginacion-enlace <?= $i===$pagina?'activo':'' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <a href="?pagina=<?= min($totalPags,$pagina+1) ?><?= $qBase ?>" class="paginacion-enlace <?= $pagina===$totalPags?'deshabilitado':'' ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg>
        </a>
    </nav>
</div>
<?php endif; ?>

<script>
inicializarSeleccionMultiple({ urlEliminar: '/modulos/fichas/eliminar_lote.php' });
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
