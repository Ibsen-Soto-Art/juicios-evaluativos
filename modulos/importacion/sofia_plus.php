<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';

requerirLogin();

$titulo = 'Importar reporte de Sofía Plus';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Importar reporte de Sofía Plus</h2>
        <p>Procesa automáticamente el archivo Excel de juicios evaluativos exportado desde el aplicativo SENA</p>
    </div>
</div>

<?php echo mostrarFlash(); ?>

<!-- Cómo funciona -->
<div class="tarjeta" style="margin-bottom:1.25rem;">
    <h3 style="margin-bottom:.75rem;">¿Cómo funciona?</h3>
    <ol style="padding-left:1.25rem;line-height:2.1;">
        <li>Descarga el <strong>Reporte de Juicios Evaluativos</strong> desde Sofía Plus (formato <code>.xls</code>).</li>
        <li>Súbelo aquí. El sistema identificará automáticamente la ficha, programa, regional, aprendices, competencias, resultados y funcionarios.</li>
        <li>Si alguna entidad no existe en la base de datos, <strong>se creará automáticamente</strong>.</li>
        <li>Los juicios se crean o actualizan sin duplicar registros.</li>
        <li>Si algo falla, <strong>ningún dato parcial queda guardado</strong> (transacción completa).</li>
    </ol>
</div>

<!-- Formulario de subida -->
<div class="tarjeta" style="max-width:560px;">
    <h3 style="margin-bottom:1rem;">Subir archivo</h3>
    <form method="POST" action="procesar_sofia_plus.php" enctype="multipart/form-data">
        <div class="form-grupo">
            <label for="archivo" class="form-etiqueta">
                Archivo Excel (.xls o .xlsx) <span style="color:var(--color-error)">*</span>
            </label>
            <input type="file" id="archivo" name="archivo"
                   accept=".xls,.xlsx,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                   required class="form-control">
            <span class="form-ayuda">Tamaño máximo: 10 MB</span>
        </div>
        <button type="submit" class="btn btn-primario" style="width:100%;margin-top:.5rem;padding:.75rem;">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="vertical-align:middle;margin-right:.35rem;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            Procesar archivo
        </button>
    </form>
</div>

<?php
// Mostrar resumen de la última importación (se guarda en sesión por procesar_sofia_plus.php)
if (!empty($_SESSION['resumen_importacion'])):
    $r = $_SESSION['resumen_importacion'];
    unset($_SESSION['resumen_importacion']);
    $meta = $r['metadatos'] ?? [];
?>
<div class="tarjeta" style="margin-top:1.5rem;">
    <h3 style="margin-bottom:1rem;">Resumen de la importación</h3>

    <?php if (!empty($meta)): ?>
    <div style="background:var(--color-fondo);border:1px solid var(--color-borde);border-radius:var(--radio);padding:.85rem 1rem;margin-bottom:1.25rem;font-size:.875rem;">
        <strong>Ficha <?= escapar($meta['ficha']['numeroFicha'] ?? '—') ?></strong>
        &nbsp;·&nbsp; Programa: <?= escapar($meta['programa']['denominacion'] ?? '—') ?>
        &nbsp;·&nbsp; Regional: <?= escapar($meta['regional'] ?? '—') ?>
        <?php if ($r['fichaCreada']):?><span class="badge badge-info" style="margin-left:.5rem;">Ficha nueva</span><?php endif; ?>
        <?php if ($r['programaCreado']):?><span class="badge badge-info" style="margin-left:.25rem;">Programa nuevo</span><?php endif; ?>
        <?php if ($r['regionalCreada']):?><span class="badge badge-info" style="margin-left:.25rem;">Regional nueva</span><?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="resumen-grid">
        <div class="resumen-tarjeta resumen-tarjeta--exito">
            <div class="resumen-numero"><?= (int)$r['juiciosCreados'] ?></div>
            <div class="resumen-etiqueta">Juicios creados</div>
        </div>
        <div class="resumen-tarjeta resumen-tarjeta--info">
            <div class="resumen-numero"><?= (int)$r['juiciosActualizados'] ?></div>
            <div class="resumen-etiqueta">Juicios actualizados</div>
        </div>
        <div class="resumen-tarjeta resumen-tarjeta--exito">
            <div class="resumen-numero"><?= (int)$r['aprendicesNuevos'] ?></div>
            <div class="resumen-etiqueta">Aprendices nuevos</div>
        </div>
        <div class="resumen-tarjeta">
            <div class="resumen-numero"><?= (int)$r['competenciasNuevas'] ?></div>
            <div class="resumen-etiqueta">Competencias nuevas</div>
        </div>
        <div class="resumen-tarjeta">
            <div class="resumen-numero"><?= (int)$r['resultadosNuevos'] ?></div>
            <div class="resumen-etiqueta">Resultados nuevos</div>
        </div>
        <div class="resumen-tarjeta">
            <div class="resumen-numero"><?= (int)$r['funcionariosNuevos'] ?></div>
            <div class="resumen-etiqueta">Funcionarios nuevos</div>
        </div>
    </div>

    <?php if (!empty($r['errores'])): ?>
    <div class="alerta alerta-error" style="margin-top:1.25rem;">
        <strong><?= count($r['errores']) ?> fila(s) con error durante la importación:</strong>
        <div class="tabla-contenedor" style="margin-top:.75rem;">
            <table class="tabla">
                <thead><tr><th>Fila Excel</th><th>Error</th></tr></thead>
                <tbody>
                <?php foreach ($r['errores'] as $err): ?>
                    <tr>
                        <td><span class="badge badge-no-aprobado"><?= (int)$err['fila'] ?></span></td>
                        <td class="texto-sm"><?= escapar($err['mensaje']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
