<?php
/**
 * index.php — Dashboard ejecutivo con análisis de deserción
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/conexion.php';

requerirLogin();

$pdo = Conexion::obtener();

// ── KPIs base ────────────────────────────────────────────────────────────
$totalAprendices = (int)$pdo->query('SELECT COUNT(*) FROM `aprendiz`')->fetchColumn();

$estadosAprendices = $pdo->query(
    "SELECT ea.`nombreEstado`, COUNT(*) AS total
     FROM `aprendiz` a
     INNER JOIN `estadoAprendiz` ea ON ea.`idEstadoAprendiz` = a.`idEstadoAprendiz`
     GROUP BY ea.`nombreEstado`
     ORDER BY total DESC"
)->fetchAll();

$enFormacion = 0; $retirados = 0; $trasladados = 0;
foreach ($estadosAprendices as $e) {
    if (stripos($e['nombreEstado'], 'formaci') !== false) $enFormacion  = (int)$e['total'];
    if (stripos($e['nombreEstado'], 'retira')  !== false) $retirados    = (int)$e['total'];
    if (stripos($e['nombreEstado'], 'traslad') !== false) $trasladados  = (int)$e['total'];
}
$tasaDesercion = $totalAprendices > 0 ? round(($retirados / $totalAprendices) * 100, 1) : 0;

$juiciosPorEstado = [];
foreach ($pdo->query('SELECT `estadoJuicio`, COUNT(*) AS total FROM `juicioEvaluacion` GROUP BY `estadoJuicio`')->fetchAll() as $f) {
    $juiciosPorEstado[$f['estadoJuicio']] = (int)$f['total'];
}
$juiciosAprobados  = $juiciosPorEstado['Aprobado']    ?? 0;
$juiciosPorEvaluar = $juiciosPorEstado['Por evaluar'] ?? 0;
$juiciosNoAprobado = $juiciosPorEstado['No Aprobado'] ?? 0;
$totalJuicios      = array_sum($juiciosPorEstado);
$avancePromedio    = $totalJuicios > 0 ? round(($juiciosAprobados / $totalJuicios) * 100, 1) : 0;

// ── Datos para gráficas ───────────────────────────────────────────────────
$avancePorEstado = $pdo->query(
    "SELECT ea.`nombreEstado`,
            COUNT(DISTINCT a.`documentoAprendiz`) AS aprendices,
            COUNT(j.`idJuicioEvaluacion`) AS totalJuicios,
            SUM(CASE WHEN j.`estadoJuicio`='Aprobado' THEN 1 ELSE 0 END) AS aprobados,
            ROUND(SUM(CASE WHEN j.`estadoJuicio`='Aprobado' THEN 1 ELSE 0 END)
                  / NULLIF(COUNT(j.`idJuicioEvaluacion`),0)*100,1) AS pct
     FROM `aprendiz` a
     INNER JOIN `estadoAprendiz` ea ON ea.`idEstadoAprendiz` = a.`idEstadoAprendiz`
     LEFT JOIN `juicioEvaluacion` j ON j.`documentoAprendiz` = a.`documentoAprendiz`
     GROUP BY ea.`idEstadoAprendiz`, ea.`nombreEstado`
     ORDER BY aprendices DESC"
)->fetchAll();

$pctRetirados = 0; $pctActivos = 0;
foreach ($avancePorEstado as $r) {
    if (stripos($r['nombreEstado'], 'retira')  !== false) $pctRetirados = (float)($r['pct'] ?? 0);
    if (stripos($r['nombreEstado'], 'formaci') !== false) $pctActivos   = (float)($r['pct'] ?? 0);
}
$brechaAvance = round($pctActivos - $pctRetirados, 1);

$retiradosDetalle = $pdo->query(
    "SELECT CONCAT(a.`nombres`,' ',a.`apellidos`) AS nombre,
            a.`documentoAprendiz`,
            COUNT(j.`idJuicioEvaluacion`) AS totalJuicios,
            SUM(CASE WHEN j.`estadoJuicio`='Aprobado' THEN 1 ELSE 0 END) AS aprobados,
            ROUND(SUM(CASE WHEN j.`estadoJuicio`='Aprobado' THEN 1 ELSE 0 END)
                  / NULLIF(COUNT(j.`idJuicioEvaluacion`),0)*100,1) AS pct
     FROM `aprendiz` a
     INNER JOIN `estadoAprendiz` ea ON ea.`idEstadoAprendiz` = a.`idEstadoAprendiz`
     LEFT JOIN `juicioEvaluacion` j ON j.`documentoAprendiz` = a.`documentoAprendiz`
     WHERE ea.`nombreEstado` NOT LIKE '%formaci%'
     GROUP BY a.`documentoAprendiz`, a.`nombres`, a.`apellidos`
     ORDER BY pct DESC"
)->fetchAll();

$retSinAvance  = count(array_filter($retiradosDetalle, fn($r) => (float)($r['pct'] ?? 0) === 0.0));
$retConAvance  = count($retiradosDetalle) - $retSinAvance;
$retMejorPct   = !empty($retiradosDetalle) ? (float)($retiradosDetalle[0]['pct'] ?? 0) : 0;
$retMejorNombre = !empty($retiradosDetalle) ? $retiradosDetalle[0]['nombre'] : '';

$compRetirados = $pdo->query(
    "SELECT c.`nombreCompetencia`,
            COUNT(j.`idJuicioEvaluacion`) AS total,
            SUM(CASE WHEN j.`estadoJuicio`='Aprobado' THEN 1 ELSE 0 END) AS aprobados,
            ROUND(SUM(CASE WHEN j.`estadoJuicio`='Aprobado' THEN 1 ELSE 0 END)
                  / NULLIF(COUNT(j.`idJuicioEvaluacion`),0)*100,1) AS pct
     FROM `juicioEvaluacion` j
     INNER JOIN `aprendiz` a ON a.`documentoAprendiz` = j.`documentoAprendiz`
     INNER JOIN `estadoAprendiz` ea ON ea.`idEstadoAprendiz` = a.`idEstadoAprendiz`
     INNER JOIN `resultadoAprendizaje` ra ON ra.`idResultadoAprendizaje` = j.`idResultadoAprendizaje`
     INNER JOIN `competencia` c ON c.`idCompetencia` = ra.`idCompetencia`
     WHERE ea.`nombreEstado` NOT LIKE '%formaci%'
     GROUP BY c.`idCompetencia`, c.`nombreCompetencia`
     HAVING total > 0
     ORDER BY pct DESC
     LIMIT 6"
)->fetchAll();

$ultimosJuicios = $pdo->query(
    "SELECT j.`idJuicioEvaluacion`, j.`estadoJuicio`, j.`fechaHoraJuicio`,
            CONCAT(a.`nombres`, ' ', a.`apellidos`) AS nombreAprendiz,
            a.`documentoAprendiz`,
            c.`nombreCompetencia`,
            CONCAT(f.`nombres`, ' ', f.`apellidos`) AS nombreFuncionario
     FROM `juicioEvaluacion` j
     INNER JOIN `aprendiz`             a  ON a.`documentoAprendiz`       = j.`documentoAprendiz`
     INNER JOIN `resultadoAprendizaje` ra ON ra.`idResultadoAprendizaje` = j.`idResultadoAprendizaje`
     INNER JOIN `competencia`          c  ON c.`idCompetencia`           = ra.`idCompetencia`
     INNER JOIN `funcionario`          f  ON f.`documentoFuncionario`    = j.`documentoFuncionario`
     ORDER BY j.`fechaHoraJuicio` DESC LIMIT 5"
)->fetchAll();

// ── JSON para Chart.js ────────────────────────────────────────────────────
$estadosLabels = array_column($estadosAprendices, 'nombreEstado');
$estadosTotals = array_map('intval', array_column($estadosAprendices, 'total'));

$avanceLabels      = array_column($avancePorEstado, 'nombreEstado');
$avanceLabelsConN  = array_map(fn($r) => $r['nombreEstado'] . ' (n=' . (int)$r['aprendices'] . ')', $avancePorEstado);
$avancePcts        = array_map(fn($r) => (float)($r['pct'] ?? 0), $avancePorEstado);
$avanceCounts      = array_map(fn($r) => (int)$r['aprendices'], $avancePorEstado);
$avanceMaxAprendiz = max(array_map(fn($r) => (int)$r['aprendices'], $avancePorEstado) ?: [1]);

$retNombres  = array_map(fn($r) => mb_substr($r['nombre'], 0, 22) . (mb_strlen($r['nombre']) > 22 ? '…' : ''), $retiradosDetalle);
$retPcts     = array_map(fn($r) => (float)($r['pct'] ?? 0), $retiradosDetalle);
$retTotales  = array_map(fn($r) => (int)$r['totalJuicios'], $retiradosDetalle);

$compLabels = array_map(fn($r) => mb_strlen($r['nombreCompetencia']) > 32
    ? mb_substr($r['nombreCompetencia'], 0, 30) . '…'
    : $r['nombreCompetencia'], $compRetirados);
$compPcts = array_map(fn($r) => (float)($r['pct'] ?? 0), $compRetirados);

// ── Textos de análisis (dinámicos con datos reales) ───────────────────────
$analisisEstados = [
    "De los <strong>{$totalAprendices} aprendices</strong> registrados, <strong>{$retirados}</strong> han desertado, lo que representa una tasa de <strong>{$tasaDesercion}%</strong>.",
    $tasaDesercion < 10
        ? "La tasa de deserción está por debajo del 10%, lo que se considera aceptable en programas de formación técnica."
        : "La tasa supera el 10%; se recomienda revisar los factores de riesgo para reducirla.",
    "<strong>{$enFormacion} aprendices</strong> (" . round($enFormacion / max($totalAprendices, 1) * 100, 1) . "%) continúan activos en formación.",
    $trasladados > 0 ? "{$trasladados} aprendiz(ces) fueron trasladados a otra ficha o regional." : null,
    "Prioridad: identificar el momento exacto de deserción para implementar alertas tempranas.",
];

$analisisAvance = [
    "Los aprendices <strong>en formación</strong> llevan un avance promedio del <strong>{$pctActivos}%</strong> de juicios aprobados.",
    "Los aprendices <strong>retirados</strong> solo habían alcanzado el <strong style='color:#ef4444'>{$pctRetirados}%</strong> antes de abandonar.",
    "La brecha entre ambos grupos es de <strong>{$brechaAvance} puntos porcentuales</strong>, lo que confirma que la deserción ocurre en etapas muy iniciales.",
    $pctRetirados < 10
        ? "El bajo avance de los desertores sugiere que la mayor parte de abandonos se produce en las <strong>primeras semanas</strong> del programa."
        : "Algunos desertores alcanzaron un avance significativo antes de retirarse; analizar sus casos puede revelar causas estructurales.",
];

$analisisRetirados = [
    "Se analizaron <strong>" . count($retiradosDetalle) . " aprendices</strong> con estado diferente a 'En formación'.",
    "<strong>{$retSinAvance}</strong> de ellos desertaron con <strong>0% de avance</strong> — nunca aprobaron un solo resultado de aprendizaje.",
    $retConAvance > 0 ? "<strong>{$retConAvance}</strong> aprendice(s) sí habían logrado algún avance antes de retirarse." : null,
    !empty($retMejorNombre) ? "El mayor avance entre desertores lo tiene <strong>" . escapar($retMejorNombre) . "</strong> con <strong>{$retMejorPct}%</strong>." : null,
    "Intervenir con apoyo psicosocial o académico en los primeros 30 días podría prevenir la mayoría de estos casos.",
];

$pctPorEvaluar = $totalJuicios > 0 ? round($juiciosPorEvaluar / $totalJuicios * 100, 1) : 0;
$analisisJuicios = [
    "Se han registrado <strong>" . number_format($totalJuicios) . " juicios evaluativos</strong> en total.",
    "<strong>{$juiciosAprobados}</strong> juicios aprobados representan el <strong>{$avancePromedio}%</strong> del total.",
    "<strong>{$juiciosPorEvaluar}</strong> juicios (<strong>{$pctPorEvaluar}%</strong>) están pendientes de evaluación.",
    $juiciosNoAprobado > 0 ? "<strong>{$juiciosNoAprobado}</strong> juicios no aprobados requieren planes de mejora o nueva oportunidad." : "No se registran juicios en estado 'No Aprobado'.",
    $pctPorEvaluar > 50
        ? "El alto porcentaje de juicios 'Por evaluar' indica que los procesos formativos están en curso. Se recomienda agilizar la evaluación para medir el avance real."
        : "El ritmo de evaluación es adecuado; la mayoría de los juicios ya tiene un resultado definido.",
];

$analisisCompRetirados = [];
if (!empty($compRetirados)) {
    $mejor  = $compRetirados[0];
    $peor   = end($compRetirados);
    $analisisCompRetirados = [
        "Se analizaron <strong>" . count($compRetirados) . " competencias</strong> evaluadas a aprendices que posteriormente desertaron.",
        "La competencia con mayor aprobación entre desertores fue <strong>\"" . escapar(mb_substr($mejor['nombreCompetencia'], 0, 40)) . "\"</strong> con <strong>{$mejor['pct']}%</strong>.",
        (float)($peor['pct'] ?? 0) < 10
            ? "La competencia con menor aprobación (<strong>\"" . escapar(mb_substr($peor['nombreCompetencia'], 0, 40)) . "\"</strong> — {$peor['pct']}%) puede ser un factor de desmotivación que impulsa la deserción."
            : "Todas las competencias evaluadas tienen tasas de aprobación superiores al 10% entre desertores.",
        "Las competencias con tasa baja en desertores son candidatas para reforzar con tutorías preventivas.",
    ];
}

$titulo = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* ── Panel de análisis ─────────────────────────────────────────────── */
.btn-analisis {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    border: 1.5px solid var(--color-borde);
    background: transparent;
    color: var(--color-texto-suave);
    cursor: pointer;
    transition: background .15s, border-color .15s, color .15s, transform .15s;
    flex-shrink: 0;
}
.btn-analisis:hover {
    background: var(--color-primario-claro);
    border-color: var(--color-primario);
    color: var(--color-primario);
}
.btn-analisis.activo {
    background: var(--color-primario);
    border-color: var(--color-primario);
    color: #fff;
    transform: rotate(180deg);
}
.analisis-panel {
    overflow: hidden;
    max-height: 0;
    transition: max-height .35s cubic-bezier(.4,0,.2,1);
}
.analisis-panel.abierto {
    max-height: 600px;
}
.analisis-panel__inner {
    margin: 0 1.25rem 1.25rem;
    padding: 1rem 1.1rem;
    border-left: 3px solid var(--color-primario);
    background: var(--color-primario-claro, #f0fdf0);
    border-radius: 0 var(--radio-md) var(--radio-md) 0;
}
.analisis-panel__titulo {
    display: flex;
    align-items: center;
    gap: .5rem;
    font-size: .8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: var(--color-primario);
    margin-bottom: .65rem;
}
.analisis-panel__lista {
    list-style: none;
    padding: 0; margin: 0;
    display: flex;
    flex-direction: column;
    gap: .45rem;
}
.analisis-panel__lista li {
    font-size: .85rem;
    color: var(--color-texto);
    line-height: 1.5;
    padding-left: 1.1rem;
    position: relative;
}
.analisis-panel__lista li::before {
    content: '▸';
    position: absolute;
    left: 0;
    color: var(--color-primario);
    font-size: .75rem;
    top: .15em;
}
</style>

<div class="seccion-cabecera">
    <div>
        <h2>Dashboard</h2>
        <p>Resumen ejecutivo · Análisis de deserción y avance académico</p>
    </div>
</div>

<?php mostrarFlash(); ?>

<!-- ── KPIs ──────────────────────────────────────────────────────────────── -->
<div class="kpi-grid" style="margin-bottom:2rem;">
<?php
$kpisData = [
    ['titulo' => 'Total aprendices',  'valor' => $totalAprendices,   'color' => '',      'icono' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>'],
    ['titulo' => 'En formación',      'valor' => $enFormacion,        'color' => 'exito', 'icono' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>'],
    ['titulo' => 'Tasa de deserción', 'valor' => $tasaDesercion.'%', 'color' => 'error', 'icono' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'],
    ['titulo' => 'Juicios aprobados', 'valor' => $juiciosAprobados,  'color' => 'exito', 'icono' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>'],
    ['titulo' => 'Avance promedio',   'valor' => $avancePromedio.'%','color' => '',      'icono' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>'],
];
foreach ($kpisData as $k):
    $titulo = $k['titulo']; $valor = $k['valor']; $color = $k['color']; $icono = $k['icono'];
    include __DIR__ . '/../includes/componentes/tarjeta_kpi.php';
endforeach;
?>
</div>

<!-- ── Fila 1: Estado aprendices + Avance comparativo ───────────────────── -->
<div style="display:grid; grid-template-columns:1fr 1.6fr; gap:1.5rem; margin-bottom:1.5rem;">

    <!-- Donut: estados -->
    <div class="tarjeta">
        <div class="tarjeta-cabecera">
            <h2>Estado de aprendices</h2>
            <button class="btn-analisis" onclick="toggleAnalisis(this)" title="Ver análisis de esta gráfica" aria-expanded="false">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="8"/><line x1="12" y1="12" x2="12" y2="16"/></svg>
            </button>
        </div>
        <div class="analisis-panel" id="analisis-estados">
            <div class="analisis-panel__inner">
                <div class="analisis-panel__titulo">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 1 7 7c0 2.5-1.3 4.7-3.3 6H8.3A7 7 0 0 1 12 2z"/></svg>
                    Análisis
                </div>
                <ul class="analisis-panel__lista">
                    <?php foreach (array_filter($analisisEstados) as $item): ?>
                    <li><?= $item ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <div class="tarjeta-cuerpo" style="display:flex;flex-direction:column;align-items:center;gap:1rem;">
            <div style="position:relative;width:200px;height:200px;">
                <canvas id="chartEstados"></canvas>
                <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;pointer-events:none;">
                    <div style="font-size:2rem;font-weight:800;color:var(--color-texto);line-height:1;"><?= $tasaDesercion ?>%</div>
                    <div style="font-size:.7rem;color:var(--color-texto-suave);text-transform:uppercase;letter-spacing:.05em;">deserción</div>
                </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:.4rem;width:100%;">
                <?php
                $coloresEstados = ['#39A900','#ef4444','#f59e0b','#3b82f6','#8b5cf6'];
                foreach ($estadosAprendices as $idx => $e):
                    $clr = $coloresEstados[$idx % count($coloresEstados)];
                    $pct = $totalAprendices > 0 ? round($e['total'] / $totalAprendices * 100, 1) : 0;
                ?>
                <div style="display:flex;align-items:center;gap:.6rem;font-size:.83rem;">
                    <span style="width:10px;height:10px;border-radius:50%;background:<?= $clr ?>;flex-shrink:0;"></span>
                    <span style="flex:1;"><?= escapar($e['nombreEstado']) ?></span>
                    <strong><?= $e['total'] ?></strong>
                    <span style="color:var(--color-texto-suave);">(<?= $pct ?>%)</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Barras horizontales: avance por estado -->
    <div class="tarjeta">
        <div class="tarjeta-cabecera">
            <h2>Avance académico por estado</h2>
            <div style="display:flex;align-items:center;gap:.75rem;">
                <span class="texto-sm texto-suave">% juicios aprobados</span>
                <button class="btn-analisis" onclick="toggleAnalisis(this)" title="Ver análisis de esta gráfica" aria-expanded="false">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="8"/><line x1="12" y1="12" x2="12" y2="16"/></svg>
                </button>
            </div>
        </div>
        <div class="analisis-panel" id="analisis-avance">
            <div class="analisis-panel__inner">
                <div class="analisis-panel__titulo">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 1 7 7c0 2.5-1.3 4.7-3.3 6H8.3A7 7 0 0 1 12 2z"/></svg>
                    Análisis
                </div>
                <ul class="analisis-panel__lista">
                    <?php foreach (array_filter($analisisAvance) as $item): ?>
                    <li><?= $item ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <div class="tarjeta-cuerpo">
            <canvas id="chartAvanceEstado" style="max-height:220px;"></canvas>
            <p class="texto-sm texto-suave" style="margin-top:1rem;text-align:center;">
                Los aprendices <strong>retirados</strong> habían aprobado en promedio solo el
                <strong style="color:#ef4444;"><?= $pctRetirados ?>%</strong>
                de sus resultados al momento de desertar.
            </p>
        </div>
    </div>

</div>

<!-- ── Fila 2: Desertores individuales + Juicios estado ─────────────────── -->
<div style="display:grid; grid-template-columns:1.6fr 1fr; gap:1.5rem; margin-bottom:1.5rem;">

    <!-- Barras: avance individual retirados -->
    <div class="tarjeta">
        <div class="tarjeta-cabecera">
            <h2>¿Hasta dónde llegaron los desertores?</h2>
            <div style="display:flex;align-items:center;gap:.75rem;">
                <span class="texto-sm texto-suave">Avance individual (% aprobado)</span>
                <button class="btn-analisis" onclick="toggleAnalisis(this)" title="Ver análisis de esta gráfica" aria-expanded="false">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="8"/><line x1="12" y1="12" x2="12" y2="16"/></svg>
                </button>
            </div>
        </div>
        <div class="analisis-panel" id="analisis-retirados">
            <div class="analisis-panel__inner">
                <div class="analisis-panel__titulo">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 1 7 7c0 2.5-1.3 4.7-3.3 6H8.3A7 7 0 0 1 12 2z"/></svg>
                    Análisis
                </div>
                <ul class="analisis-panel__lista">
                    <?php foreach (array_filter($analisisRetirados) as $item): ?>
                    <li><?= $item ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <div class="tarjeta-cuerpo">
            <canvas id="chartRetirados" style="max-height:260px;"></canvas>
        </div>
    </div>

    <!-- Donut: estado de juicios -->
    <div class="tarjeta">
        <div class="tarjeta-cabecera">
            <h2>Estado de juicios</h2>
            <button class="btn-analisis" onclick="toggleAnalisis(this)" title="Ver análisis de esta gráfica" aria-expanded="false">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="8"/><line x1="12" y1="12" x2="12" y2="16"/></svg>
            </button>
        </div>
        <div class="analisis-panel" id="analisis-juicios">
            <div class="analisis-panel__inner">
                <div class="analisis-panel__titulo">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 1 7 7c0 2.5-1.3 4.7-3.3 6H8.3A7 7 0 0 1 12 2z"/></svg>
                    Análisis
                </div>
                <ul class="analisis-panel__lista">
                    <?php foreach (array_filter($analisisJuicios) as $item): ?>
                    <li><?= $item ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <div class="tarjeta-cuerpo" style="display:flex;flex-direction:column;align-items:center;gap:1rem;">
            <div style="position:relative;width:180px;height:180px;">
                <canvas id="chartJuicios"></canvas>
                <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;pointer-events:none;">
                    <div style="font-size:1.6rem;font-weight:800;color:var(--color-texto);line-height:1;"><?= number_format($totalJuicios) ?></div>
                    <div style="font-size:.7rem;color:var(--color-texto-suave);text-transform:uppercase;letter-spacing:.05em;">total</div>
                </div>
            </div>
            <?php
            $labJuicios = ['Aprobado','Por evaluar','No Aprobado'];
            $valJuicios = [$juiciosAprobados, $juiciosPorEvaluar, $juiciosNoAprobado];
            $clrJuicios = ['#39A900','#f59e0b','#ef4444'];
            foreach ($labJuicios as $idx => $lbl):
                $pct = $totalJuicios > 0 ? round($valJuicios[$idx] / $totalJuicios * 100, 1) : 0;
            ?>
            <div style="display:flex;align-items:center;gap:.6rem;font-size:.83rem;width:100%;">
                <span style="width:10px;height:10px;border-radius:50%;background:<?= $clrJuicios[$idx] ?>;flex-shrink:0;"></span>
                <span style="flex:1;"><?= $lbl ?></span>
                <strong><?= number_format($valJuicios[$idx]) ?></strong>
                <span style="color:var(--color-texto-suave);">(<?= $pct ?>%)</span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>

<!-- ── Fila 3: Competencias desertores ───────────────────────────────────── -->
<?php if (!empty($compRetirados)): ?>
<div style="margin-bottom:1.5rem;">
    <div class="tarjeta">
        <div class="tarjeta-cabecera">
            <h2>Rendimiento por competencia — aprendices retirados</h2>
            <div style="display:flex;align-items:center;gap:.75rem;">
                <span class="texto-sm texto-suave">Tasa de aprobación antes de desertar</span>
                <button class="btn-analisis" onclick="toggleAnalisis(this)" title="Ver análisis de esta gráfica" aria-expanded="false">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="8"/><line x1="12" y1="12" x2="12" y2="16"/></svg>
                </button>
            </div>
        </div>
        <div class="analisis-panel" id="analisis-comp">
            <div class="analisis-panel__inner">
                <div class="analisis-panel__titulo">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 1 7 7c0 2.5-1.3 4.7-3.3 6H8.3A7 7 0 0 1 12 2z"/></svg>
                    Análisis
                </div>
                <ul class="analisis-panel__lista">
                    <?php foreach (array_filter($analisisCompRetirados) as $item): ?>
                    <li><?= $item ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <div class="tarjeta-cuerpo">
            <canvas id="chartCompRetirados" style="max-height:220px;"></canvas>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ── Últimos juicios ───────────────────────────────────────────────────── -->
<div class="tarjeta" style="margin-bottom:1.5rem;">
    <div class="tarjeta-cabecera">
        <h2>Últimos juicios registrados</h2>
        <a href="/modulos/juicios/listar.php" class="btn btn-secundario btn-sm">
            Ver todos
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg>
        </a>
    </div>
    <?php if (empty($ultimosJuicios)): ?>
        <div class="tarjeta-cuerpo"><p class="texto-suave texto-sm texto-centro">No hay juicios registrados todavía.</p></div>
    <?php else: ?>
        <div class="tabla-contenedor" style="border:none;border-radius:0;box-shadow:none;">
            <table class="tabla">
                <thead><tr><th>Aprendiz</th><th>Competencia</th><th>Funcionario</th><th>Estado</th><th>Fecha</th></tr></thead>
                <tbody>
                <?php foreach ($ultimosJuicios as $j):
                    $cls = match($j['estadoJuicio']) { 'Aprobado' => 'badge-aprobado', 'No Aprobado' => 'badge-no-aprobado', default => 'badge-por-evaluar' };
                ?>
                    <tr>
                        <td><a href="/modulos/aprendices/ver.php?id=<?= urlencode($j['documentoAprendiz']) ?>"><?= escapar($j['nombreAprendiz']) ?></a></td>
                        <td class="texto-sm"><?= escapar($j['nombreCompetencia']) ?></td>
                        <td class="texto-sm"><?= escapar($j['nombreFuncionario']) ?></td>
                        <td><span class="badge <?= $cls ?>"><?= escapar($j['estadoJuicio']) ?></span></td>
                        <td class="texto-sm texto-suave"><?= formatearFecha($j['fechaHoraJuicio']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- ── Chart.js ──────────────────────────────────────────────────────────── -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
Chart.defaults.font.family = "'Inter','Segoe UI',sans-serif";
Chart.defaults.color = '#6b7280';

const VERDE = '#39A900', ROJO = '#ef4444', AMBAR = '#f59e0b', AZUL = '#3b82f6', MORADO = '#8b5cf6';

// Toggle panel análisis
function toggleAnalisis(btn) {
    const tarjeta = btn.closest('.tarjeta');
    const panel   = tarjeta.querySelector('.analisis-panel');
    if (!panel) return;
    const abierto = panel.classList.toggle('abierto');
    btn.classList.toggle('activo', abierto);
    btn.setAttribute('aria-expanded', abierto);
}

// 1. Donut estados aprendices
new Chart(document.getElementById('chartEstados'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($estadosLabels) ?>,
        datasets: [{ data: <?= json_encode($estadosTotals) ?>, backgroundColor: [VERDE,ROJO,AMBAR,AZUL,MORADO], borderWidth:3, borderColor:'#fff', hoverOffset:6 }]
    },
    options: { cutout:'68%', plugins:{ legend:{display:false}, tooltip:{ callbacks:{ label: ctx => ` ${ctx.label}: ${ctx.raw} aprendices` } } } }
});

// 2. Barras horizontales: avance por estado + conteo aprendices
new Chart(document.getElementById('chartAvanceEstado'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($avanceLabelsConN) ?>,
        datasets: [
            {
                label: '% Aprobados',
                data: <?= json_encode($avancePcts) ?>,
                backgroundColor: <?= json_encode(array_map(fn($l) => stripos($l,'retira')!==false ? '#ef444466' : (stripos($l,'traslad')!==false ? '#f59e0b66' : '#39A90066'), $avanceLabels)) ?>,
                borderColor:     <?= json_encode(array_map(fn($l) => stripos($l,'retira')!==false ? '#ef4444'   : (stripos($l,'traslad')!==false ? '#f59e0b'   : '#39A900'),   $avanceLabels)) ?>,
                borderWidth: 2,
                borderRadius: 6,
                borderSkipped: false,
                yAxisID: 'y',
                xAxisID: 'x',
            },
            {
                label: 'Aprendices',
                data: <?= json_encode($avanceCounts) ?>,
                backgroundColor: '#3b82f620',
                borderColor: '#3b82f6',
                borderWidth: 2,
                borderRadius: 6,
                borderSkipped: false,
                yAxisID: 'y',
                xAxisID: 'x2',
            }
        ]
    },
    options: {
        indexAxis: 'y',
        scales: {
            x: {
                min: 0, max: 100,
                position: 'bottom',
                grid: { color: '#f3f4f6' },
                ticks: { callback: v => v + '%' },
                title: { display: true, text: '% Aprobados', font: { size: 11 } },
            },
            x2: {
                min: 0, max: <?= $avanceMaxAprendiz + (int)ceil($avanceMaxAprendiz * 0.2) ?>,
                position: 'top',
                grid: { display: false },
                ticks: { callback: v => Number.isInteger(v) ? v + ' ap.' : '' },
                title: { display: true, text: 'Nº aprendices', font: { size: 11 } },
            },
            y: { grid: { display: false } }
        },
        plugins: {
            legend: {
                display: true,
                labels: { usePointStyle: true, pointStyle: 'rect', padding: 16, font: { size: 12 } }
            },
            tooltip: {
                callbacks: {
                    label: ctx => ctx.datasetIndex === 0
                        ? ` Avance: ${ctx.raw}%`
                        : ` Aprendices: ${ctx.raw}`,
                    footer: ctx => {
                        const pcts    = <?= json_encode($avancePcts) ?>;
                        const counts  = <?= json_encode($avanceCounts) ?>;
                        const i       = ctx[0].dataIndex;
                        return counts[i] === 1
                            ? '⚠ Solo 1 aprendiz — dato no representativo'
                            : `Muestra: ${counts[i]} aprendices · ${pcts[i]}% aprobado`;
                    }
                }
            }
        }
    }
});

// 3. Barras: avance individual retirados + línea referencia
new Chart(document.getElementById('chartRetirados'), {
    type:'bar',
    data:{
        labels: <?= json_encode($retNombres) ?>,
        datasets:[
            { label:'% Aprobado', data: <?= json_encode($retPcts) ?>,
              backgroundColor: ctx => { const v=ctx.raw; return v===0?'#fca5a5':v<15?'#f87171':v<40?'#fb923c':'#f59e0b'; },
              borderRadius:6, borderSkipped:false },
            { label:'Promedio activos (<?= $avancePromedio ?>%)', data:Array(<?= count($retNombres) ?>).fill(<?= $avancePromedio ?>),
              type:'line', borderColor:VERDE, borderWidth:2, borderDash:[6,4], pointRadius:0, fill:false }
        ]
    },
    options:{
        scales:{ y:{min:0,max:100,grid:{color:'#f3f4f6'},ticks:{callback:v=>v+'%'}}, x:{grid:{display:false},ticks:{maxRotation:30}} },
        plugins:{ legend:{display:true,labels:{usePointStyle:true,pointStyle:'circle',padding:16,font:{size:12}}},
            tooltip:{ callbacks:{ afterLabel: ctx => { if(ctx.datasetIndex===1)return''; const t=<?= json_encode($retTotales) ?>; return `Juicios evaluados: ${t[ctx.dataIndex]}`; } } } }
    }
});

// 4. Donut estado juicios
new Chart(document.getElementById('chartJuicios'), {
    type:'doughnut',
    data:{ labels:['Aprobado','Por evaluar','No Aprobado'], datasets:[{ data:[<?= $juiciosAprobados ?>,<?= $juiciosPorEvaluar ?>,<?= $juiciosNoAprobado ?>], backgroundColor:[VERDE,AMBAR,ROJO], borderWidth:3, borderColor:'#fff', hoverOffset:6 }] },
    options:{ cutout:'68%', plugins:{ legend:{display:false}, tooltip:{callbacks:{label:ctx=>` ${ctx.label}: ${ctx.raw.toLocaleString()}`}} } }
});

<?php if (!empty($compRetirados)): ?>
// 5. Barras competencias desertores
new Chart(document.getElementById('chartCompRetirados'), {
    type:'bar',
    data:{
        labels: <?= json_encode($compLabels) ?>,
        datasets:[{ label:'% Aprobación', data: <?= json_encode($compPcts) ?>,
            backgroundColor: ctx => { const v=ctx.raw; return v>=60?VERDE:v>=30?AMBAR:ROJO; },
            borderRadius:6, borderSkipped:false }]
    },
    options:{
        scales:{ y:{min:0,max:100,grid:{color:'#f3f4f6'},ticks:{callback:v=>v+'%'}}, x:{grid:{display:false},ticks:{maxRotation:25,font:{size:11}}} },
        plugins:{ legend:{display:false}, tooltip:{callbacks:{label:ctx=>` ${ctx.raw}% de aprobación`}} }
    }
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
