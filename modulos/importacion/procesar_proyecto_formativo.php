<?php
/**
 * procesar_proyecto_formativo.php — Maneja las acciones POST del importador
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/ImportadorProyectoFormativo.php';

requerirLogin();
session_start();

$accion = $_GET['accion'] ?? '';

// ── Cancelar ─────────────────────────────────────────────────────────────
if ($accion === 'cancelar') {
    if (!empty($_SESSION['pf_ruta_temp']) && file_exists($_SESSION['pf_ruta_temp'])) {
        @unlink($_SESSION['pf_ruta_temp']);
    }
    unset($_SESSION['pf_preview'], $_SESSION['pf_ruta_temp'], $_SESSION['pf_resultado']);
    header('Location: proyecto_formativo.php');
    exit;
}

// ── Parsear PDF ───────────────────────────────────────────────────────────
if ($accion === 'parsear') {
    if (empty($_FILES['archivoPdf']['tmp_name']) || $_FILES['archivoPdf']['error'] !== UPLOAD_ERR_OK) {
        mensajeFlash('error', 'No se recibió ningún archivo o hubo un error al subirlo.');
        header('Location: proyecto_formativo.php');
        exit;
    }

    $archivo = $_FILES['archivoPdf'];

    // Validar extensión y MIME
    $ext  = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $mime = mime_content_type($archivo['tmp_name']);
    if ($ext !== 'pdf' || !str_contains($mime, 'pdf')) {
        mensajeFlash('error', 'El archivo debe ser un PDF válido.');
        header('Location: proyecto_formativo.php');
        exit;
    }

    // Guardar en uploads/temp
    $dirTemp = __DIR__ . '/../../uploads/temp/';
    if (!is_dir($dirTemp)) {
        mkdir($dirTemp, 0755, true);
    }
    $rutaTemp = $dirTemp . 'pf_' . uniqid() . '.pdf';
    if (!move_uploaded_file($archivo['tmp_name'], $rutaTemp)) {
        mensajeFlash('error', 'No se pudo guardar el archivo temporalmente.');
        header('Location: proyecto_formativo.php');
        exit;
    }

    // Limpiar temp anterior
    if (!empty($_SESSION['pf_ruta_temp']) && file_exists($_SESSION['pf_ruta_temp'])) {
        @unlink($_SESSION['pf_ruta_temp']);
    }

    $importador = new ImportadorProyectoFormativo();
    $ok = $importador->parsearPDF($rutaTemp);

    if (!$ok) {
        @unlink($rutaTemp);
        mensajeFlash('error', implode(' ', $importador->erroresParseo));
        header('Location: proyecto_formativo.php');
        exit;
    }

    // Guardar preview en sesión
    $_SESSION['pf_ruta_temp'] = $rutaTemp;
    $_SESSION['pf_preview']   = [
        'programa'     => $importador->programa,
        'competencias' => $importador->competencias,
        'resultados'   => $importador->resultados,
    ];
    unset($_SESSION['pf_resultado']);

    header('Location: proyecto_formativo.php');
    exit;
}

// ── Confirmar importación ─────────────────────────────────────────────────
if ($accion === 'importar') {
    if (empty($_SESSION['pf_preview']) || empty($_SESSION['pf_ruta_temp'])) {
        mensajeFlash('error', 'No hay datos en espera de importación. Carga el PDF nuevamente.');
        header('Location: proyecto_formativo.php');
        exit;
    }

    $importador = new ImportadorProyectoFormativo();

    // Restaurar datos parseados desde sesión
    $importador->programa    = $_SESSION['pf_preview']['programa'];
    $importador->competencias = $_SESSION['pf_preview']['competencias'];
    $importador->resultados   = $_SESSION['pf_preview']['resultados'];

    try {
        $stats = $importador->importar();
        $_SESSION['pf_resultado'] = $stats;
    } catch (\Throwable $e) {
        mensajeFlash('error', 'Error durante la importación: ' . $e->getMessage());
    }

    // Limpiar archivo temp y preview
    if (file_exists($_SESSION['pf_ruta_temp'])) {
        @unlink($_SESSION['pf_ruta_temp']);
    }
    unset($_SESSION['pf_preview'], $_SESSION['pf_ruta_temp']);

    header('Location: proyecto_formativo.php');
    exit;
}

// Fallback
header('Location: proyecto_formativo.php');
exit;
