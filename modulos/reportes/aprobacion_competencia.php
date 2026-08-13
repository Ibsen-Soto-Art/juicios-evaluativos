<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Reporte.php';

requerirLogin();

$modelo = new Reporte();
$datos  = $modelo->aprobacionPorCompetencia();

// Exportar CSV
if (cadenaDesde($_GET, 'exportar') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="aprobacion_competencias_' . date('Ymd_His') . '.csv"');
    header('Pragma: no-cache');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Código', 'Competencia', 'Programa', 'Total Juicios', 'Aprobados', 'No Aprobados', 'Por Evaluar', '% Aprobación'], ';');
    foreach ($datos as $fila) {
        fputcsv($out, [
            $fila['codigoCompetencia'],
            $fila['nombreCompetencia'],
            $fila['nombrePrograma'],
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

// KPIs resumen
$totalJuiciosTodos = array_sum(array_column($datos, 'totalJuicios'));
$totalAprobados    = array_sum(array_column($datos, 'aprobados'));
$promedioAprobacion = count($datos) > 0
    ? round(array_sum(array_column($datos, 'porcentaje')) / count($datos), 1)
    : 0;
$topCompetencia = !empty($datos) ? $datos[0] : null;

$titulo = 'Reporte — Aprobación por competencia';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Aprobación por competencia</h2>
        <p>Tasa de aprobación de juicios evaluativos agrupada por competencia</p>
    </div>
    <a href="?exportar=csv" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Exportar CSV
    </a>
</div>

<!-- KPIs -->
<div class="kpi-grid" style="margin-bottom:1.5rem;">
    <div class="tarjeta-kpi">
        <div class="tarjeta-kpi__icono"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div>
        <div class="tarjeta-kpi__valor"><?= count($datos) ?></div>
        <div class="tarjeta-kpi__etiqueta">Competencias evaluadas</div>
    </div>
    <div class="tarjeta-kpi">
        <div class="tarjeta-kpi__icono info"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg></div>
        <div class="tarjeta-kpi__valor"><?= $totalJuiciosTodos ?></div>
        <div class="tarjeta-kpi__etiqueta">Total juicios</div>
    </div>
    <div class="tarjeta-kpi">
        <div class="tarjeta-kpi__icono exito"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg></div>
        <div class="tarjeta-kpi__valor"><?= $totalAprobados ?></div>
        <div class="tarjeta-kpi__etiqueta">Total aprobados</div>
    </div>
    <div class="tarjeta-kpi">
        <div class="tarjeta-kpi__icono exito"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></div>
        <div class="tarjeta-kpi__valor"><?= $promedioAprobacion ?>%</div>
        <div class="tarjeta-kpi__etiqueta">Aprobación promedio</div>
    </div>
</div>

<!-- Gráfico de barras horizontales -->
<?php if (!empty($datos)): ?>
<div class="tarjeta" style="margin-bottom:1.5rem;">
    <div class="tarjeta-cabecera"><h2>Comparativo visual</h2></div>
    <div class="tarjeta-cuerpo">
        <div style="display:flex;flex-direction:column;gap:.85rem;">
        <?php foreach (array_slice($datos, 0, 10) as $fila):
            $pct     = (float)($fila['porcentaje'] ?? 0);
            $clsRell = $pct >= 70 ? '' : ($pct >= 40 ? ' medio' : ' bajo');
        ?>
            <div>
                <div style="display:flex;justify-content:space-between;margin-bottom:4px;gap:.5rem;">
                    <span class="texto-sm" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;"
                          title="<?= escapar($fila['nombreCompetencia']) ?>">
                        <span class="badge badge-info" style="margin-right:4px;"><?= escapar($fila['codigoCompetencia']) ?></span>
                        <?= escapar($fila['nombreCompetencia']) ?>
                    </span>
                    <span class="texto-sm negrita" style="flex-shrink:0;"><?= $pct ?>%</span>
                </div>
                <div style="display:flex;align-items:center;gap:.75rem;">
                    <div class="barra-progreso" style="flex:1;height:12px;">
                        <div class="barra-progreso__relleno<?= $clsRell ?>" style="width:<?= $pct ?>%;"></div>
                    </div>
                    <span class="texto-xs texto-suave" style="min-width:60px;text-align:right;">
                        <?= (int)$fila['aprobados'] ?> / <?= (int)$fila['totalJuicios'] ?>
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (count($datos) > 10): ?>
            <p class="texto-xs texto-suave texto-centro" style="margin-top:.5rem;">
                Mostrando las primeras 10 de <?= count($datos) ?> competencias. Ver tabla completa abajo.
            </p>
        <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Tabla completa -->
<div class="tabla-contenedor">
    <table class="tabla" id="tablaCompetencias">
        <thead>
            <tr>
                <th>Código</th>
                <th>Competencia</th>
                <th>Programa</th>
                <th style="text-align:center;">Total</th>
                <th style="text-align:center;">Aprobados</th>
                <th style="text-align:center;">No aprobados</th>
                <th style="text-align:center;">Por evaluar</th>
                <th style="min-width:140px;">% Aprobación</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($datos)): ?>
            <tr class="tabla-vacia"><td colspan="8">No hay datos de juicios registrados.</td></tr>
        <?php else: ?>
            <?php foreach ($datos as $fila):
                $pct     = (float)($fila['porcentaje'] ?? 0);
                $clsRell = $pct >= 70 ? '' : ($pct >= 40 ? ' medio' : ' bajo');
            ?>
            <tr>
                <td><span class="badge badge-info"><?= escapar($fila['codigoCompetencia']) ?></span></td>
                <td style="font-weight:600;max-width:260px;">
                    <span title="<?= escapar($fila['nombreCompetencia']) ?>"
                          style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                        <?= escapar($fila['nombreCompetencia']) ?>
                    </span>
                </td>
                <td class="texto-sm texto-suave"><?= escapar($fila['nombrePrograma']) ?></td>
                <td style="text-align:center;" class="texto-sm"><?= (int)$fila['totalJuicios'] ?></td>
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
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
