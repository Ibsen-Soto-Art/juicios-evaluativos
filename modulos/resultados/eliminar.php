<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/ResultadoAprendizaje.php';

requerirLogin();

$modelo = new ResultadoAprendizaje();
$id     = enteroDesde($_GET, 'id');

if ($id === 0) {
    mensajeFlash('error', 'ID no especificado.');
    redirigir('/modulos/resultados/listar.php');
}

$resultado = $modelo->obtenerPorId($id);
if (!$resultado) {
    mensajeFlash('error', 'El resultado no existe.');
    redirigir('/modulos/resultados/listar.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && cadenaDesde($_POST, 'confirmar') === 'si') {
    $res = $modelo->eliminar($id);
    if ($res['ok']) {
        mensajeFlash('exito', 'Resultado de aprendizaje eliminado correctamente.');
    } else {
        mensajeFlash('error', $res['mensaje']);
    }
    redirigir('/modulos/resultados/listar.php');
}

$titulo = 'Eliminar resultado de aprendizaje';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div><h2>Eliminar resultado de aprendizaje</h2></div>
    <a href="/modulos/resultados/listar.php" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        Volver
    </a>
</div>

<div class="tarjeta" style="max-width:540px;margin:0 auto;">
    <div class="tarjeta-cuerpo" style="text-align:center;padding:2.5rem 2rem;">
        <div style="width:72px;height:72px;background:var(--color-error-fondo);border-radius:50%;
                    display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="var(--color-error)" stroke-width="2" stroke-linecap="round">
                <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                <path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/>
            </svg>
        </div>
        <h3 style="font-size:1.25rem;font-weight:700;margin-bottom:.75rem;">¿Eliminar este resultado?</h3>

        <div style="background:var(--color-fondo);border-radius:var(--radio-base);padding:1rem 1.25rem;margin-bottom:1.5rem;text-align:left;">
            <div style="font-weight:700;margin-bottom:.25rem;">
                <span class="badge badge-info"><?= escapar($resultado['codigoResultado']) ?></span>
                &nbsp;<?= escapar($resultado['nombreResultadoAprendizaje']) ?>
            </div>
            <div class="texto-sm texto-suave">
                Competencia: <?= escapar($resultado['codigoCompetencia'].' — '.$resultado['nombreCompetencia']) ?>
            </div>
        </div>

        <div class="alerta alerta-advertencia" style="text-align:left;margin-bottom:1.5rem;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            Si tiene juicios evaluativos asociados, <strong>no podrá ser eliminado</strong>.
        </div>

        <form method="POST" action="">
            <input type="hidden" name="confirmar" value="si">
            <div style="display:flex;gap:.75rem;justify-content:center;">
                <button type="submit" class="btn btn-peligro btn-lg">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                    Sí, eliminar
                </button>
                <a href="/modulos/resultados/listar.php" class="btn btn-secundario btn-lg">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
