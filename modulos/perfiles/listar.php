<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Usuario.php';

requerirLogin();

$modelo   = new Usuario();
$filtros  = ['busqueda' => cadenaDesde($_GET, 'busqueda', 100)];
$usuarios = $modelo->listar($filtros);

$colores = ['#39A900','#3b82f6','#8b5cf6','#f59e0b','#ef4444','#0ea5e9'];

$titulo = 'Perfiles';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Perfiles</h2>
        <p>Usuarios con acceso al panel del sistema</p>
    </div>
    <div style="display:flex;gap:.75rem;">
        <a href="/modulos/perfiles/mi_perfil.php" class="btn btn-secundario">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Mi perfil
        </a>
        <?php if (rolActual() === 'admin'): ?>
        <a href="/modulos/perfiles/crear.php" class="btn btn-primario">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nuevo usuario
        </a>
        <?php endif; ?>
    </div>
</div>

<form method="GET" action="">
    <div class="filtros-barra">
        <div class="form-grupo">
            <label class="form-etiqueta" for="busqueda">Buscar</label>
            <div class="busqueda-rapida">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="busqueda" name="busqueda" class="form-control"
                       placeholder="Nombre o correo…" value="<?= escapar($filtros['busqueda']) ?>">
            </div>
        </div>
        <div class="form-grupo" style="justify-content:flex-end;">
            <label class="form-etiqueta">&nbsp;</label>
            <div style="display:flex; gap:.5rem;">
                <button type="submit" class="btn btn-primario">Filtrar</button>
                <a href="/modulos/perfiles/listar.php" class="btn btn-secundario">Limpiar</a>
            </div>
        </div>
    </div>
</form>

<?php if (empty($usuarios)): ?>
    <div class="tarjeta"><div class="tarjeta-cuerpo texto-centro texto-suave">No se encontraron usuarios.</div></div>
<?php else: ?>
<div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(260px,1fr)); gap:1rem;">
    <?php foreach ($usuarios as $idx => $u):
        $nombre = trim(($u['nombres'] ?? '') . ' ' . ($u['apellidos'] ?? ''));
        $nombre = $nombre !== '' ? $nombre : $u['email'];
        $iniciales = mb_strtoupper(mb_substr($u['nombres'] ?? $u['email'], 0, 1) . mb_substr($u['apellidos'] ?? '', 0, 1));
        $color = $colores[$idx % count($colores)];
    ?>
    <a href="/modulos/perfiles/ver.php?id=<?= (int)$u['idUsuario'] ?>" class="tarjeta aprendiz-card" style="text-decoration:none;color:inherit;display:flex;gap:.9rem;align-items:center;padding:1.1rem;">
        <div class="aprendiz-card__avatar" style="background:<?= $color ?>;"><?= escapar($iniciales) ?></div>
        <div class="aprendiz-card__info" style="flex:1;min-width:0;">
            <span class="aprendiz-card__nombre" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= escapar($nombre) ?></span>
            <span class="aprendiz-card__doc"><?= escapar($u['email']) ?></span>
            <div style="margin-top:.3rem;display:flex;gap:.4rem;flex-wrap:wrap;">
                <span class="badge <?= $u['rol']==='admin' ? 'badge-retirado' : 'badge-info' ?>"><?= escapar(ucfirst($u['rol'])) ?></span>
                <span class="badge <?= $u['activo'] ? 'badge-aprobado' : 'badge-no-aprobado' ?>"><?= $u['activo'] ? 'Activo' : 'Inactivo' ?></span>
            </div>
        </div>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
