<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Regional.php';

requerirLogin();

$modelo = new Regional();
$id     = enteroDesde($_GET, 'id');

if ($id <= 0) redirigir('listar.php');

$regional = $modelo->obtenerPorId($id);
if ($regional === null) {
    mensajeFlash('error', 'Regional no encontrada.');
    redirigir('listar.php');
}

$errores = [];
$old = [
    'nombreRegional' => $regional['nombreRegional'],
    'departamento'   => $regional['departamento'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nombreRegional'] = cadenaDesde($_POST, 'nombreRegional');
    $old['departamento']   = cadenaDesde($_POST, 'departamento');

    if ($old['nombreRegional'] === '') {
        $errores['nombreRegional'] = 'El nombre de la regional es obligatorio.';
    } elseif ($modelo->existeNombre($old['nombreRegional'], $id)) {
        $errores['nombreRegional'] = 'Ya existe otra regional con ese nombre.';
    }
    if ($old['departamento'] === '') {
        $errores['departamento'] = 'El departamento es obligatorio.';
    }

    if (empty($errores)) {
        $modelo->actualizar($id, $old);
        mensajeFlash('exito', 'Regional actualizada correctamente.');
        redirigir('listar.php');
    }
}

$titulo = 'Editar regional';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Editar regional</h2>
        <p><a href="listar.php" class="enlace-miga">← Volver al listado</a></p>
    </div>
</div>

<div class="tarjeta" style="max-width:560px;">
    <div class="tarjeta-cuerpo">
        <form id="formRegional" method="POST" novalidate>

            <div class="form-grupo<?= isset($errores['nombreRegional']) ? ' error' : '' ?>">
                <label class="form-etiqueta" for="nombreRegional">
                    Nombre de la regional <span class="requerido">*</span>
                </label>
                <input type="text" id="nombreRegional" name="nombreRegional"
                       class="form-control <?= isset($errores['nombreRegional']) ? 'error-campo' : '' ?>"
                       value="<?= escapar($old['nombreRegional']) ?>"
                       maxlength="100" required autocomplete="off">
                <?php if (isset($errores['nombreRegional'])): ?>
                    <span class="form-error"><?= escapar($errores['nombreRegional']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-grupo<?= isset($errores['departamento']) ? ' error' : '' ?>">
                <label class="form-etiqueta" for="departamento">
                    Departamento <span class="requerido">*</span>
                </label>
                <input type="text" id="departamento" name="departamento"
                       class="form-control <?= isset($errores['departamento']) ? 'error-campo' : '' ?>"
                       value="<?= escapar($old['departamento']) ?>"
                       maxlength="50" required autocomplete="off">
                <?php if (isset($errores['departamento'])): ?>
                    <span class="form-error"><?= escapar($errores['departamento']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-acciones">
                <button type="submit" class="btn btn-primario">Guardar cambios</button>
                <a href="listar.php" class="btn btn-texto">Cancelar</a>
            </div>

        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
