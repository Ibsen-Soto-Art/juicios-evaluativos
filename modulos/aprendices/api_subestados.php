<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Aprendiz.php';

requerirLogin();

header('Content-Type: application/json; charset=UTF-8');

$idEstado = enteroDesde($_GET, 'idEstado');

if ($idEstado <= 0) {
    echo json_encode([]);
    exit;
}

$modelo = new Aprendiz();
echo json_encode($modelo->subestadosPorEstado($idEstado));
