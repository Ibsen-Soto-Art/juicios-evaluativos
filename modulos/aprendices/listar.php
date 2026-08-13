<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/Aprendiz.php';
require_once __DIR__ . '/../../modelos/Ficha.php';

requerirLogin();

$modelo        = new Aprendiz();
$modeloFicha   = new Ficha();
$porPagina     = 24; // múltiplo de 3 y 4 para grids
$pagina        = max(1, enteroDesde($_GET, 'pagina', 1));

$filtros = [
    'estado'   => enteroDesde($_GET, 'estado'),
    'ficha'    => cadenaDesde($_GET, 'ficha', 20),
    'busqueda' => cadenaDesde($_GET, 'busqueda', 100),
];

$total         = $modelo->contarTotal($filtros);
$totalPags     = (int)ceil($total / $porPagina);
$aprendices    = $modelo->listar($filtros, $pagina, $porPagina);
$estados       = $modelo->estadosAprendiz();
$fichasActivas = $modeloFicha->listarActivas();

// Paleta de colores para avatares (por índice del nombre)
function colorAvatar(string $nombre): string {
    $colores = ['#39A900','#0284c7','#7c3aed','#db2777','#d97706','#059669','#dc2626','#2563eb'];
    return $colores[ord($nombre[0] ?? 'A') % count($colores)];
}

$titulo = 'Aprendices';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="seccion-cabecera">
    <div>
        <h2>Aprendices</h2>
        <p><?= $total ?> aprendiz<?= $total !== 1 ? 'ces' : '' ?> registrado<?= $total !== 1 ? 's' : '' ?></p>
    </div>
    <button id="btnModoSeleccion" class="btn btn-secundario" title="Activar selección múltiple">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="5" width="6" height="6" rx="1"/><path d="M3 17h.01M9 17h.01M15 17h.01M21 17h.01M15 5h6M15 9h4"/></svg>
        Seleccionar
    </button>
    <a href="/modulos/aprendices/importar.php" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        Importación masiva
    </a>
    <a href="/modulos/aprendices/crear.php" class="btn btn-primario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Nuevo aprendiz
    </a>
</div>

<!-- Filtros -->
<form method="GET" action="" id="formFiltros">
<div class="filtros-barra" style="margin-bottom:1.5rem;">
    <div class="form-grupo">
        <div class="busqueda-rapida">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="busqueda" name="busqueda" class="form-control"
                   placeholder="Nombre, documento o email…"
                   value="<?= escapar($filtros['busqueda']) ?>">
        </div>
    </div>
    <div class="form-grupo">
        <select id="estado" name="estado" class="form-control">
            <option value="">Todos los estados</option>
            <?php foreach ($estados as $e): ?>
                <option value="<?= $e['idEstadoAprendiz'] ?>"
                    <?= (int)$filtros['estado'] === (int)$e['idEstadoAprendiz'] ? 'selected' : '' ?>>
                    <?= escapar($e['nombreEstado']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-grupo">
        <select id="ficha" name="ficha" class="form-control" style="max-width:260px;">
            <option value="">Todas las fichas</option>
            <?php foreach ($fichasActivas as $f): ?>
                <option value="<?= escapar($f['numeroFicha']) ?>"
                    <?= $filtros['ficha'] === $f['numeroFicha'] ? 'selected' : '' ?>>
                    Ficha <?= escapar($f['numeroFicha']) ?> — <?= escapar($f['nombrePrograma']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div style="display:flex; gap:.5rem; align-items:flex-end;">
        <button type="submit" class="btn btn-primario">Filtrar</button>
        <a href="/modulos/aprendices/listar.php" class="btn btn-secundario">Limpiar</a>
    </div>
</div>
</form>

<!-- Toolbar de selección múltiple (aparece encima del grid al activar modo selección) -->
<div id="toolbarSeleccion" class="seleccion-toolbar oculto">
    <label class="seleccion-toolbar__todo">
        <input type="checkbox" id="checkTodos">
        <span>Seleccionar todo</span>
    </label>
    <span class="seleccion-toolbar__sep"></span>
    <span class="seleccion-toolbar__info">
        <strong id="contadorSeleccion">0</strong> seleccionados
    </span>
    <div class="seleccion-toolbar__acciones">
        <button id="btnEliminarSeleccionados" class="btn btn-peligro btn-sm" disabled>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
            Eliminar seleccionados
        </button>
        <button id="btnLimpiarSeleccion" class="btn btn-secundario btn-sm">
            Cancelar selección
        </button>
    </div>
</div>

<!-- Elemento oculto para compatibilidad con inicializarSeleccionMultiple -->
<div id="barraAcciones" style="display:none;" aria-hidden="true">
    <span><strong id="contadorSeleccionHidden">0</strong></span>
</div>

<?php mostrarFlash(); ?>

<!-- Grid de tarjetas -->
<?php if (empty($aprendices)): ?>
    <div style="text-align:center; padding:4rem 1rem; color:var(--color-texto-suave);">
        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 1rem; display:block; opacity:.35;"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        <p style="font-size:1.1rem; font-weight:600;">No se encontraron aprendices</p>
        <p style="font-size:.875rem; margin-top:.25rem;">Intenta cambiar los filtros de búsqueda.</p>
    </div>
<?php else: ?>
<div class="aprendices-grid">
    <?php foreach ($aprendices as $a):
        $nombreCompleto = $a['nombres'] . ' ' . $a['apellidos'];
        $iniciales = mb_strtoupper(mb_substr($a['nombres'], 0, 1) . mb_substr($a['apellidos'], 0, 1));
        $colorAv  = colorAvatar($a['apellidos']);
        $est      = strtolower($a['estado'] ?? '');
        $clsEst   = str_contains($est, 'formaci') ? 'badge-activo'
                  : (str_contains($est, 'retira') ? 'badge-retirado' : 'badge-info');
    ?>
    <div class="aprendiz-card"
         data-id="<?= escapar($a['documentoAprendiz']) ?>"
         title="Ver detalle de <?= escapar($nombreCompleto) ?>">

        <!-- Indicador de selección (visible solo en modo selección) -->
        <div class="aprendiz-card__sel-mark">
            <svg class="aprendiz-card__sel-check" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <input type="checkbox" class="check-fila" value="<?= escapar($a['documentoAprendiz']) ?>" style="display:none;" aria-hidden="true">

        <!-- Avatar -->
        <div class="aprendiz-card__avatar" style="background:<?= $colorAv ?>;">
            <?= escapar($iniciales) ?>
        </div>

        <!-- Info principal -->
        <div class="aprendiz-card__info">
            <div class="aprendiz-card__nombre"><?= escapar($a['apellidos'] . ', ' . $a['nombres']) ?></div>
            <div class="aprendiz-card__doc">
                <span class="badge badge-info" style="font-size:.65rem;"><?= escapar($a['tipoDocumento']) ?></span>
                <?= escapar($a['documentoAprendiz']) ?>
            </div>
            <div class="aprendiz-card__email texto-suave"><?= escapar($a['email']) ?></div>
        </div>

        <!-- Badges de estado y ficha -->
        <div class="aprendiz-card__badges">
            <span class="badge <?= $clsEst ?>"><?= escapar($a['estado']) ?></span>
            <?php if (!empty($a['fichaActiva'])): ?>
                <span class="badge badge-info"
                      title="<?= escapar($a['programaActual'] ?? '') ?>">
                    Ficha <?= escapar($a['fichaActiva']) ?>
                </span>
            <?php else: ?>
                <span class="badge badge-warning">Sin ficha</span>
            <?php endif; ?>
        </div>

        <!-- Acciones rápidas (se ven al hover) -->
        <div class="aprendiz-card__acciones">
            <a href="/modulos/aprendices/editar.php?id=<?= urlencode($a['documentoAprendiz']) ?>"
               class="btn btn-xs btn-editar"
               title="Editar" onclick="event.stopPropagation()">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            </a>
            <a href="/modulos/aprendices/eliminar.php?id=<?= urlencode($a['documentoAprendiz']) ?>"
               class="btn btn-xs btn-eliminar-suave btn-eliminar"
               data-nombre="<?= escapar($nombreCompleto) ?>"
               title="Eliminar" onclick="event.stopPropagation()">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
            </a>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Paginación -->
<?php if ($totalPags > 1): ?>
<div class="paginacion" style="margin-top:2rem;">
    <div class="paginacion-info">
        Mostrando <?= min(($pagina - 1) * $porPagina + 1, $total) ?>–<?= min($pagina * $porPagina, $total) ?>
        de <strong><?= $total ?></strong> aprendices
    </div>
    <nav class="paginacion-lista" aria-label="Paginación">
        <?php
        $qBase = http_build_query(array_filter([
            'busqueda' => $filtros['busqueda'],
            'estado'   => $filtros['estado'] ?: '',
            'ficha'    => $filtros['ficha'],
        ]));
        $qBase = $qBase ? '&' . $qBase : '';
        ?>
        <a href="?pagina=<?= max(1, $pagina - 1) ?><?= $qBase ?>"
           class="paginacion-enlace <?= $pagina === 1 ? 'deshabilitado' : '' ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
        </a>
        <?php for ($i = max(1, $pagina - 2); $i <= min($totalPags, $pagina + 2); $i++): ?>
            <a href="?pagina=<?= $i ?><?= $qBase ?>"
               class="paginacion-enlace <?= $i === $pagina ? 'activo' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <a href="?pagina=<?= min($totalPags, $pagina + 1) ?><?= $qBase ?>"
           class="paginacion-enlace <?= $pagina === $totalPags ? 'deshabilitado' : '' ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg>
        </a>
    </nav>
</div>
<?php endif; ?>

<!-- ============================================================
     MODAL DE DETALLE
     ============================================================ -->
<div id="modalAprendiz" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalTitulo" hidden>
    <div class="modal-caja">

        <!-- Cabecera del modal -->
        <div class="modal-cabecera">
            <div class="modal-cabecera__avatar" id="modalAvatar"></div>
            <div class="modal-cabecera__texto">
                <h2 id="modalTitulo" class="modal-cabecera__nombre"></h2>
                <p id="modalSubtitulo" class="modal-cabecera__sub"></p>
            </div>
            <button class="modal-cerrar" id="btnCerrarModal" aria-label="Cerrar">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <!-- Cuerpo: skeleton mientras carga -->
        <div class="modal-cuerpo" id="modalCuerpo">
            <div class="modal-skeleton">
                <div class="sk-linea sk-ancha"></div>
                <div class="sk-linea sk-media"></div>
                <div class="sk-linea sk-ancha"></div>
                <div class="sk-linea sk-corta"></div>
            </div>
        </div>

        <!-- Pie del modal -->
        <div class="modal-pie">
            <a id="modalBtnVer"    href="#" class="btn btn-primario">Ver perfil completo</a>
            <a id="modalBtnEditar" href="#" class="btn btn-secundario">Editar</a>
            <button id="btnCerrarModal2" class="btn btn-texto">Cerrar</button>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    /* ---- Helpers ---- */
    function esc(str) {
        const d = document.createElement('div');
        d.textContent = str ?? '';
        return d.innerHTML;
    }

    function badge(texto, cls) {
        return '<span class="badge ' + cls + '">' + esc(texto) + '</span>';
    }

    /* ---- Paleta avatar (misma lógica que PHP) ---- */
    const COLORES = ['#39A900','#0284c7','#7c3aed','#db2777','#d97706','#059669','#dc2626','#2563eb'];
    function colorAvatar(apellido) {
        return COLORES[(apellido.charCodeAt(0) || 65) % COLORES.length];
    }

    /* ---- Referencias al DOM ---- */
    const overlay     = document.getElementById('modalAprendiz');
    const modalAvatar = document.getElementById('modalAvatar');
    const modalTit    = document.getElementById('modalTitulo');
    const modalSub    = document.getElementById('modalSubtitulo');
    const modalCuerpo = document.getElementById('modalCuerpo');
    const modalBtnVer    = document.getElementById('modalBtnVer');
    const modalBtnEditar = document.getElementById('modalBtnEditar');

    /* ---- Abrir / cerrar ---- */
    function abrirModal(documento) {
        // Resetear a skeleton
        modalTit.textContent    = 'Cargando…';
        modalSub.textContent    = '';
        modalAvatar.textContent = '…';
        modalAvatar.style.background = '#94a3b8';
        modalCuerpo.innerHTML = `
            <div class="modal-skeleton">
                <div class="sk-linea sk-ancha"></div>
                <div class="sk-linea sk-media"></div>
                <div class="sk-linea sk-ancha"></div>
                <div class="sk-linea sk-corta"></div>
            </div>`;
        modalBtnVer.href    = '#';
        modalBtnEditar.href = '#';

        overlay.hidden = false;
        document.body.style.overflow = 'hidden';

        fetch('/modulos/aprendices/api_aprendiz.php?id=' + encodeURIComponent(documento))
            .then(function (r) { return r.json(); })
            .then(function (d) { renderModal(d); })
            .catch(function () {
                modalCuerpo.innerHTML = '<p style="color:var(--color-error);padding:1rem;">Error al cargar los datos.</p>';
            });
    }

    function cerrarModal() {
        overlay.hidden = true;
        document.body.style.overflow = '';
    }

    /* ---- Render del contenido ---- */
    function renderModal(d) {
        const nombreCompleto = d.nombres + ' ' + d.apellidos;
        const iniciales = (d.nombres[0] ?? 'A').toUpperCase() + (d.apellidos[0] ?? '').toUpperCase();
        const color = colorAvatar(d.apellidos);

        modalAvatar.textContent  = iniciales;
        modalAvatar.style.background = color;
        modalTit.textContent     = d.apellidos + ', ' + d.nombres;

        // Subestado en subtítulo
        const subEst = d.subEstado ? ' · ' + d.subEstado : '';
        modalSub.innerHTML = badge(d.estado, clsEstado(d.estado)) + '<span style="color:var(--color-texto-suave);font-size:.8rem;">' + esc(subEst) + '</span>';

        // Botones de acción
        const base = '/modulos/aprendices/';
        modalBtnVer.href    = base + 'ver.php?id='    + encodeURIComponent(d.documento);
        modalBtnEditar.href = base + 'editar.php?id=' + encodeURIComponent(d.documento);

        // Avance — círculo SVG
        const pct      = d.avance.porcentaje ?? 0;
        const radio    = 44;
        const circun   = 2 * Math.PI * radio;
        const completo = pct >= 99.5;
        // Cuando es 100% forzar dasharray completo para evitar hueco de subpíxel
        const tramo    = completo ? (circun + 1) : (pct / 100) * circun;
        // stroke-linecap:butt en 100% evita el "diente" visual de los remates redondeados
        const linecap  = completo ? 'butt' : 'round';
        const colorPct = pct >= 70 ? '#16a34a' : (pct >= 40 ? '#d97706' : '#dc2626');

        const svgAvance = `
        <svg width="110" height="110" viewBox="0 0 110 110">
            <circle cx="55" cy="55" r="${radio}" fill="none" stroke="var(--color-borde)" stroke-width="10"/>
            <circle cx="55" cy="55" r="${radio}" fill="none"
                    stroke="${colorPct}" stroke-width="10"
                    stroke-dasharray="${tramo} ${circun + 1}"
                    stroke-dashoffset="${circun / 4}"
                    stroke-linecap="${linecap}"
                    style="transition:stroke-dasharray .6s ease;"/>
            <text x="55" y="52" text-anchor="middle" font-size="18" font-weight="800" fill="${colorPct}">${pct}%</text>
            <text x="55" y="67" text-anchor="middle" font-size="9" fill="var(--color-texto-suave)">avance</text>
        </svg>`;

        // Ficha actual
        let fichaHtml = '<span class="badge badge-warning">Sin ficha activa</span>';
        if (d.ficha) {
            fichaHtml = `
            <div style="display:flex;flex-direction:column;gap:2px;">
                <span style="font-weight:700;color:var(--color-primario);">Ficha ${esc(d.ficha.numeroFicha)}</span>
                <span style="font-size:.8rem;">${esc(d.ficha.nombrePrograma)} · ${esc(d.ficha.nivel)}</span>
                <span style="font-size:.75rem;color:var(--color-texto-suave);">${esc(d.ficha.etapa)} · ${esc(d.ficha.jornada)}</span>
            </div>`;
        }

        // Estadísticas de juicios
        const av = d.avance;
        const statHtml = av.total > 0 ? `
        <div class="modal-stats">
            <div class="modal-stat">
                <span class="modal-stat__num" style="color:#16a34a;">${av.aprobados}</span>
                <span class="modal-stat__lbl">Aprobados</span>
            </div>
            <div class="modal-stat">
                <span class="modal-stat__num" style="color:#dc2626;">${av.noAprobados}</span>
                <span class="modal-stat__lbl">No aprobados</span>
            </div>
            <div class="modal-stat">
                <span class="modal-stat__num" style="color:#d97706;">${av.porEvaluar}</span>
                <span class="modal-stat__lbl">Por evaluar</span>
            </div>
            <div class="modal-stat">
                <span class="modal-stat__num">${av.total}</span>
                <span class="modal-stat__lbl">Total juicios</span>
            </div>
        </div>` : '<p class="texto-sm texto-suave" style="margin-top:.5rem;">Sin juicios registrados aún.</p>';

        modalCuerpo.innerHTML = `
        <div class="modal-seccion">

            <!-- Avance circular + estadísticas -->
            <div class="modal-avance-bloque">
                <div class="modal-avance-circulo">${svgAvance}</div>
                <div style="flex:1;">${statHtml}</div>
            </div>

            <!-- Datos personales -->
            <div class="modal-datos-grid">
                <div class="modal-dato">
                    <span class="modal-dato__lbl">Documento</span>
                    <span class="modal-dato__val">${esc(d.siglaTipoDoc)} ${esc(d.documento)}</span>
                </div>
                <div class="modal-dato">
                    <span class="modal-dato__lbl">Correo</span>
                    <span class="modal-dato__val"><a href="mailto:${esc(d.email)}" style="color:var(--color-primario);">${esc(d.email)}</a></span>
                </div>
                <div class="modal-dato">
                    <span class="modal-dato__lbl">Teléfono</span>
                    <span class="modal-dato__val">${esc(d.telefono) || '—'}</span>
                </div>
                <div class="modal-dato">
                    <span class="modal-dato__lbl">Regional</span>
                    <span class="modal-dato__val">${esc(d.regional) || '—'}</span>
                </div>
                <div class="modal-dato" style="grid-column:1/-1;">
                    <span class="modal-dato__lbl">Ficha actual</span>
                    <span class="modal-dato__val">${fichaHtml}</span>
                </div>
            </div>

        </div>`;
    }

    function clsEstado(est) {
        const e = (est ?? '').toLowerCase();
        if (e.includes('formaci')) return 'badge-activo';
        if (e.includes('retira'))  return 'badge-retirado';
        return 'badge-info';
    }

    /* ---- Modo selección múltiple ---- */
    const btnModo     = document.getElementById('btnModoSeleccion');
    const toolbar     = document.getElementById('toolbarSeleccion');
    const checkTodos  = document.getElementById('checkTodos');
    const contador    = document.getElementById('contadorSeleccion');
    const btnElim     = document.getElementById('btnEliminarSeleccionados');
    const btnCancelar = document.getElementById('btnLimpiarSeleccion');
    const grid        = document.querySelector('.aprendices-grid');
    let modoSeleccion = false;

    function checks() { return document.querySelectorAll('.check-fila'); }
    function seleccionados() { return document.querySelectorAll('.check-fila:checked'); }

    function actualizarContador() {
        const n = seleccionados().length;
        contador.textContent = n;
        btnElim.disabled = n === 0;
        checkTodos.indeterminate = n > 0 && n < checks().length;
        checkTodos.checked = checks().length > 0 && n === checks().length;
        // Marcar visualmente las tarjetas seleccionadas
        checks().forEach(function (c) {
            c.closest('.aprendiz-card').classList.toggle('seleccionada', c.checked);
        });
    }

    function activarModo() {
        modoSeleccion = true;
        toolbar.classList.remove('oculto');
        grid && grid.classList.add('modo-seleccion');
        btnModo.classList.add('activo');
        btnModo.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg> Salir';
        actualizarContador();
    }

    function desactivarModo() {
        modoSeleccion = false;
        toolbar.classList.add('oculto');
        grid && grid.classList.remove('modo-seleccion');
        btnModo.classList.remove('activo');
        btnModo.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="5" width="6" height="6" rx="1"/><path d="M3 17h.01M9 17h.01M15 17h.01M21 17h.01M15 5h6M15 9h4"/></svg> Seleccionar';
        checks().forEach(function (c) { c.checked = false; });
        checkTodos.checked = false;
        checkTodos.indeterminate = false;
        document.querySelectorAll('.aprendiz-card.seleccionada').forEach(function (c) { c.classList.remove('seleccionada'); });
        contador.textContent = '0';
        btnElim.disabled = true;
    }

    btnModo.addEventListener('click', function () {
        modoSeleccion ? desactivarModo() : activarModo();
    });

    checkTodos.addEventListener('change', function () {
        checks().forEach(function (c) { c.checked = checkTodos.checked; });
        actualizarContador();
    });

    btnCancelar.addEventListener('click', desactivarModo);

    btnElim.addEventListener('click', function () {
        const ids = Array.from(seleccionados()).map(function (c) { return c.value; });
        if (ids.length === 0) return;
        if (!confirm('¿Eliminar ' + ids.length + ' aprendiz(ces)? Esta acción no se puede deshacer.')) return;
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/modulos/aprendices/eliminar_lote.php';
        ids.forEach(function (id) {
            const inp = document.createElement('input');
            inp.type = 'hidden'; inp.name = 'ids[]'; inp.value = id;
            form.appendChild(inp);
        });
        document.body.appendChild(form);
        form.submit();
    });

    /* ---- Eventos ---- */
    // Click en tarjeta
    document.addEventListener('click', function (e) {
        const card = e.target.closest('.aprendiz-card');
        if (!card) return;
        if (e.target.closest('.aprendiz-card__acciones')) return;

        if (modoSeleccion) {
            // En modo selección: togglear selección de la tarjeta
            const chk = card.querySelector('.check-fila');
            chk.checked = !chk.checked;
            actualizarContador();
            return;
        }
        abrirModal(card.dataset.id);
    });

    // Cerrar modal
    document.getElementById('btnCerrarModal').addEventListener('click', cerrarModal);
    document.getElementById('btnCerrarModal2').addEventListener('click', cerrarModal);
    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) cerrarModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') cerrarModal();
    });

}());

</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
