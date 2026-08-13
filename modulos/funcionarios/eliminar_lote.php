<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Funcionario.php';

requerirLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['ids']) || !is_array($_POST['ids'])) {
    mensajeFlash('error', 'No se recibieron registros para eliminar.');
    redirigir('/modulos/funcionarios/listar.php');
}

$ids       = array_filter($_POST['ids'], fn($id) => $id !== '');
$modelo    = new Funcionario();
$resultado = $modelo->eliminarLote($ids);

$msg = "Se eliminaron {$resultado['eliminados']} funcionario(s).";
if ($resultado['errores'] > 0) {
    $msg .= " {$resultado['errores']} no se pudieron eliminar (tienen juicios asociados).";
}
mensajeFlash($resultado['errores'] === 0 ? 'exito' : 'advertencia', $msg);
redirigir('/modulos/funcionarios/listar.php');
