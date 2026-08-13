<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/ProgramaFormacion.php';

requerirLogin();

$modelo  = new ProgramaFormacion();
$niveles = ProgramaFormacion::nivelesValidos();
$id      = enteroDesde($_GET, 'id');

if ($id <= 0) redirigir('listar.php');

$programa = $modelo->obtenerPorId($id);
if ($programa === null) {
    mensajeFlash('error', 'Programa no encontrado.');
    redirigir('listar.php');
}

$errores = [];
$old     = [
    'codigo' => $programa['codigoPrograma'],
    'nombre' => $programa['nombrePrograma'],
    'nivel'  => $programa['nivel'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['codigo'] = cadenaDesde($_POST, 'codigo');
    $old['nombre'] = cadenaDesde($_POST, 'nombre');
    $old['nivel']  = cadenaDesde($_POST, 'nivel');

    if ($old['codigo'] === '') $errores['codigo'] = 'El código es obligatorio.';
    if ($old['nombre'] === '') $errores['nombre'] = 'El nombre es obligatorio.';
    if (!in_array($old['nivel'], $niveles, true)) $errores['nivel'] = 'Selecciona un nivel válido.';

    if (empty($errores) && $modelo->existeNombre($old['nombre'], $id)) {
        $errores['nombre'] = 'Ya existe otro programa con ese nombre.';
    }

    if (empty($errores)) {
        $modelo->actualizar($id, $old);
        mensajeFlash('exito', 'Programa actualizado correctamente.');
        redirigir('listar.php');
    }
}

$titulo = 'Editar programa de formación';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Editar programa de formación</h2>
        <p><a href="listar.php" class="enlace-miga">← Volver al listado</a></p>
    </div>
</div>

<div class="tarjeta" style="max-width:640px;">
    <div class="tarjeta-cuerpo">
        <form id="formPrograma" method="post" novalidate>

            <div class="form-grupo<?= isset($errores['codigo']) ? ' error' : '' ?>">
                <label for="codigo" class="form-etiqueta">Código <span class="requerido">*</span></label>
                <input type="text" id="codigo" name="codigo" class="form-control"
                       value="<?= escapar($old['codigo']) ?>" required maxlength="20" autocomplete="off">
                <?php if (isset($errores['codigo'])): ?>
                    <span class="form-error"><?= escapar($errores['codigo']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-grupo<?= isset($errores['nombre']) ? ' error' : '' ?>">
                <label for="nombre" class="form-etiqueta">Nombre del programa <span class="requerido">*</span></label>
                <input type="text" id="nombre" name="nombre" class="form-control"
                       value="<?= escapar($old['nombre']) ?>" required maxlength="255" autocomplete="off">
                <?php if (isset($errores['nombre'])): ?>
                    <span class="form-error"><?= escapar($errores['nombre']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-grupo<?= isset($errores['nivel']) ? ' error' : '' ?>">
                <label for="nivel" class="form-etiqueta">Nivel de formación <span class="requerido">*</span></label>
                <select id="nivel" name="nivel" class="form-control" required>
                    <option value="">— Selecciona un nivel —</option>
                    <?php foreach ($niveles as $n): ?>
                        <option value="<?= escapar($n) ?>"<?= $old['nivel'] === $n ? ' selected' : '' ?>><?= escapar($n) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errores['nivel'])): ?>
                    <span class="form-error"><?= escapar($errores['nivel']) ?></span>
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
