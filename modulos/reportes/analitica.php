<?php
/**
 * analitica.php — Reportes analíticos detallados.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Reporte.php';

requerirLogin();

$modelo            = new Reporte();
$kpis              = $modelo->kpisGlobales();
$porEstadoAprendiz = $modelo->aprendicesPorEstado();
$porEstadoJuicio   = $modelo->juiciosPorEstado();
$aprobCompetencia  = $modelo->aprobacionPorCompetencia();
$pendientes        = $modelo->juiciosPendientes();

$totalAprendices = (int)$kpis['totalAprendices'];
$totalJuicios    = (int)$kpis['totalJuicios'];

// Exportar CSV de aprobación por competencia
if (isset($_GET['exportar']) && $_GET['exportar'] === 'competencias') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="aprobacion_competencias_' . date('Ymd') . '.csv"');
    echo "\xEF\xBB\xBF"; // BOM UTF-8
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Código', 'Competencia', 'Programa', 'Total juicios', 'Aprobados', 'No aprobados', 'Por evaluar', '% Aprobación'], ';');
    foreach ($aprobCompetencia as $f) {
        fputcsv($out, [
            $f['codigoCompetencia'],
            $f['nombreCompetencia'],
            $f['nombrePrograma'],
            $f['totalJuicios'],
            $f['aprobados'],
            $f['noAprobados'],
            $f['porEvaluar'],
            $f['porcentaje'],
        ], ';');
    }
    fclose($out);
    exit;
}

// Torta aprendices por estado
$coloresEstado = ['#39A900', '#dc2626', '#d97706', '#0284c7', '#6366f1', '#64748b'];
$segmentos = [];
$acumulado = 0;
foreach ($porEstadoAprendiz as $i => $fila) {
    $pct = $totalAprendices > 0 ? ($fila['total'] / $totalAprendices) * 100 : 0;
    $segmentos[] = [
        'etiqueta' => $fila['nombreEstado'],
        'total'    => (int)$fila['total'],
        'pct'      => round($pct, 1),
        'color'    => $coloresEstado[$i % count($coloresEstado)],
        'desde'    => $acumulado,
        'hasta'    => $acumulado + $pct,
    ];
    $acumulado += $pct;
}
$conicGradient = implode(', ', array_map(
    fn($s) => "{$s['color']} {$s['desde']}% {$s['hasta']}%",
    $segmentos
));

$titulo = 'Análisis — Reportes';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Análisis detallado</h2>
        <p>Gráficos, estadísticas y reportes del sistema de juicios evaluativos</p>
    </div>
    <a href="/public/index.php" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
        Dashboard ejecutivo
    </a>
</div>

<!-- KPIs completos -->
<div class="kpi-grid" style="margin-bottom:1.5rem;">
    <?php
    $kpiItems = [
        ['valor' => $kpis['totalAprendices'],           'titulo' => 'Aprendices',       'color' => ''],
        ['valor' => $kpis['totalFichas'],                'titulo' => 'Fichas',           'color' => 'info'],
        ['valor' => $kpis['totalCompetencias'],          'titulo' => 'Competencias',     'color' => 'info'],
        ['valor' => $kpis['totalFuncionarios'],          'titulo' => 'Funcionarios',     'color' => ''],
        ['valor' => $kpis['totalJuicios'],               'titulo' => 'Total juicios',    'color' => ''],
        ['valor' => $kpis['juiciosAprobados'],           'titulo' => 'Aprobados',        'color' => 'exito'],
        ['valor' => $kpis['juiciosPorEvaluar'],          'titulo' => 'Por evaluar',      'color' => 'acento'],
        ['valor' => $kpis['juiciosNoAprobados'],         'titulo' => 'No aprobados',     'color' => 'error'],
        ['valor' => ($kpis['avancePromedio'] ?? 0).'%',  'titulo' => 'Avance promedio',  'color' => 'exito'],
    ];
    $icono = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>';
    foreach ($kpiItems as $k):
        $titulo = $k['titulo'];
        $valor  = $k['valor'];
        $color  = $k['color'];
        include __DIR__ . '/../../includes/componentes/tarjeta_kpi.php';
    endforeach;
    ?>
</div>

<!-- Gráficos: barras juicios + torta aprendices -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem;">

    <!-- Barras: juicios por estado -->
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><h2>Juicios por estado</h2></div>
        <div class="tarjeta-cuerpo">
        <?php if ($totalJuicios === 0): ?>
            <p class="texto-suave texto-sm texto-centro">Sin datos.</p>
        <?php else:
            $coloresJuicio = ['Aprobado' => '#16a34a', 'Por evaluar' => '#d97706', 'No Aprobado' => '#dc2626'];
            $maxJ = max(array_column($porEstadoJuicio, 'total')) ?: 1;
        ?>
            <div style="display:flex;align-items:flex-end;gap:1.5rem;height:208px;padding-bottom:32px;position:relative;">
                <div style="position:absolute;bottom:32px;left:0;right:0;height:1px;background:var(--color-borde);"></div>
                <?php foreach ($porEstadoJuicio as $fila):
                    $alto  = (int)round(((int)$fila['total'] / $maxJ) * 160);
                    $color = $coloresJuicio[$fila['estadoJuicio']] ?? '#64748b';
                    $pct   = round(((int)$fila['total'] / $totalJuicios) * 100, 1);
                ?>
                <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;position:relative;">
                    <span style="font-size:.75rem;font-weight:700;color:var(--color-texto);"><?= $fila['total'] ?></span>
                    <div style="width:100%;max-width:80px;height:<?= max($alto,4) ?>px;background:<?= $color ?>;border-radius:6px 6px 0 0;"></div>
                    <span style="position:absolute;bottom:-28px;font-size:.7rem;color:var(--color-texto-suave);text-align:center;width:120%;">
                        <?= escapar($fila['estadoJuicio']) ?><br><strong><?= $pct ?>%</strong>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        </div>
    </div>

    <!-- Torta: aprendices por estado -->
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><h2>Aprendices por estado</h2></div>
        <div class="tarjeta-cuerpo">
        <?php if ($totalAprendices === 0): ?>
            <p class="texto-suave texto-sm texto-centro">Sin datos.</p>
        <?php else: ?>
            <div style="display:flex;align-items:center;gap:2rem;flex-wrap:wrap;">
                <div style="width:150px;height:150px;border-radius:50%;flex-shrink:0;
                            background:conic-gradient(<?= $conicGradient ?>);
                            box-shadow:var(--sombra-base);"></div>
                <div style="display:flex;flex-direction:column;gap:.6rem;flex:1;">
                    <?php foreach ($segmentos as $s): ?>
                    <div style="display:flex;align-items:center;gap:.5rem;">
                        <span style="width:12px;height:12px;border-radius:3px;background:<?= $s['color'] ?>;flex-shrink:0;"></span>
                        <span class="texto-sm" style="flex:1;"><?= escapar($s['etiqueta']) ?></span>
                        <span class="texto-sm negrita"><?= $s['total'] ?></span>
                        <span class="texto-xs texto-suave"><?= $s['pct'] ?>%</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        </div>
    </div>

</div>

<!-- Top 10 competencias con mayor aprobación -->
<div class="tarjeta" style="margin-bottom:1.5rem;">
    <div class="tarjeta-cabecera">
        <h2>Aprobación por competencia</h2>
        <a href="?exportar=competencias" class="btn btn-secundario btn-sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Exportar CSV
        </a>
    </div>
    <?php if (empty($aprobCompetencia)): ?>
        <div class="tarjeta-cuerpo"><p class="texto-suave texto-sm texto-centro">Sin datos.</p></div>
    <?php else: ?>
    <div class="tabla-contenedor" style="border:none;box-shadow:none;border-radius:0;">
        <table class="tabla">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Competencia</th>
                    <th>Programa</th>
                    <th style="text-align:center;">Total</th>
                    <th style="text-align:center;">Aprobados</th>
                    <th style="text-align:center;">No aprobados</th>
                    <th style="text-align:center;">Por evaluar</th>
                    <th style="min-width:160px;">Aprobación</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($aprobCompetencia as $fila):
                $pct     = (float)($fila['porcentaje'] ?? 0);
                $clsRell = $pct >= 70 ? '' : ($pct >= 40 ? ' medio' : ' bajo');
            ?>
            <tr>
                <td><span class="badge badge-info"><?= escapar($fila['codigoCompetencia']) ?></span></td>
                <td style="font-weight:600;"><?= escapar($fila['nombreCompetencia']) ?></td>
                <td class="texto-sm texto-suave"><?= escapar($fila['nombrePrograma']) ?></td>
                <td style="text-align:center;"><?= (int)$fila['totalJuicios'] ?></td>
                <td style="text-align:center;"><span class="badge badge-aprobado"><?= (int)$fila['aprobados'] ?></span></td>
                <td style="text-align:center;"><span class="badge badge-no-aprobado"><?= (int)$fila['noAprobados'] ?></span></td>
                <td style="text-align:center;"><span class="badge badge-por-evaluar"><?= (int)$fila['porEvaluar'] ?></span></td>
                <td>
                    <div style="display:flex;align-items:center;gap:.5rem;">
                        <div class="barra-progreso" style="flex:1;">
                            <div class="barra-progreso__relleno<?= $clsRell ?>" style="width:<?= $pct ?>%;"></div>
                        </div>
                        <span class="texto-sm negrita" style="min-width:38px;text-align:right;"><?= $pct ?>%</span>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Juicios pendientes de evaluación -->
<div class="tarjeta">
    <div class="tarjeta-cabecera">
        <h2>Juicios pendientes de evaluación</h2>
        <span class="badge badge-por-evaluar"><?= count($pendientes) ?></span>
    </div>
    <?php if (empty($pendientes)): ?>
        <div class="tarjeta-cuerpo"><p class="texto-suave texto-sm texto-centro">No hay juicios pendientes. ✓</p></div>
    <?php else: ?>
    <div class="tabla-contenedor" style="border:none;box-shadow:none;border-radius:0;">
        <table class="tabla">
            <thead>
                <tr>
                    <th>Aprendiz</th>
                    <th>Competencia</th>
                    <th>Resultado</th>
                    <th>Funcionario</th>
                    <th>Fecha registro</th>
                    <th style="text-align:center;">Acción</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($pendientes as $p): ?>
            <tr>
                <td>
                    <a href="/modulos/aprendices/ver.php?id=<?= urlencode($p['documentoAprendiz']) ?>"
                       style="font-weight:600;"><?= escapar($p['nombreAprendiz']) ?></a>
                </td>
                <td class="texto-sm"><?= escapar($p['nombreCompetencia']) ?></td>
                <td class="texto-sm">
                    <span class="texto-xs texto-suave"><?= escapar($p['codigoResultado']) ?></span><br>
                    <?= escapar($p['nombreResultadoAprendizaje']) ?>
                </td>
                <td class="texto-sm"><?= escapar($p['nombreFuncionario']) ?></td>
                <td class="texto-sm texto-suave"><?= formatearFecha($p['fechaHoraJuicio']) ?></td>
                <td style="text-align:center;">
                    <a href="/modulos/juicios/editar.php?id=<?= $p['idJuicioEvaluacion'] ?>"
                       class="btn btn-primario btn-sm">Evaluar</a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
