<?php
/**
 * api_resultados.php — Endpoint JSON para carga dinámica de resultados por competencia
 * Llamado via fetch() desde crear.php y editar.php de juicios
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Juicio.php';

requerirLogin();

header('Content-Type: application/json; charset=utf-8');

$idCompetencia = filter_input(INPUT_GET, 'competencia', FILTER_VALIDATE_INT);

if (!$idCompetencia || $idCompetencia <= 0) {
    echo json_encode([]);
    exit;
}

$modelo     = new Juicio();
$resultados = $modelo->resultadosPorCompetencia($idCompetencia);

echo json_encode($resultados, JSON_UNESCAPED_UNICODE);
