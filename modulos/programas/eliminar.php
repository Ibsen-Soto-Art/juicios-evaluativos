<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/ProgramaFormacion.php';

requerirLogin();

$id = enteroDesde($_GET, 'id');

if ($id <= 0) {
    redirigir('listar.php');
}

$modelo   = new ProgramaFormacion();
$programa = $modelo->obtenerPorId($id);

if ($programa === null) {
    mensajeFlash('error', 'Programa no encontrado.');
    redirigir('listar.php');
}

try {
    $modelo->eliminar($id);
    mensajeFlash('exito', "Programa «{$programa['nombrePrograma']}» eliminado correctamente.");
} catch (RuntimeException $e) {
    mensajeFlash('error', $e->getMessage());
}

redirigir('listar.php');
