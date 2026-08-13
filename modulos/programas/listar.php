<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/ProgramaFormacion.php';

requerirLogin();

$busqueda = cadenaDesde($_GET, 'busqueda');
$nivel    = cadenaDesde($_GET, 'nivel');

$modelo   = new ProgramaFormacion();
$programas = $modelo->listar($busqueda, $nivel);
$niveles  = ProgramaFormacion::nivelesValidos();

$titulo = 'Programas de Formación';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Programas de Formación</h2>
        <p>Gestión de programas académicos del SENA</p>
    </div>
    <div style="display:flex;gap:.75rem;">
        <a href="importar.php" class="btn btn-secundario">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            Importación masiva
        </a>
        <a href="crear.php" class="btn btn-primario">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nuevo programa
        </a>
    </div>
</div>

<?php mostrarFlash(); ?>

<!-- Barra de acciones masivas -->
<div id="barraAcciones" class="seleccion-toolbar oculto">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round"><rect x="3" y="5" width="6" height="6" rx="1"/><path d="M3 17h.01M9 17h.01M15 17h.01M21 17h.01M15 5h6M15 9h4"/></svg>
    <span class="seleccion-toolbar__info"><strong id="contadorSeleccion">0</strong> seleccionados</span>
    <span class="seleccion-toolbar__sep"></span>
    <div class="seleccion-toolbar__acciones">
        <button type="button" class="btn btn-peligro btn-sm" id="btnEliminarSeleccionados" disabled>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
            Eliminar seleccionados
        </button>
        <button type="button" class="btn btn-secundario btn-sm" id="btnLimpiarSeleccion">Cancelar</button>
    </div>
</div>

<!-- Filtros -->
<div class="filtros-barra" style="margin-bottom:1.25rem;">
    <form method="get" class="filtros-form">
        <div class="filtro-grupo">
            <input type="search" name="busqueda" placeholder="Buscar por nombre o código…"
                   value="<?= escapar($busqueda) ?>" class="form-control" autocomplete="off">
        </div>
        <div class="filtro-grupo">
            <select name="nivel" class="form-control">
                <option value="">Todos los niveles</option>
                <?php foreach ($niveles as $n): ?>
                    <option value="<?= escapar($n) ?>"<?= $nivel === $n ? ' selected' : '' ?>><?= escapar($n) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-secundario">Filtrar</button>
        <?php if ($busqueda !== '' || $nivel !== ''): ?>
            <a href="listar.php" class="btn btn-texto">Limpiar</a>
        <?php endif; ?>
    </form>
</div>

<!-- Tabla -->
<div class="tabla-contenedor">
    <table class="tabla" id="tablaProgramas">
        <thead>
            <tr>
                <th style="width:38px;"><input type="checkbox" id="checkTodos" title="Seleccionar todo"></th>
                <th>Código</th>
                <th>Nombre del programa</th>
                <th>Nivel</th>
                <th style="text-align:center;">Fichas</th>
                <th style="text-align:center;">Competencias</th>
                <th style="text-align:center;">Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($programas)): ?>
            <tr class="tabla-vacia">
                <td colspan="7">No se encontraron programas de formación.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($programas as $p): ?>
            <tr>
                <td><input type="checkbox" class="check-fila" value="<?= (int)$p['idPrograma'] ?>"></td>
                <td><span class="badge badge-info"><?= escapar($p['codigoPrograma']) ?></span></td>
                <td style="font-weight:600;"><?= escapar($p['nombrePrograma']) ?></td>
                <td>
                    <?php
                    $clsNivel = match($p['nivel']) {
                        'Técnico'                      => 'nivel-tecnico',
                        'Tecnólogo'                    => 'nivel-tecnologo',
                        'Especialización Tecnológica'  => 'nivel-especializacion',
                        'Operario'                     => 'nivel-operario',
                        'Auxiliar'                     => 'nivel-auxiliar',
                        default                        => 'badge-info',
                    };
                    ?>
                    <span class="badge <?= $clsNivel ?>"><?= escapar($p['nivel']) ?></span>
                </td>
                <td style="text-align:center;" class="texto-sm"><?= (int)$p['totalFichas'] ?></td>
                <td style="text-align:center;" class="texto-sm"><?= (int)$p['totalCompetencias'] ?></td>
                <td style="text-align:center;">
                    <div class="acciones-celda">
                        <a href="editar.php?id=<?= (int)$p['idPrograma'] ?>" class="btn btn-xs btn-editar" title="Editar">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            Editar
                        </a>
                        <a href="eliminar.php?id=<?= (int)$p['idPrograma'] ?>"
                           class="btn btn-xs btn-eliminar-suave btn-eliminar"
                           data-nombre="el programa «<?= escapar($p['nombrePrograma']) ?>»">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                            Eliminar
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
inicializarSeleccionMultiple({ urlEliminar: '/modulos/programas/eliminar_lote.php' });
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
