<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Usuario.php';

requerirLogin();

$modelo = new Usuario();
$id     = enteroDesde($_GET, 'id', 0);
$perfil = $id > 0 ? $modelo->obtenerPorId($id) : false;

if (!$perfil) {
    mensajeFlash('error', 'El perfil solicitado no existe.');
    redirigir('/modulos/perfiles/listar.php');
}

$esPropio = $id === idUsuarioActual();
$esAdmin  = rolActual() === 'admin';

if ($esAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggleActivo'])) {
    $modelo->cambiarEstado($id, !$perfil['activo']);
    mensajeFlash('exito', $perfil['activo'] ? 'Usuario desactivado.' : 'Usuario activado.');
    redirigir('/modulos/perfiles/ver.php?id=' . $id);
}

$nombre    = trim(($perfil['nombres'] ?? '') . ' ' . ($perfil['apellidos'] ?? ''));
$nombre    = $nombre !== '' ? $nombre : $perfil['email'];
$iniciales = mb_strtoupper(mb_substr($perfil['nombres'] ?? $perfil['email'], 0, 1) . mb_substr($perfil['apellidos'] ?? '', 0, 1));

$titulo = 'Perfil de ' . $nombre;
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div><h2>Perfil</h2><p>Información de la cuenta de acceso</p></div>
    <div style="display:flex;gap:.75rem;">
        <?php if ($esPropio): ?>
        <a href="/modulos/perfiles/mi_perfil.php" class="btn btn-primario">Editar mi perfil</a>
        <?php endif; ?>
        <a href="/modulos/perfiles/listar.php" class="btn btn-secundario">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
            Volver
        </a>
    </div>
</div>

<div class="tarjeta">
    <div class="tarjeta-cuerpo" style="display:flex;gap:1.5rem;align-items:center;flex-wrap:wrap;">
        <div class="aprendiz-card__avatar" style="background:#39A900;width:72px;height:72px;font-size:1.6rem;"><?= escapar($iniciales) ?></div>
        <div style="flex:1;min-width:200px;">
            <h2 style="margin:0 0 .3rem;"><?= escapar($nombre) ?></h2>
            <p class="texto-suave texto-sm" style="margin:0;"><?= escapar($perfil['email']) ?></p>
            <div style="margin-top:.6rem;display:flex;gap:.4rem;flex-wrap:wrap;">
                <span class="badge <?= $perfil['rol']==='admin' ? 'badge-retirado' : 'badge-info' ?>"><?= escapar(ucfirst($perfil['rol'])) ?></span>
                <span class="badge <?= $perfil['activo'] ? 'badge-aprobado' : 'badge-no-aprobado' ?>"><?= $perfil['activo'] ? 'Activo' : 'Inactivo' ?></span>
            </div>
        </div>
        <?php if ($esAdmin && !$esPropio): ?>
        <form method="POST" action="">
            <input type="hidden" name="toggleActivo" value="1">
            <button type="submit" class="btn <?= $perfil['activo'] ? 'btn-peligro' : 'btn-primario' ?> btn-sm">
                <?= $perfil['activo'] ? 'Desactivar cuenta' : 'Activar cuenta' ?>
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="tarjeta" style="margin-top:1.5rem;">
    <div class="tarjeta-cabecera"><h2>Datos del funcionario asociado</h2></div>
    <div class="tarjeta-cuerpo">
        <?php if (empty($perfil['documentoFuncionario'])): ?>
            <p class="texto-suave texto-sm">Esta cuenta no está vinculada a un registro de funcionario.</p>
        <?php else: ?>
            <div class="form-grid form-grid-2">
                <div><span class="form-etiqueta">Documento</span><p><?= escapar($perfil['documentoFuncionario']) ?></p></div>
                <div><span class="form-etiqueta">Cargo</span><p><?= escapar($perfil['cargo'] ?? '—') ?></p></div>
                <div><span class="form-etiqueta">Correo funcionario</span><p><?= escapar($perfil['emailFuncionario'] ?? '—') ?></p></div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="tarjeta" style="margin-top:1.5rem;">
    <div class="tarjeta-cabecera"><h2>Actividad</h2></div>
    <div class="tarjeta-cuerpo">
        <div class="form-grid form-grid-2">
            <div><span class="form-etiqueta">Último acceso</span><p><?= formatearFecha($perfil['ultimoAcceso']) ?></p></div>
            <div><span class="form-etiqueta">Cuenta creada</span><p><?= formatearFecha($perfil['creadoEn']) ?></p></div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
