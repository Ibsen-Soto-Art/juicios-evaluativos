<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Juicio.php';

requerirLogin();

$modelo    = new Juicio();
$porPagina = 20;
$pagina    = max(1, enteroDesde($_GET, 'pagina', 1));

$filtros = [
    'estado'      => cadenaDesde($_GET, 'estado', 20),
    'aprendiz'    => cadenaDesde($_GET, 'aprendiz', 100),
    'competencia' => enteroDesde($_GET, 'competencia'),
    'funcionario' => cadenaDesde($_GET, 'funcionario', 20),
    'ficha'       => cadenaDesde($_GET, 'ficha', 20),
];

$total     = $modelo->contarTotal($filtros);
$totalPags = (int)ceil($total / $porPagina);
$juicios   = $modelo->listar($filtros, $pagina, $porPagina);

$estados      = $modelo->estados();
$competencias = $modelo->competenciasParaSelector();
$funcionarios = $modelo->funcionariosParaSelector();

$titulo = 'Juicios Evaluativos';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Juicios Evaluativos</h2>
        <p>Registro de evaluaciones por resultado de aprendizaje</p>
    </div>
    <div style="display:flex;gap:.75rem;">
        <a href="/modulos/juicios/importar.php" class="btn btn-secundario">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            Importación masiva
        </a>
        <a href="/modulos/juicios/crear.php" class="btn btn-primario">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nuevo juicio
        </a>
    </div>
</div>

<!-- Barra de acciones masivas -->
<div id="barraAcciones" class="seleccion-toolbar oculto">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round"><rect x="3" y="5" width="6" height="6" rx="1"/><path d="M3 17h.01M9 17h.01M15 17h.01M21 17h.01M15 5h6M15 9h4"/></svg>
    <span class="seleccion-toolbar__info"><strong id="contadorSeleccion">0</strong> seleccionados</span>
    <span class="seleccion-toolbar__sep"></span>
    <div class="seleccion-toolbar__acciones">
        <button type="button" class="btn btn-peligro btn-sm" id="btnEliminarSeleccionados" disabled>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
            Eliminar seleccionados
        </button>
        <button type="button" class="btn btn-secundario btn-sm" id="btnLimpiarSeleccion">Cancelar</button>
    </div>
</div>

<!-- Filtros -->
<form method="GET" action="" id="formFiltros">
<div class="filtros-barra">

    <div class="form-grupo">
        <label class="form-etiqueta" for="aprendiz">Aprendiz</label>
        <div class="busqueda-rapida">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="aprendiz" name="aprendiz" class="form-control"
                   placeholder="Nombre o documento…"
                   value="<?= escapar($filtros['aprendiz']) ?>">
        </div>
    </div>

    <div class="form-grupo">
        <label class="form-etiqueta" for="estado">Estado del juicio</label>
        <select id="estado" name="estado" class="form-control">
            <option value="">Todos los estados</option>
            <?php foreach ($estados as $e): ?>
                <option value="<?= $e ?>" <?= $filtros['estado']===$e?'selected':'' ?>><?= escapar($e) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-grupo">
        <label class="form-etiqueta" for="competencia">Competencia</label>
        <select id="competencia" name="competencia" class="form-control">
            <option value="">Todas</option>
            <?php foreach ($competencias as $c): ?>
                <option value="<?= $c['idCompetencia'] ?>"
                    <?= (int)$filtros['competencia']===(int)$c['idCompetencia']?'selected':'' ?>>
                    <?= escapar($c['etiqueta']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-grupo">
        <label class="form-etiqueta" for="funcionario">Funcionario</label>
        <select id="funcionario" name="funcionario" class="form-control">
            <option value="">Todos</option>
            <?php foreach ($funcionarios as $f): ?>
                <option value="<?= escapar($f['documentoFuncionario']) ?>"
                    <?= $filtros['funcionario']===$f['documentoFuncionario']?'selected':'' ?>>
                    <?= escapar($f['nombreCompleto']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-grupo">
        <label class="form-etiqueta" for="ficha">N° Ficha</label>
        <input type="text" id="ficha" name="ficha" class="form-control"
               placeholder="Ej: 2750123" maxlength="20"
               value="<?= escapar($filtros['ficha']) ?>">
    </div>

    <div class="form-grupo" style="justify-content:flex-end;">
        <label class="form-etiqueta">&nbsp;</label>
        <div style="display:flex;gap:.5rem;">
            <button type="submit" class="btn btn-primario">Filtrar</button>
            <a href="/modulos/juicios/listar.php" class="btn btn-secundario">Limpiar</a>
        </div>
    </div>

</div>
</form>

<!-- Resumen rápido de estados -->
<?php if ($total > 0): ?>
<?php
$resumen = ['Aprobado' => 0, 'Por evaluar' => 0, 'No Aprobado' => 0];
foreach ($juicios as $j) {
    if (isset($resumen[$j['estadoJuicio']])) {
        $resumen[$j['estadoJuicio']]++;
    }
}
?>
<div style="display:flex;gap:.75rem;margin-bottom:1rem;flex-wrap:wrap;">
    <span class="badge badge-aprobado" style="font-size:.8rem;padding:4px 10px;">
        Aprobados en esta página: <?= $resumen['Aprobado'] ?>
    </span>
    <span class="badge badge-por-evaluar" style="font-size:.8rem;padding:4px 10px;">
        Por evaluar: <?= $resumen['Por evaluar'] ?>
    </span>
    <span class="badge badge-no-aprobado" style="font-size:.8rem;padding:4px 10px;">
        No aprobados: <?= $resumen['No Aprobado'] ?>
    </span>
    <span class="texto-sm texto-suave" style="align-self:center;">
        Total con filtros: <strong><?= $total ?></strong>
    </span>
</div>
<?php endif; ?>

<!-- Tabla -->
<div class="tabla-contenedor">
    <table class="tabla" id="tablaJuicios">
        <thead>
            <tr>
                <th style="width:38px;"><input type="checkbox" id="checkTodos" title="Seleccionar todo"></th>
                <th>#</th>
                <th>Aprendiz</th>
                <th>Competencia</th>
                <th>Resultado de aprendizaje</th>
                <th>Funcionario</th>
                <th>Estado</th>
                <th>Fecha y hora</th>
                <th style="text-align:center;">Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($juicios)): ?>
            <tr class="tabla-vacia"><td colspan="9">No se encontraron juicios con los filtros aplicados.</td></tr>
        <?php else: ?>
            <?php foreach ($juicios as $j): ?>
            <?php
            $clsBadge = match($j['estadoJuicio']) {
                'Aprobado'    => 'badge-aprobado',
                'No Aprobado' => 'badge-no-aprobado',
                default       => 'badge-por-evaluar',
            };
            ?>
            <tr>
                <td><input type="checkbox" class="check-fila" value="<?= (int)$j['idJuicioEvaluacion'] ?>"></td>
                <td class="texto-xs texto-suave"><?= $j['idJuicioEvaluacion'] ?></td>
                <td>
                    <a href="/modulos/aprendices/ver.php?id=<?= urlencode($j['documentoAprendiz']) ?>"
                       style="font-weight:600;">
                        <?= escapar($j['nombreAprendiz']) ?>
                    </a>
                    <div class="texto-xs texto-suave"><?= escapar($j['documentoAprendiz']) ?></div>
                </td>
                <td class="texto-sm">
                    <span class="badge badge-info" style="margin-bottom:2px;"><?= escapar($j['codigoCompetencia']) ?></span><br>
                    <span title="<?= escapar($j['nombreCompetencia']) ?>"
                          style="display:inline-block;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                        <?= escapar($j['nombreCompetencia']) ?>
                    </span>
                </td>
                <td class="texto-sm" style="max-width:200px;">
                    <span class="texto-xs texto-suave"><?= escapar($j['codigoResultado']) ?></span><br>
                    <span title="<?= escapar($j['nombreResultadoAprendizaje']) ?>"
                          style="display:inline-block;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                        <?= escapar($j['nombreResultadoAprendizaje']) ?>
                    </span>
                </td>
                <td class="texto-sm"><?= escapar($j['nombreFuncionario']) ?></td>
                <td><span class="badge <?= $clsBadge ?>"><?= escapar($j['estadoJuicio']) ?></span></td>
                <td class="texto-sm texto-suave"><?= formatearFecha($j['fechaHoraJuicio']) ?></td>
                <td>
                    <div class="tabla-acciones" style="justify-content:center;">
                        <a href="/modulos/juicios/editar.php?id=<?= $j['idJuicioEvaluacion'] ?>"
                           class="btn btn-xs btn-icono btn-editar" title="Editar">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </a>
                        <a href="/modulos/juicios/eliminar.php?id=<?= $j['idJuicioEvaluacion'] ?>"
                           class="btn btn-xs btn-icono btn-eliminar-suave btn-eliminar"
                           data-nombre="juicio #<?= $j['idJuicioEvaluacion'] ?>">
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

<!-- Paginación -->
<?php if ($totalPags > 1): ?>
<div class="paginacion">
    <div class="paginacion-info">
        Mostrando <?= min(($pagina-1)*$porPagina+1,$total) ?>–<?= min($pagina*$porPagina,$total) ?>
        de <strong><?= $total ?></strong> juicios
    </div>
    <nav class="paginacion-lista">
        <?php
        $qBase = http_build_query(array_filter([
            'estado'      => $filtros['estado'],
            'aprendiz'    => $filtros['aprendiz'],
            'competencia' => $filtros['competencia'] ?: '',
            'funcionario' => $filtros['funcionario'],
            'ficha'       => $filtros['ficha'],
        ]));
        $qBase = $qBase ? '&'.$qBase : '';
        ?>
        <a href="?pagina=<?= max(1,$pagina-1) ?><?= $qBase ?>"
           class="paginacion-enlace <?= $pagina===1?'deshabilitado':'' ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        </a>
        <?php for ($i=max(1,$pagina-2); $i<=min($totalPags,$pagina+2); $i++): ?>
            <a href="?pagina=<?= $i ?><?= $qBase ?>"
               class="paginacion-enlace <?= $i===$pagina?'activo':'' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <a href="?pagina=<?= min($totalPags,$pagina+1) ?><?= $qBase ?>"
           class="paginacion-enlace <?= $pagina===$totalPags?'deshabilitado':'' ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg>
        </a>
    </nav>
</div>
<?php endif; ?>

<script>
inicializarSeleccionMultiple({ urlEliminar: '/modulos/juicios/eliminar_lote.php' });
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
