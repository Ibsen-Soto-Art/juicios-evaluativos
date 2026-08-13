<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Ficha.php';

requerirLogin();

$modelo      = new Ficha();
$estadosOk   = $modelo->estadosFicha();
$etapasOk    = $modelo->etapas();
$jornadasOk  = $modelo->jornadas();
$modalOk     = $modelo->modalidades();

/* ── Descarga de plantilla ───────────────────────────────────────────── */
if (isset($_GET['accion']) && $_GET['accion'] === 'plantilla') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="plantilla_fichas.csv"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, ['numeroFicha', 'codigoPrograma', 'estadoFicha', 'etapa', 'jornada', 'modalidad', 'fechaInicio', 'fechaFin', 'nombreRegional'], ';');
    fputcsv($out, ['2750123', '228106', 'Activa', 'Lectiva', 'Mañana', 'Presencial', '2024-01-15', '2025-06-30', 'Regional Bogotá'], ';');
    fclose($out);
    exit;
}

$resultado = null;

/* ── Procesamiento del archivo ───────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $archivo = $_FILES['archivo'] ?? null;
    $error   = null;

    if (!$archivo || $archivo['error'] !== UPLOAD_ERR_OK) {
        $error = 'No se recibió ningún archivo o ocurrió un error al subirlo.';
    } elseif ($archivo['size'] > 2 * 1024 * 1024) {
        $error = 'El archivo supera el límite de 2 MB.';
    } elseif (strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION)) !== 'csv') {
        $error = 'Solo se aceptan archivos .csv';
    }

    if ($error) {
        $resultado = ['error_general' => $error];
    } else {
        $handle = fopen($archivo['tmp_name'], 'r');
        $bom    = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") { rewind($handle); }

        $encabezado = fgetcsv($handle, 0, ';');
        if (!$encabezado) {
            $resultado = ['error_general' => 'El archivo está vacío o no tiene encabezado.'];
        } else {
            $encabezado = array_map('trim', $encabezado);
            $requeridos = ['numeroFicha', 'codigoPrograma', 'estadoFicha'];
            $faltantes  = array_diff($requeridos, $encabezado);
            if (!empty($faltantes)) {
                $resultado = ['error_general' => 'Columnas faltantes: ' . implode(', ', $faltantes)];
            } else {
                $filas = [];
                while (($fila = fgetcsv($handle, 0, ';')) !== false) {
                    if (count(array_filter($fila, fn($v) => trim($v) !== '')) === 0) continue;
                    $filas[] = array_combine($encabezado, array_pad($fila, count($encabezado), ''));
                }
                fclose($handle);
                if (empty($filas)) {
                    $resultado = ['error_general' => 'El archivo no contiene filas de datos.'];
                } else {
                    $resultado = $modelo->importarLote($filas);
                    $resultado['total'] = count($filas);
                }
            }
        }
        if (isset($handle) && is_resource($handle)) fclose($handle);
    }
}

$titulo = 'Importar Fichas';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Importación masiva — Fichas de formación</h2>
        <p>Carga múltiples fichas desde un archivo CSV</p>
    </div>
    <a href="/modulos/fichas/listar.php" class="btn btn-secundario">
        ← Volver al listado
    </a>
</div>

<?php if ($resultado !== null): ?>
    <?php if (isset($resultado['error_general'])): ?>
        <div class="alerta alerta-error"><?= escapar($resultado['error_general']) ?></div>
    <?php else: ?>
        <div class="resumen-importacion">
            <div class="resumen-item resumen-ok">
                <span class="resumen-num"><?= $resultado['insertados'] ?></span>
                <span class="resumen-label">Insertadas</span>
            </div>
            <div class="resumen-item resumen-dup">
                <span class="resumen-num"><?= $resultado['duplicados'] ?></span>
                <span class="resumen-label">Duplicadas (omitidas)</span>
            </div>
            <div class="resumen-item resumen-err">
                <span class="resumen-num"><?= count($resultado['errores']) ?></span>
                <span class="resumen-label">Con errores</span>
            </div>
            <div class="resumen-item resumen-total">
                <span class="resumen-num"><?= $resultado['total'] ?></span>
                <span class="resumen-label">Total filas</span>
            </div>
        </div>

        <?php if (!empty($resultado['errores'])): ?>
        <div class="tabla-contenedor" style="margin-top:1rem;">
            <table class="tabla">
                <thead><tr><th>Fila CSV</th><th>Error</th></tr></thead>
                <tbody>
                <?php foreach ($resultado['errores'] as $fila => $msg): ?>
                    <tr>
                        <td class="texto-sm"><span class="badge badge-no-aprobado"><?= (int)$fila ?></span></td>
                        <td class="texto-sm"><?= escapar($msg) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if ($resultado['insertados'] > 0): ?>
            <div class="alerta alerta-exito" style="margin-top:1rem;">
                Se importaron correctamente <strong><?= $resultado['insertados'] ?></strong> ficha(s).
            </div>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>

<!-- Instrucciones + formulario -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-top:1.5rem;" class="importar-grid">

    <div class="tarjeta">
        <h3 style="margin-bottom:.75rem;">Instrucciones</h3>
        <ol style="padding-left:1.25rem;line-height:2;">
            <li>Descarga la plantilla CSV.</li>
            <li>Completa los datos con separador <code>;</code>.</li>
            <li>El campo <strong>codigoPrograma</strong> debe coincidir con el código exacto del programa registrado.</li>
            <li>El campo <strong>estadoFicha</strong> debe ser:<br>
                <?= implode(' · ', array_map('escapar', $estadosOk)) ?></li>
            <li>Campos opcionales — <strong>etapa</strong>: <?= implode(', ', array_map('escapar', $etapasOk)) ?><br>
                <strong>jornada</strong>: <?= implode(', ', array_map('escapar', $jornadasOk)) ?><br>
                <strong>modalidad</strong>: <?= implode(', ', array_map('escapar', $modalOk)) ?></li>
            <li>Las fechas deben ir en formato <code>YYYY-MM-DD</code>.</li>
            <li>Las fichas con número duplicado son omitidas.</li>
        </ol>
        <a href="?accion=plantilla" class="btn btn-secundario" style="margin-top:1rem;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Descargar plantilla
        </a>
    </div>

    <div class="tarjeta">
        <h3 style="margin-bottom:.75rem;">Subir archivo</h3>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-grupo">
                <label class="form-etiqueta" for="archivo">Archivo CSV</label>
                <input type="file" id="archivo" name="archivo" accept=".csv"
                       class="form-control" required>
                <span class="form-ayuda">Máximo 2 MB · solo .csv</span>
            </div>
            <button type="submit" class="btn btn-primario" style="width:100%;margin-top:.5rem;">
                Importar
            </button>
        </form>
    </div>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
