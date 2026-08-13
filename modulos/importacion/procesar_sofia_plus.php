<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../modelos/ImportadorSofiaPlus.php';

requerirLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['archivo'])) {
    redirigir('sofia_plus.php');
}

$archivo = $_FILES['archivo'];

// ── Validaciones ─────────────────────────────────────────────────────────────
if ($archivo['error'] !== UPLOAD_ERR_OK) {
    mensajeFlash('error', 'Error al subir el archivo. Código: ' . $archivo['error']);
    redirigir('sofia_plus.php');
}
if ($archivo['size'] > 10 * 1024 * 1024) {
    mensajeFlash('error', 'El archivo excede el tamaño máximo permitido (10 MB).');
    redirigir('sofia_plus.php');
}
$ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['xls', 'xlsx'], true)) {
    mensajeFlash('error', 'Solo se permiten archivos .xls o .xlsx.');
    redirigir('sofia_plus.php');
}

// ── Guardar en temp ───────────────────────────────────────────────────────────
$dirTemp  = __DIR__ . '/../../uploads/temp/';
if (!is_dir($dirTemp)) {
    mkdir($dirTemp, 0755, true);
}
$rutaTemp = $dirTemp . uniqid('sofia_', true) . '.' . $ext;

if (!move_uploaded_file($archivo['tmp_name'], $rutaTemp)) {
    mensajeFlash('error', 'No se pudo guardar el archivo temporalmente.');
    redirigir('sofia_plus.php');
}

// ── Procesar ──────────────────────────────────────────────────────────────────
try {
    $db         = Conexion::obtener();
    $importador = new ImportadorSofiaPlus($db);
    $resumen    = $importador->importar($rutaTemp);

    $_SESSION['resumen_importacion'] = $resumen;

    $creados      = $resumen['juiciosCreados'];
    $actualizados = $resumen['juiciosActualizados'];
    $nErrores     = count($resumen['errores']);

    $msg = "Importación completada: {$creados} juicio(s) creado(s), {$actualizados} actualizado(s).";
    if ($nErrores > 0) {
        $msg .= " {$nErrores} fila(s) con error (ver detalle abajo).";
    }
    mensajeFlash($nErrores > 0 ? 'advertencia' : 'exito', $msg);

} catch (\Exception $e) {
    mensajeFlash('error', 'Error al procesar el archivo: ' . $e->getMessage());
    error_log('[SofiaPlus] ' . $e->getMessage() . ' — ' . $e->getFile() . ':' . $e->getLine());
} finally {
    if (file_exists($rutaTemp)) {
        unlink($rutaTemp);
    }
}

redirigir('sofia_plus.php');
