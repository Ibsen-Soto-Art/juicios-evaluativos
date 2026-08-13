<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Regional.php';

requerirLogin();

$id = enteroDesde($_GET, 'id');

if ($id <= 0) redirigir('listar.php');

$modelo   = new Regional();
$regional = $modelo->obtenerPorId($id);

if ($regional === null) {
    mensajeFlash('error', 'Regional no encontrada.');
    redirigir('listar.php');
}

try {
    $modelo->eliminar($id);
    mensajeFlash('exito', "Regional «{$regional['nombreRegional']}» eliminada correctamente.");
} catch (RuntimeException $e) {
    mensajeFlash('error', $e->getMessage());
}

redirigir('listar.php');
