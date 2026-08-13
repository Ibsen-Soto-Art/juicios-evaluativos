<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Reporte.php';

requerirLogin();

$modelo  = new Reporte();
$filtros = [
    'ficha'    => cadenaDesde($_GET, 'ficha', 20),
    'estado'   => enteroDesde($_GET, 'estado'),
    'busqueda' => cadenaDesde($_GET, 'busqueda', 100),
];

// Exportar CSV
if (cadenaDesde($_GET, 'exportar') === 'csv') {
    $datos = $modelo->tablaAvancePorAprendiz($filtros);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="avance_aprendices_' . date('Ymd_His') . '.csv"');
    header('Pragma: no-cache');

    $out = fopen('php://output', 'w');
    // BOM para Excel
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Documento', 'Aprendiz', 'Estado', 'Fichas', 'Total Juicios', 'Aprobados', 'No Aprobados', 'Por Evaluar', '% Avance'], ';');
    foreach ($datos as $fila) {
        fputcsv($out, [
            $fila['documentoAprendiz'],
            $fila['nombreAprendiz'],
            $fila['estado'],
            $fila['fichas'] ?? '',
            $fila['totalJuicios'],
            $fila['aprobados'],
            $fila['noAprobados'],
            $fila['porEvaluar'],
            $fila['porcentaje'] . '%',
        ], ';');
    }
    fclose($out);
    exit;
}

$aprendices = $modelo->tablaAvancePorAprendiz($filtros);
$fichas     = $modelo->fichasParaSelector();
$estados    = $modelo->estadosAprendiz();

$titulo = 'Reporte — Avance por aprendiz';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Avance académico por aprendiz</h2>
        <p>Porcentaje de resultados de aprendizaje aprobados por cada aprendiz</p>
    </div>
    <a href="?<?= http_build_query(array_merge($filtros, ['exportar' => 'csv'])) ?>"
       class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Exportar CSV
    </a>
</div>

<!-- Filtros -->
<form method="GET" action="">
    <div class="filtros-barra">
        <div class="form-grupo">
            <label class="form-etiqueta" for="busqueda">Buscar aprendiz</label>
            <div class="busqueda-rapida">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="busqueda" name="busqueda" class="form-control"
                       placeholder="Nombre o documento…"
                       value="<?= escapar($filtros['busqueda']) ?>">
            </div>
        </div>
        <div class="form-grupo">
            <label class="form-etiqueta" for="ficha">Ficha</label>
            <select id="ficha" name="ficha" class="form-control">
                <option value="">Todas las fichas</option>
                <?php foreach ($fichas as $f): ?>
                    <option value="<?= $f['numeroFicha'] ?>"
                        <?= $filtros['ficha']===$f['numeroFicha']?'selected':'' ?>>
                        <?= escapar($f['etiqueta']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-grupo">
            <label class="form-etiqueta" for="estado">Estado</label>
            <select id="estado" name="estado" class="form-control">
                <option value="">Todos</option>
                <?php foreach ($estados as $e): ?>
                    <option value="<?= $e['idEstadoAprendiz'] ?>"
                        <?= (int)$filtros['estado']===(int)$e['idEstadoAprendiz']?'selected':'' ?>>
                        <?= escapar($e['nombreEstado']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-grupo" style="justify-content:flex-end;">
            <label class="form-etiqueta">&nbsp;</label>
            <div style="display:flex;gap:.5rem;">
                <button type="submit" class="btn btn-primario">Filtrar</button>
                <a href="/modulos/reportes/avance_aprendiz.php" class="btn btn-secundario">Limpiar</a>
            </div>
        </div>
    </div>
</form>

<!-- Resumen -->
<?php if (!empty($aprendices)): ?>
<?php
$promedioGlobal = count($aprendices) > 0
    ? round(array_sum(array_column($aprendices, 'porcentaje')) / count($aprendices), 1)
    : 0;
$conJuicios = count(array_filter($aprendices, fn($a) => (int)$a['totalJuicios'] > 0));
?>
<div style="display:flex;gap:1rem;flex-wrap:wrap;margin-bottom:1rem;">
    <div class="tarjeta-kpi" style="flex:1;min-width:160px;">
        <div class="tarjeta-kpi__icono exito">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
        </div>
        <div class="tarjeta-kpi__valor"><?= $promedioGlobal ?>%</div>
        <div class="tarjeta-kpi__etiqueta">Avance promedio</div>
    </div>
    <div class="tarjeta-kpi" style="flex:1;min-width:160px;">
        <div class="tarjeta-kpi__icono">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        </div>
        <div class="tarjeta-kpi__valor"><?= count($aprendices) ?></div>
        <div class="tarjeta-kpi__etiqueta">Aprendices encontrados</div>
    </div>
    <div class="tarjeta-kpi" style="flex:1;min-width:160px;">
        <div class="tarjeta-kpi__icono info">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        </div>
        <div class="tarjeta-kpi__valor"><?= $conJuicios ?></div>
        <div class="tarjeta-kpi__etiqueta">Con juicios registrados</div>
    </div>
</div>
<?php endif; ?>

<div class="tabla-contenedor">
    <table class="tabla" id="tablaAvance">
        <thead>
            <tr>
                <th>Documento</th>
                <th>Aprendiz</th>
                <th>Estado</th>
                <th>Fichas</th>
                <th style="text-align:center;">Total</th>
                <th style="text-align:center;">Aprobados</th>
                <th style="text-align:center;">No aprobados</th>
                <th style="text-align:center;">Por evaluar</th>
                <th style="min-width:160px;">Avance</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($aprendices)): ?>
            <tr class="tabla-vacia"><td colspan="9">No se encontraron aprendices con los filtros aplicados.</td></tr>
        <?php else: ?>
            <?php foreach ($aprendices as $a):
                $pct     = (float)($a['porcentaje'] ?? 0);
                $clsRell = $pct >= 70 ? '' : ($pct >= 40 ? ' medio' : ' bajo');
                $est     = strtolower($a['estado']);
                $clsEst  = str_contains($est,'formaci') ? 'badge-activo' : (str_contains($est,'retira') ? 'badge-retirado' : 'badge-info');
            ?>
            <tr>
                <td class="texto-sm"><?= escapar($a['documentoAprendiz']) ?></td>
                <td>
                    <a href="/modulos/aprendices/ver.php?id=<?= urlencode($a['documentoAprendiz']) ?>"
                       style="font-weight:600;"><?= escapar($a['nombreAprendiz']) ?></a>
                </td>
                <td><span class="badge <?= $clsEst ?>"><?= escapar($a['estado']) ?></span></td>
                <td class="texto-sm texto-suave"><?= escapar($a['fichas'] ?? '—') ?></td>
                <td style="text-align:center;" class="texto-sm"><?= (int)$a['totalJuicios'] ?></td>
                <td style="text-align:center;"><span class="badge badge-aprobado"><?= (int)$a['aprobados'] ?></span></td>
                <td style="text-align:center;"><span class="badge badge-no-aprobado"><?= (int)$a['noAprobados'] ?></span></td>
                <td style="text-align:center;"><span class="badge badge-por-evaluar"><?= (int)$a['porEvaluar'] ?></span></td>
                <td>
                    <div style="display:flex;align-items:center;gap:.5rem;">
                        <div class="barra-progreso" style="flex:1;">
                            <div class="barra-progreso__relleno<?= $clsRell ?>" style="width:<?= $pct ?>%;"></div>
                        </div>
                        <span class="texto-sm negrita" style="min-width:42px;text-align:right;"><?= $pct ?>%</span>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
