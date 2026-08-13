<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Aprendiz.php';

requerirLogin();

$modelo    = new Aprendiz();
$documento = cadenaDesde($_GET, 'id', 20);

if ($documento === '') {
    mensajeFlash('error', 'Documento no especificado.');
    redirigir('/modulos/aprendices/listar.php');
}

$aprendiz = $modelo->obtenerPorId($documento);
if (!$aprendiz) {
    mensajeFlash('error', 'El aprendiz no existe.');
    redirigir('/modulos/aprendices/listar.php');
}

// Confirmar y ejecutar eliminación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && cadenaDesde($_POST, 'confirmar') === 'si') {
    if ($modelo->eliminar($documento)) {
        mensajeFlash('exito', 'Aprendiz "' . $aprendiz['nombres'] . ' ' . $aprendiz['apellidos'] . '" eliminado correctamente.');
    } else {
        mensajeFlash('error', 'No se pudo eliminar el aprendiz. Intenta de nuevo.');
    }
    redirigir('/modulos/aprendices/listar.php');
}

$titulo = 'Eliminar aprendiz';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Eliminar aprendiz</h2>
        <p>Esta acción no se puede deshacer</p>
    </div>
    <a href="/modulos/aprendices/listar.php" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        Volver
    </a>
</div>

<div class="tarjeta" style="max-width: 560px; margin: 0 auto;">
    <div class="tarjeta-cuerpo" style="text-align:center; padding: 2.5rem 2rem;">

        <!-- Icono de advertencia -->
        <div style="width:72px; height:72px; background:var(--color-error-fondo); border-radius:50%;
                    display:flex; align-items:center; justify-content:center; margin: 0 auto 1.5rem;">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="var(--color-error)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="3 6 5 6 21 6"/>
                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                <path d="M10 11v6"/><path d="M14 11v6"/>
                <path d="M9 6V4h6v2"/>
            </svg>
        </div>

        <h3 style="font-size:1.25rem; font-weight:700; margin-bottom:.75rem;">
            ¿Eliminar este aprendiz?
        </h3>
        <p class="texto-suave" style="margin-bottom:1.5rem;">
            Estás a punto de eliminar permanentemente a:
        </p>

        <!-- Datos del aprendiz -->
        <div style="background:var(--color-fondo); border-radius:var(--radio-base);
                    padding:1rem 1.25rem; margin-bottom:1.5rem; text-align:left;">
            <div style="font-size:1.1rem; font-weight:700; margin-bottom:.25rem;">
                <?= escapar($aprendiz['nombres'] . ' ' . $aprendiz['apellidos']) ?>
            </div>
            <div class="texto-sm texto-suave">
                <?= escapar($aprendiz['siglaTipoDocumento'] ?? '') ?> <?= escapar($documento) ?>
                &nbsp;·&nbsp; <?= escapar($aprendiz['email']) ?>
            </div>
        </div>

        <div class="alerta alerta-advertencia" style="text-align:left; margin-bottom:1.5rem;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            Se eliminarán también todos sus <strong>juicios evaluativos</strong>, historial de subestados y registros de formación.
        </div>

        <form method="POST" action="">
            <input type="hidden" name="confirmar" value="si">
            <div style="display:flex; gap:.75rem; justify-content:center;">
                <button type="submit" class="btn btn-peligro btn-lg">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                    Sí, eliminar
                </button>
                <a href="/modulos/aprendices/listar.php" class="btn btn-secundario btn-lg">
                    Cancelar
                </a>
            </div>
        </form>

    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
