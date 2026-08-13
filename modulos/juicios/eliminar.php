<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Juicio.php';

requerirLogin();

$modelo = new Juicio();
$id     = enteroDesde($_GET, 'id');

if ($id === 0) {
    mensajeFlash('error', 'ID de juicio no especificado.');
    redirigir('/modulos/juicios/listar.php');
}

$juicio = $modelo->obtenerPorId($id);
if (!$juicio) {
    mensajeFlash('error', 'El juicio no existe.');
    redirigir('/modulos/juicios/listar.php');
}

// Parámetro de retorno para volver al detalle del aprendiz
$retorno    = cadenaDesde($_GET, 'retorno', 10);
$docAprendiz = cadenaDesde($_GET, 'aprendiz', 20);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && cadenaDesde($_POST, 'confirmar') === 'si') {
    if ($modelo->eliminar($id)) {
        mensajeFlash('exito', 'Juicio #' . $id . ' eliminado correctamente.');
    } else {
        mensajeFlash('error', 'No se pudo eliminar el juicio.');
    }

    $retornoPost = cadenaDesde($_POST, 'retorno', 10);
    $docPost     = cadenaDesde($_POST, 'docAprendiz', 20);
    if ($retornoPost === 'aprendiz' && $docPost !== '') {
        redirigir('/modulos/aprendices/ver.php?id=' . urlencode($docPost));
    }
    redirigir('/modulos/juicios/listar.php');
}

$titulo = 'Eliminar juicio evaluativo';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div><h2>Eliminar juicio evaluativo</h2><p>Esta acción no se puede deshacer</p></div>
    <a href="/modulos/juicios/listar.php" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        Volver
    </a>
</div>

<div class="tarjeta" style="max-width:560px;margin:0 auto;">
    <div class="tarjeta-cuerpo" style="text-align:center;padding:2.5rem 2rem;">

        <div style="width:72px;height:72px;background:var(--color-error-fondo);border-radius:50%;
                    display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="var(--color-error)" stroke-width="2" stroke-linecap="round">
                <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                <path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/>
            </svg>
        </div>

        <h3 style="font-size:1.25rem;font-weight:700;margin-bottom:.75rem;">¿Eliminar este juicio?</h3>

        <div style="background:var(--color-fondo);border-radius:var(--radio-base);padding:1rem 1.25rem;margin-bottom:1.5rem;text-align:left;">
            <div style="font-weight:700;margin-bottom:.5rem;">Juicio #<?= $id ?></div>
            <div class="texto-sm" style="display:flex;flex-direction:column;gap:.35rem;">
                <span>
                    <span class="texto-suave">Aprendiz:</span>
                    <?= escapar($juicio['nombreAprendiz']) ?> (<?= escapar($juicio['documentoAprendiz']) ?>)
                </span>
                <span>
                    <span class="texto-suave">Competencia:</span>
                    <?= escapar($juicio['codigoCompetencia'].' — '.$juicio['nombreCompetencia']) ?>
                </span>
                <span>
                    <span class="texto-suave">Resultado:</span>
                    <?= escapar($juicio['codigoResultado'].' — '.$juicio['nombreResultadoAprendizaje']) ?>
                </span>
                <span>
                    <span class="texto-suave">Funcionario:</span> <?= escapar($juicio['nombreFuncionario']) ?>
                </span>
                <span>
                    <span class="texto-suave">Estado:</span>
                    <?php
                    $clsBadge = match($juicio['estadoJuicio']) {
                        'Aprobado'    => 'badge-aprobado',
                        'No Aprobado' => 'badge-no-aprobado',
                        default       => 'badge-por-evaluar',
                    };
                    ?>
                    <span class="badge <?= $clsBadge ?>"><?= escapar($juicio['estadoJuicio']) ?></span>
                </span>
                <span>
                    <span class="texto-suave">Fecha:</span>
                    <?= formatearFecha($juicio['fechaHoraJuicio']) ?>
                </span>
            </div>
        </div>

        <form method="POST" action="">
            <input type="hidden" name="confirmar"   value="si">
            <input type="hidden" name="retorno"     value="<?= escapar($retorno) ?>">
            <input type="hidden" name="docAprendiz" value="<?= escapar($docAprendiz) ?>">
            <div style="display:flex;gap:.75rem;justify-content:center;">
                <button type="submit" class="btn btn-peligro btn-lg">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                    Sí, eliminar
                </button>
                <a href="/modulos/juicios/listar.php" class="btn btn-secundario btn-lg">Cancelar</a>
            </div>
        </form>

    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
