<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Juicio.php';

requerirLogin();

if (isset($_GET['accion']) && $_GET['accion'] === 'plantilla') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="plantilla_juicios.csv"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, ['documentoAprendiz', 'codigoResultado', 'documentoFuncionario', 'estadoJuicio', 'fechaHoraJuicio', 'observacion'], ';');
    fputcsv($out, ['1000123456', '220201501-1', '52345678', 'Aprobado', '2025-03-15', ''], ';');
    fclose($out);
    exit;
}

$modelo    = new Juicio();
$resultado = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $archivo = $_FILES['archivo'] ?? null;
    $error   = null;

    if (!$archivo || $archivo['error'] !== UPLOAD_ERR_OK) {
        $error = 'No se recibió ningún archivo o ocurrió un error al subirlo.';
    } elseif ($archivo['size'] > 5 * 1024 * 1024) {
        $error = 'El archivo supera el límite de 5 MB.';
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
            $requeridos = ['documentoAprendiz', 'codigoResultado', 'documentoFuncionario', 'estadoJuicio'];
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

$titulo = 'Importar Juicios';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Importación masiva — Juicios evaluativos</h2>
        <p>Carga múltiples juicios desde un archivo CSV</p>
    </div>
    <a href="/modulos/juicios/listar.php" class="btn btn-secundario">← Volver al listado</a>
</div>

<?php if ($resultado !== null): ?>
    <?php if (isset($resultado['error_general'])): ?>
        <div class="alerta alerta-error"><?= escapar($resultado['error_general']) ?></div>
    <?php else: ?>
        <div class="resumen-importacion">
            <div class="resumen-item resumen-ok"><span class="resumen-num"><?= $resultado['insertados'] ?></span><span class="resumen-label">Insertados</span></div>
            <div class="resumen-item resumen-dup"><span class="resumen-num"><?= $resultado['duplicados'] ?></span><span class="resumen-label">Duplicados (omitidos)</span></div>
            <div class="resumen-item resumen-err"><span class="resumen-num"><?= count($resultado['errores']) ?></span><span class="resumen-label">Con errores</span></div>
            <div class="resumen-item resumen-total"><span class="resumen-num"><?= $resultado['total'] ?></span><span class="resumen-label">Total filas</span></div>
        </div>
        <?php if (!empty($resultado['errores'])): ?>
        <div class="tabla-contenedor" style="margin-top:1rem;">
            <table class="tabla"><thead><tr><th>Fila CSV</th><th>Error</th></tr></thead><tbody>
            <?php foreach ($resultado['errores'] as $fila => $msg): ?>
                <tr><td><span class="badge badge-no-aprobado"><?= (int)$fila ?></span></td><td class="texto-sm"><?= escapar($msg) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <?php endif; ?>
        <?php if ($resultado['insertados'] > 0): ?>
            <div class="alerta alerta-exito" style="margin-top:1rem;">Se importaron correctamente <strong><?= $resultado['insertados'] ?></strong> juicio(s).</div>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-top:1.5rem;" class="importar-grid">
    <div class="tarjeta">
        <h3 style="margin-bottom:.75rem;">Instrucciones</h3>
        <ol style="padding-left:1.25rem;line-height:2;">
            <li>Descarga la plantilla CSV.</li>
            <li>Usa separador <code>;</code> (punto y coma).</li>
            <li><strong>documentoAprendiz</strong>: debe existir en el sistema.</li>
            <li><strong>codigoResultado</strong>: código exacto del resultado de aprendizaje.</li>
            <li><strong>documentoFuncionario</strong>: documento del funcionario registrado.</li>
            <li><strong>estadoJuicio</strong>: <code>Aprobado</code>, <code>Por evaluar</code> o <code>No Aprobado</code>.</li>
            <li><strong>fechaHoraJuicio</strong>: opcional, formato <code>YYYY-MM-DD</code>. Si está vacío se usa la fecha actual.</li>
            <li><strong>observacion</strong>: opcional.</li>
            <li>Los juicios con el mismo aprendiz y resultado de aprendizaje son omitidos como duplicados.</li>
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
                <input type="file" id="archivo" name="archivo" accept=".csv" class="form-control" required>
                <span class="form-ayuda">Máximo 5 MB · solo .csv</span>
            </div>
            <button type="submit" class="btn btn-primario" style="width:100%;margin-top:.5rem;">Importar</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
