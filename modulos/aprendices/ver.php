<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Aprendiz.php';

requerirLogin();

$modelo    = new Aprendiz();
$documento = cadenaDesde($_GET, 'id', 20);

if ($documento === '') {
    mensajeFlash('error', 'Documento no especificado.');
    redirigir('/modulos/aprendices/listar.php');
}

$aprendiz = $modelo->obtenerPorId($documento);
if (!$aprendiz) {
    mensajeFlash('error', 'Aprendiz no encontrado.');
    redirigir('/modulos/aprendices/listar.php');
}

$fichaActual       = $modelo->obtenerFichaActual($documento);
$historialFichas   = $modelo->obtenerHistorialFichas($documento);
$historialTraslados = $modelo->obtenerHistorialTraslados($documento);
$juicios = $modelo->obtenerJuicios($documento);
$avance  = $modelo->calcularAvance($documento);

// Agrupar juicios por competencia para la vista
$juiciosPorCompetencia = [];
foreach ($juicios as $j) {
    $key = $j['codigoCompetencia'] . '|' . $j['nombreCompetencia'];
    $juiciosPorCompetencia[$key][] = $j;
}

$titulo = 'Detalle de aprendiz';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2><?= escapar($aprendiz['nombres'] . ' ' . $aprendiz['apellidos']) ?></h2>
        <p>
            <span class="badge badge-info"><?= escapar($aprendiz['siglaTipoDocumento'] ?? '') ?></span>
            <?= escapar($documento) ?>
            &nbsp;·&nbsp;
            <?php
            $est = strtolower($aprendiz['estado'] ?? '');
            $cls = str_contains($est, 'formaci') ? 'badge-activo'
                 : (str_contains($est, 'retira') ? 'badge-retirado' : 'badge-info');
            ?>
            <span class="badge <?= $cls ?>"><?= escapar($aprendiz['estado']) ?></span>
        </p>
    </div>
    <div style="display:flex; gap:.75rem; flex-wrap:wrap;">
        <a href="/modulos/aprendices/trasladar.php?id=<?= urlencode($documento) ?>"
           class="btn btn-advertencia">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
            </svg>
            Trasladar
        </a>
        <a href="/modulos/aprendices/editar.php?id=<?= urlencode($documento) ?>"
           class="btn btn-secundario">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Editar
        </a>
        <a href="/modulos/aprendices/listar.php" class="btn btn-fantasma">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
            Volver
        </a>
    </div>
</div>

<!-- Datos personales + avance -->
<div style="display:grid; grid-template-columns: 2fr 1fr; gap:1.5rem; margin-bottom:1.5rem;">

    <!-- Datos personales -->
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><h2>Datos personales</h2></div>
        <div class="tarjeta-cuerpo">
            <div class="detalle-grid">
                <div class="detalle-campo">
                    <span class="detalle-campo__etiqueta">Tipo de documento</span>
                    <span class="detalle-campo__valor"><?= escapar($aprendiz['nombreTipoDocumento'] ?? '—') ?></span>
                </div>
                <div class="detalle-campo">
                    <span class="detalle-campo__etiqueta">Número de documento</span>
                    <span class="detalle-campo__valor"><?= escapar($documento) ?></span>
                </div>
                <div class="detalle-campo">
                    <span class="detalle-campo__etiqueta">Nombres</span>
                    <span class="detalle-campo__valor"><?= escapar($aprendiz['nombres']) ?></span>
                </div>
                <div class="detalle-campo">
                    <span class="detalle-campo__etiqueta">Apellidos</span>
                    <span class="detalle-campo__valor"><?= escapar($aprendiz['apellidos']) ?></span>
                </div>
                <div class="detalle-campo">
                    <span class="detalle-campo__etiqueta">Correo electrónico</span>
                    <span class="detalle-campo__valor">
                        <a href="mailto:<?= escapar($aprendiz['email']) ?>"><?= escapar($aprendiz['email']) ?></a>
                    </span>
                </div>
                <div class="detalle-campo">
                    <span class="detalle-campo__etiqueta">Teléfono</span>
                    <span class="detalle-campo__valor"><?= escapar($aprendiz['telefono'] ?? '—') ?></span>
                </div>
                <div class="detalle-campo">
                    <span class="detalle-campo__etiqueta">Estado</span>
                    <span class="detalle-campo__valor">
                        <span class="badge <?= $cls ?>"><?= escapar($aprendiz['estado']) ?></span>
                    </span>
                </div>
                <div class="detalle-campo">
                    <span class="detalle-campo__etiqueta">Regional</span>
                    <span class="detalle-campo__valor"><?= escapar($aprendiz['regional'] ?? '—') ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Avance académico -->
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><h2>Avance académico</h2></div>
        <div class="tarjeta-cuerpo">

            <!-- Porcentaje grande -->
            <div style="text-align:center; margin-bottom:1.5rem;">
                <?php
                $pct      = $avance['porcentaje'];
                $clsRell  = $pct >= 70 ? '' : ($pct >= 40 ? ' medio' : ' bajo');
                $colorPct = $pct >= 70 ? 'var(--color-exito)' : ($pct >= 40 ? 'var(--color-advertencia)' : 'var(--color-error)');
                ?>
                <div style="font-size:3rem; font-weight:800; color:<?= $colorPct ?>; line-height:1;">
                    <?= $pct ?>%
                </div>
                <div class="texto-sm texto-suave" style="margin-top:.25rem;">de avance global</div>
                <div class="barra-progreso" style="margin-top:1rem;">
                    <div class="barra-progreso__relleno<?= $clsRell ?>" style="width:<?= $pct ?>%;"></div>
                </div>
            </div>

            <!-- Barras por estado -->
            <?php
            $barrasAvance = [
                ['etiqueta' => 'Aprobados',   'valor' => $avance['aprobados'],   'color' => 'var(--color-exito)',       'fondo' => 'var(--color-exito-fondo)'],
                ['etiqueta' => 'No aprobados','valor' => $avance['noAprobados'], 'color' => 'var(--color-error)',       'fondo' => 'var(--color-error-fondo)'],
                ['etiqueta' => 'Por evaluar', 'valor' => $avance['porEvaluar'],  'color' => 'var(--color-advertencia)', 'fondo' => 'var(--color-advertencia-fondo)'],
            ];
            $maxBarra = max(array_column($barrasAvance, 'valor')) ?: 1;
            ?>
            <div style="display:flex; flex-direction:column; gap:.75rem;">
                <?php foreach ($barrasAvance as $b): ?>
                <div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                        <span class="texto-sm"><?= $b['etiqueta'] ?></span>
                        <span class="texto-sm negrita"><?= $b['valor'] ?></span>
                    </div>
                    <div style="background:<?= $b['fondo'] ?>; border-radius:999px; height:8px; overflow:hidden;">
                        <div style="width:<?= $avance['total'] > 0 ? round($b['valor']/$avance['total']*100) : 0 ?>%;
                                    height:100%; background:<?= $b['color'] ?>; border-radius:999px;
                                    transition:width .4s ease;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <div class="separador"></div>
                <div style="display:flex; justify-content:space-between;">
                    <span class="texto-sm texto-suave">Total de juicios</span>
                    <span class="texto-sm negrita"><?= $avance['total'] ?></span>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Información académica -->
<div class="tarjeta" style="margin-bottom:1.5rem;">
    <div class="tarjeta-cabecera"><h2>Información académica</h2></div>
    <div class="tarjeta-cuerpo">

        <?php if ($fichaActual !== null): ?>
        <!-- Ficha activa -->
        <div style="background:var(--color-primario-claro); border:1px solid rgba(57,169,0,.25);
                    border-radius:var(--radio-md); padding:1.25rem 1.5rem; margin-bottom:1.5rem;">
            <div style="display:flex; align-items:center; gap:.75rem; margin-bottom:.75rem; flex-wrap:wrap;">
                <div style="font-size:1.75rem; font-weight:800; color:var(--color-primario); line-height:1;">
                    Ficha <?= escapar($fichaActual['numeroFicha']) ?>
                </div>
                <span class="badge badge-activo">Activa</span>
                <span class="badge badge-info"><?= escapar($fichaActual['etapa'] ?? '—') ?></span>
            </div>
            <div class="detalle-grid" style="grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap:.75rem 1.5rem;">
                <div class="detalle-campo">
                    <span class="detalle-campo__etiqueta">Programa</span>
                    <span class="detalle-campo__valor" style="font-weight:600;">
                        <?= escapar($fichaActual['nombrePrograma']) ?>
                    </span>
                </div>
                <div class="detalle-campo">
                    <span class="detalle-campo__etiqueta">Nivel</span>
                    <span class="detalle-campo__valor"><?= escapar($fichaActual['nivel']) ?></span>
                </div>
                <div class="detalle-campo">
                    <span class="detalle-campo__etiqueta">Jornada</span>
                    <span class="detalle-campo__valor"><?= escapar($fichaActual['jornada'] ?? '—') ?></span>
                </div>
                <div class="detalle-campo">
                    <span class="detalle-campo__etiqueta">Modalidad</span>
                    <span class="detalle-campo__valor"><?= escapar($fichaActual['modalidad'] ?? '—') ?></span>
                </div>
                <div class="detalle-campo">
                    <span class="detalle-campo__etiqueta">Fecha ingreso del aprendiz</span>
                    <span class="detalle-campo__valor"><?= formatearFecha($fichaActual['fechaIngreso']) ?></span>
                </div>
                <div class="detalle-campo">
                    <span class="detalle-campo__etiqueta">Vigencia de la ficha</span>
                    <span class="detalle-campo__valor">
                        <?= formatearFecha($fichaActual['fechaInicio']) ?> — <?= formatearFecha($fichaActual['fechaFin']) ?>
                    </span>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="alerta alerta-advertencia" style="margin-bottom:1.5rem;">
            Este aprendiz no tiene una matrícula activa. Edítalo para asignarle una ficha.
        </div>
        <?php endif; ?>

        <!-- Historial de matrículas -->
        <?php if (!empty($historialFichas)): ?>
        <h3 style="font-size:var(--tam-base); font-weight:600; margin-bottom:.75rem; color:var(--color-texto);">
            Historial de matrículas
        </h3>
        <div class="tabla-contenedor" style="border:none; box-shadow:none; border-radius:0; padding:0;">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>N° Ficha</th>
                        <th>Programa</th>
                        <th>Etapa / Jornada</th>
                        <th>Fecha ingreso</th>
                        <th>Fecha salida</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($historialFichas as $hf): ?>
                    <?php $esActiva = ($hf['fechaSalida'] === null || $hf['fechaSalida'] === ''); ?>
                    <tr class="<?= $esActiva ? 'fila-activa' : '' ?>">
                        <td class="negrita"><?= escapar($hf['numeroFicha']) ?></td>
                        <td><?= escapar($hf['nombrePrograma']) ?></td>
                        <td class="texto-sm">
                            <?= escapar($hf['etapa'] ?? '—') ?> / <?= escapar($hf['jornada'] ?? '—') ?>
                        </td>
                        <td class="texto-sm"><?= formatearFecha($hf['fechaIngreso']) ?></td>
                        <td class="texto-sm">
                            <?= $esActiva ? '<span class="badge badge-activo">Activo</span>' : escapar(formatearFecha($hf['fechaSalida'])) ?>
                        </td>
                        <td>
                            <?php
                            $clsFicha = match(strtolower($hf['estadoFicha'] ?? '')) {
                                'activa'    => 'badge-activo',
                                'cancelada' => 'badge-retirado',
                                default     => 'badge-inactivo',
                            };
                            ?>
                            <span class="badge <?= $clsFicha ?>"><?= escapar($hf['estadoFicha'] ?? '—') ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

    </div>
</div>

<!-- Historial de traslados -->
<?php if (!empty($historialTraslados)): ?>
<div class="tarjeta" style="margin-bottom:1.5rem;">
    <div class="tarjeta-cabecera">
        <h2>Historial de traslados</h2>
        <span class="badge badge-info"><?= count($historialTraslados) ?> registro(s)</span>
    </div>
    <div class="tarjeta-cuerpo" style="padding-top:.5rem;">
        <div class="tabla-contenedor" style="border:none; box-shadow:none; border-radius:0; padding:0;">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Tipo de traslado</th>
                        <th>Regional origen</th>
                        <th>Regional destino</th>
                        <th>Fecha</th>
                        <th>Observación</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($historialTraslados as $tr): ?>
                    <tr>
                        <td>
                            <span class="badge badge-warning"><?= escapar($tr['nombreSubEstado']) ?></span>
                        </td>
                        <td><?= escapar($tr['regionalOrigen'] ?? '—') ?></td>
                        <td><?= escapar($tr['regionalDestino'] ?? '—') ?></td>
                        <td class="texto-sm"><?= formatearFecha($tr['fechaInicio']) ?></td>
                        <td class="texto-sm texto-suave"><?= escapar($tr['observacion'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Juicios por competencia -->
<div class="tarjeta">
    <div class="tarjeta-cabecera">
        <h2>Juicios evaluativos por competencia</h2>
        <a href="/modulos/juicios/crear.php?aprendiz=<?= urlencode($documento) ?>"
           class="btn btn-primario btn-sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Registrar juicio
        </a>
    </div>

    <?php if (empty($juiciosPorCompetencia)): ?>
        <div class="tarjeta-cuerpo">
            <p class="texto-suave texto-sm texto-centro">Este aprendiz no tiene juicios registrados aún.</p>
        </div>
    <?php else: ?>
        <div class="tarjeta-cuerpo" style="padding-top:0;">
        <?php foreach ($juiciosPorCompetencia as $clave => $items): ?>
            <?php
            $partes = explode('|', $clave, 2);
            $codComp    = $partes[0];
            $nomComp    = $partes[1] ?? '';
            $aprobComp  = count(array_filter($items, fn($i) => $i['estadoJuicio'] === 'Aprobado'));
            $totalComp  = count($items);
            $pctComp    = $totalComp > 0 ? round(($aprobComp / $totalComp) * 100) : 0;
            $clsCompRel = $pctComp >= 70 ? '' : ($pctComp >= 40 ? ' medio' : ' bajo');
            ?>
            <div style="margin-bottom:1.5rem; padding-top:1.25rem; border-top:1px solid var(--color-borde);">
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:.75rem; flex-wrap:wrap; gap:.5rem;">
                    <div>
                        <span class="badge badge-info" style="margin-right:.5rem;"><?= escapar($codComp) ?></span>
                        <strong><?= escapar($nomComp) ?></strong>
                    </div>
                    <div style="display:flex; align-items:center; gap:.75rem;">
                        <div class="barra-progreso" style="width:120px;">
                            <div class="barra-progreso__relleno<?= $clsCompRel ?>" style="width:<?= $pctComp ?>%;"></div>
                        </div>
                        <span class="texto-sm negrita"><?= $pctComp ?>%</span>
                    </div>
                </div>

                <table class="tabla" style="font-size:.8rem;">
                    <thead>
                        <tr>
                            <th>Resultado de aprendizaje</th>
                            <th>Funcionario evaluador</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                            <th style="text-align:center;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $juicio): ?>
                        <?php
                        $clsJ = match($juicio['estadoJuicio']) {
                            'Aprobado'    => 'badge-aprobado',
                            'No Aprobado' => 'badge-no-aprobado',
                            default       => 'badge-por-evaluar',
                        };
                        ?>
                        <tr>
                            <td>
                                <span class="texto-xs texto-suave"><?= escapar($juicio['codigoResultado']) ?></span><br>
                                <?= escapar($juicio['nombreResultadoAprendizaje']) ?>
                            </td>
                            <td><?= escapar($juicio['nombreFuncionario']) ?></td>
                            <td><span class="badge <?= $clsJ ?>"><?= escapar($juicio['estadoJuicio']) ?></span></td>
                            <td><?= formatearFecha($juicio['fechaHoraJuicio']) ?></td>
                            <td style="text-align:center;">
                                <div class="tabla-acciones" style="justify-content:center;">
                                    <a href="/modulos/juicios/editar.php?id=<?= $juicio['idJuicioEvaluacion'] ?>"
                                       class="btn btn-secundario btn-sm">Editar</a>
                                    <a href="/modulos/juicios/eliminar.php?id=<?= $juicio['idJuicioEvaluacion'] ?>&retorno=aprendiz&aprendiz=<?= urlencode($documento) ?>"
                                       class="btn btn-peligro btn-sm btn-eliminar"
                                       data-nombre="este juicio">Eliminar</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
