<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Aprendiz.php';

requerirLogin();

header('Content-Type: application/json; charset=UTF-8');

$documento = cadenaDesde($_GET, 'id', 20);

if ($documento === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Documento requerido']);
    exit;
}

$modelo   = new Aprendiz();
$aprendiz = $modelo->obtenerPorId($documento);

if (!$aprendiz) {
    http_response_code(404);
    echo json_encode(['error' => 'No encontrado']);
    exit;
}

$avance      = $modelo->calcularAvance($documento);
$fichaActual = $modelo->obtenerFichaActual($documento);
$subEstado   = $modelo->obtenerSubestadoActual($documento);

echo json_encode([
    'documento'          => $aprendiz['documentoAprendiz'],
    'nombres'            => $aprendiz['nombres'],
    'apellidos'          => $aprendiz['apellidos'],
    'email'              => $aprendiz['email'],
    'telefono'           => $aprendiz['telefono'] ?? '',
    'tipoDocumento'      => $aprendiz['nombreTipoDocumento'] ?? '',
    'siglaTipoDoc'       => $aprendiz['siglaTipoDocumento']  ?? '',
    'estado'             => $aprendiz['estado']   ?? '',
    'regional'           => $aprendiz['regional'] ?? '',
    'subEstado'          => $subEstado['nombreSubEstado'] ?? null,
    'avance'             => $avance,
    'ficha'              => $fichaActual,
]);
