<?php
/**
 * proyecto_formativo.php — Importar Proyecto Formativo SENA (PDF GFPI-F-016)
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../modelos/ImportadorProyectoFormativo.php';

requerirLogin();

session_start();
$preview   = $_SESSION['pf_preview']   ?? null;
$rutaTemp  = $_SESSION['pf_ruta_temp'] ?? null;
$resultado = $_SESSION['pf_resultado'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    unset($_SESSION['pf_resultado']);
    $resultado = null;
}

// Agrupar resultados por competencia (para el árbol)
$arbol = []; // [ codigoComp => [ nombre, resultados[] ] ]
if ($preview) {
    foreach ($preview['competencias'] as $cod => $nom) {
        $arbol[(string)$cod] = ['nombre' => $nom, 'resultados' => []];
    }
    foreach ($preview['resultados'] as $r) {
        $c = (string)$r['codigoCompetencia'];
        if (isset($arbol[$c])) {
            $arbol[$c]['resultados'][] = $r;
        } else {
            // Sin competencia conocida — agrupar bajo "Sin asignar"
            if (!isset($arbol['__sin__'])) {
                $arbol['__sin__'] = ['nombre' => 'Sin competencia asignada', 'resultados' => []];
            }
            $arbol['__sin__']['resultados'][] = $r;
        }
    }
    // Quitar competencias sin resultados al final (mantener solo las que tienen)
    // — las mostramos igual para que el usuario vea qué se importará
}

$titulo = 'Importar Proyecto Formativo';
require_once __DIR__ . '/../../includes/header.php';
?>

<style>
/* ── Árbol de competencias ──────────────────────────────────────── */
.arbol-comp {
    border: 1px solid var(--color-borde);
    border-radius: var(--radio-lg);
    overflow: hidden;
}
.comp-fila {
    border-bottom: 1px solid var(--color-borde);
}
.comp-fila:last-child { border-bottom: none; }

.comp-cabecera {
    display: flex;
    align-items: center;
    gap: .75rem;
    padding: .8rem 1rem;
    cursor: pointer;
    background: var(--color-fondo);
    transition: background .12s;
    user-select: none;
}
.comp-cabecera:hover { background: var(--color-primario-claro); }

.comp-flecha {
    width: 20px; height: 20px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    color: var(--color-texto-suave);
    transition: transform .2s;
}
.comp-fila.abierto .comp-flecha { transform: rotate(90deg); }

.comp-codigo {
    font-family: monospace;
    font-size: .8rem;
    font-weight: 700;
    color: var(--color-primario);
    background: var(--color-primario-claro);
    padding: .15rem .5rem;
    border-radius: 4px;
    flex-shrink: 0;
}
.comp-nombre {
    flex: 1;
    font-size: .875rem;
    font-weight: 600;
    color: var(--color-texto);
    line-height: 1.35;
}
.comp-badge {
    flex-shrink: 0;
    font-size: .72rem;
    font-weight: 700;
    color: var(--color-texto-suave);
    background: #e5e7eb;
    padding: .15rem .55rem;
    border-radius: 10px;
    white-space: nowrap;
}

.comp-resultados {
    display: none;
    border-top: 1px solid var(--color-borde);
    background: #fff;
}
.comp-fila.abierto .comp-resultados { display: block; }

.res-fila {
    display: grid;
    grid-template-columns: 110px 1fr;
    gap: .35rem .75rem;
    padding: .5rem 1rem .5rem 3rem;
    border-bottom: 1px solid #f3f4f6;
    align-items: baseline;
}
.res-fila:last-child { border-bottom: none; }
.res-codigo {
    font-family: monospace;
    font-size: .78rem;
    color: #6b7280;
    font-weight: 600;
}
.res-nombre {
    font-size: .82rem;
    color: var(--color-texto);
    line-height: 1.4;
}

/* ── Info del programa ───────────────────────────────────────────── */
.prog-card {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: .6rem;
    padding: 1rem;
    background: var(--color-primario-claro);
    border: 1px solid #86efac;
    border-radius: var(--radio-lg);
    margin-bottom: 1.25rem;
}
.prog-campo { display: flex; flex-direction: column; gap: .15rem; }
.prog-lbl { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--color-primario); }
.prog-val { font-size: .88rem; font-weight: 600; color: var(--color-texto); }

/* ── Stats ───────────────────────────────────────────────────────── */
.stat-row { display: flex; gap: .75rem; margin-bottom: 1.25rem; flex-wrap: wrap; }
.stat-card {
    flex: 1; min-width: 130px;
    padding: .85rem 1rem;
    border-radius: var(--radio-md);
    display: flex; flex-direction: column; gap: .2rem;
}
.stat-card--ok  { background: #f0fdf4; border: 1px solid #86efac; }
.stat-card--dup { background: #fefce8; border: 1px solid #fde047; }
.stat-card--err { background: #fef2f2; border: 1px solid #fca5a5; }
.stat-num { font-size: 1.7rem; font-weight: 800; line-height: 1; }
.stat-ok  { color: #16a34a; }
.stat-dup { color: #ca8a04; }
.stat-err { color: #dc2626; }

/* ── Barra de progreso mini ──────────────────────────────────────── */
.prog-bar-wrap { display: flex; align-items: center; gap: .5rem; font-size: .75rem; color: var(--color-texto-suave); margin-top: .25rem; }
.prog-bar { flex: 1; height: 4px; background: #e5e7eb; border-radius: 2px; overflow: hidden; }
.prog-bar-fill { height: 100%; background: var(--color-primario); border-radius: 2px; }
</style>

<div class="seccion-cabecera">
    <div>
        <h2>Importar Proyecto Formativo</h2>
        <p>Carga un PDF en formato <strong>GFPI-F-016</strong> para extraer Programa, Competencias y Resultados de Aprendizaje</p>
    </div>
    <a href="/modulos/importacion/sofia_plus.php" class="btn btn-secundario">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>
        Sofía Plus
    </a>
</div>

<?php mostrarFlash(); ?>

<!-- ══ RESULTADO FINAL DE IMPORTACIÓN ════════════════════════════════════ -->
<?php if ($resultado): ?>
<div style="margin-bottom:1.5rem;">

    <!-- Programa -->
    <div style="display:flex; align-items:center; gap:.75rem; padding:.85rem 1.1rem;
                background:var(--color-primario-claro); border:1px solid #86efac;
                border-radius:var(--radio-lg); margin-bottom:1rem;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--color-primario)" stroke-width="2" stroke-linecap="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
        <div style="flex:1;">
            <span style="font-weight:700; color:var(--color-texto);">Programa: </span>
            <?php if ($resultado['programa']['accion'] === 'creado'): ?>
                <span style="color:var(--color-primario); font-weight:600;">creado correctamente</span>
            <?php else: ?>
                <span style="color:var(--color-texto-suave);">ya existía en el sistema</span>
            <?php endif; ?>
            <span style="color:var(--color-texto-suave); font-size:.83rem;"> · ID <?= $resultado['programa']['id'] ?></span>
        </div>
    </div>

    <!-- Tarjetas de conteo -->
    <div class="stat-row">
        <div class="stat-card stat-card--ok">
            <span class="stat-num stat-ok"><?= $resultado['competencias']['insertadas'] ?></span>
            <span class="texto-sm" style="font-weight:600;">Competencias nuevas</span>
        </div>
        <div class="stat-card stat-card--dup">
            <span class="stat-num stat-dup"><?= $resultado['competencias']['existentes'] ?></span>
            <span class="texto-sm">Competencias ya existían</span>
        </div>
        <div class="stat-card stat-card--ok">
            <span class="stat-num stat-ok"><?= $resultado['resultados']['insertados'] ?></span>
            <span class="texto-sm" style="font-weight:600;">Resultados nuevos</span>
        </div>
        <div class="stat-card stat-card--dup">
            <span class="stat-num stat-dup"><?= $resultado['resultados']['existentes'] ?></span>
            <span class="texto-sm">Resultados ya existían</span>
        </div>
    </div>

    <?php
    $todosErrores = array_merge($resultado['competencias']['errores'] ?? [], $resultado['resultados']['errores'] ?? []);
    if (!empty($todosErrores)):
    ?>
    <div style="padding:.9rem 1rem; background:#fef2f2; border:1px solid #fca5a5; border-radius:var(--radio-md); margin-bottom:1rem; font-size:.83rem;">
        <strong style="color:#dc2626;">⚠ <?= count($todosErrores) ?> error(es) durante la importación:</strong>
        <ul style="margin:.5rem 0 0 1.2rem; color:#dc2626;">
            <?php foreach ($todosErrores as $err): ?><li><?= escapar($err) ?></li><?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <div style="display:flex; gap:.75rem; flex-wrap:wrap;">
        <a href="/modulos/competencias/listar.php" class="btn btn-secundario btn-sm">Ver competencias</a>
        <a href="/modulos/resultados/listar.php"   class="btn btn-secundario btn-sm">Ver resultados</a>
        <a href="/modulos/programas/listar.php"    class="btn btn-secundario btn-sm">Ver programas</a>
        <a href="proyecto_formativo.php" class="btn btn-secundario btn-sm">Importar otro PDF</a>
    </div>
</div>
<?php endif; ?>

<!-- ══ FORMULARIO DE CARGA ════════════════════════════════════════════════ -->
<?php if (!$preview): ?>
<div class="tarjeta">
    <div class="tarjeta-cabecera"><h2>Cargar PDF</h2></div>
    <div class="tarjeta-cuerpo">
        <form method="POST" action="procesar_proyecto_formativo.php?accion=parsear"
              enctype="multipart/form-data">

            <div id="dropZone"
                 style="border:2px dashed var(--color-borde); border-radius:var(--radio-lg);
                        padding:2.5rem; text-align:center; margin-bottom:1.5rem;
                        cursor:pointer; transition:border-color .2s, background .2s;"
                 onclick="document.getElementById('archivoPdf').click()">
                <div style="margin-bottom:.75rem;">
                    <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="var(--color-texto-suave)" stroke-width="1.5" stroke-linecap="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="12" y1="18" x2="12" y2="12"/>
                        <polyline points="9 15 12 12 15 15"/>
                    </svg>
                </div>
                <p style="font-weight:600; color:var(--color-texto); margin-bottom:.25rem;">Arrastra el PDF aquí o haz clic para seleccionar</p>
                <p class="texto-sm texto-suave" id="nombreArchivo">Formato: PDF · GFPI-F-016 Proyecto Formativo SENA</p>
            </div>
            <input type="file" name="archivoPdf" id="archivoPdf" accept=".pdf"
                   style="display:none;" onchange="mostrarNombre(this)">

            <div style="background:var(--color-fondo); border-radius:var(--radio-md); padding:.9rem 1.1rem; margin-bottom:1.25rem; font-size:.84rem; display:flex; gap:1.5rem; flex-wrap:wrap;">
                <?php foreach ([
                    ['Programa de Formación', 'nombre y código SOFIA'],
                    ['Competencias',          'código y nombre (sección 3.4)'],
                    ['Resultados de Aprendizaje', 'código, nombre y competencia asociada (sección 3.3)'],
                ] as [$t,$d]): ?>
                <div style="display:flex; align-items:flex-start; gap:.5rem;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--color-primario)" stroke-width="2.5" stroke-linecap="round" style="margin-top:.1rem; flex-shrink:0;"><polyline points="20 6 9 17 4 12"/></svg>
                    <span><strong><?= $t ?></strong><br><span style="color:var(--color-texto-suave);"><?= $d ?></span></span>
                </div>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="btn btn-primario" id="btnAnalizar" disabled>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                Analizar PDF
            </button>
        </form>
    </div>
</div>

<?php else: /* ══ VISTA PREVIA ÁRBOL ═══════════════════════════════════ */ ?>

<!-- Programa -->
<div class="prog-card" style="margin-bottom:1.25rem;">
    <?php
    $camposProg = [
        'Código programa'  => $preview['programa']['codigoPrograma']  ?? '—',
        'Nombre'           => $preview['programa']['nombrePrograma']   ?? '—',
        'Nivel'            => $preview['programa']['nivel']            ?? '—',
        'Centro'           => $preview['programa']['centroFormacion']  ?? '—',
        'Regional'         => $preview['programa']['regional']         ?? '—',
        'Cód. proyecto'    => $preview['programa']['codigoProyecto']   ?? '—',
    ];
    foreach ($camposProg as $lbl => $val): ?>
    <div class="prog-campo">
        <span class="prog-lbl"><?= $lbl ?></span>
        <span class="prog-val"><?= escapar($val) ?></span>
    </div>
    <?php endforeach; ?>
</div>

<!-- Resumen numérico + controles -->
<?php
$totalComp = count($preview['competencias']);
$totalRes  = count($preview['resultados']);
?>
<div style="display:flex; align-items:center; gap:1rem; margin-bottom:.9rem; flex-wrap:wrap;">
    <div style="display:flex; gap:.5rem; align-items:center;">
        <span style="font-size:1.5rem; font-weight:800; color:var(--color-primario); line-height:1;"><?= $totalComp ?></span>
        <span class="texto-sm" style="color:var(--color-texto-suave); line-height:1.2;">competencias<br>encontradas</span>
    </div>
    <div style="width:1px; height:32px; background:var(--color-borde);"></div>
    <div style="display:flex; gap:.5rem; align-items:center;">
        <span style="font-size:1.5rem; font-weight:800; color:#3b82f6; line-height:1;"><?= $totalRes ?></span>
        <span class="texto-sm" style="color:var(--color-texto-suave); line-height:1.2;">resultados de<br>aprendizaje</span>
    </div>
    <div style="margin-left:auto; display:flex; gap:.5rem;">
        <button class="btn btn-secundario btn-sm" onclick="toggleTodos(true)">Expandir todo</button>
        <button class="btn btn-secundario btn-sm" onclick="toggleTodos(false)">Colapsar todo</button>
    </div>
</div>

<!-- Árbol de competencias → resultados -->
<div class="arbol-comp" style="margin-bottom:1.25rem;">
    <?php foreach ($arbol as $codComp => $nodo):
        $esEspecial = $codComp === '__sin__';
        $cantRes    = count($nodo['resultados']);
        $compId     = 'comp-' . preg_replace('/\W/', '-', $codComp);
    ?>
    <div class="comp-fila" id="<?= $compId ?>">

        <!-- Cabecera de competencia -->
        <div class="comp-cabecera" onclick="toggleComp('<?= $compId ?>')">
            <span class="comp-flecha">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg>
            </span>
            <?php if (!$esEspecial): ?>
            <span class="comp-codigo"><?= escapar($codComp) ?></span>
            <?php endif; ?>
            <span class="comp-nombre"><?= escapar($nodo['nombre']) ?></span>
            <span class="comp-badge"><?= $cantRes ?> resultado<?= $cantRes !== 1 ? 's' : '' ?></span>
        </div>

        <!-- Lista de resultados -->
        <div class="comp-resultados">
            <?php if (empty($nodo['resultados'])): ?>
            <div style="padding:.6rem 1rem .6rem 3rem; font-size:.82rem; color:var(--color-texto-suave); font-style:italic;">
                Sin resultados de aprendizaje en este documento.
            </div>
            <?php else: ?>
            <?php foreach ($nodo['resultados'] as $res): ?>
            <div class="res-fila">
                <span class="res-codigo"><?= escapar($res['codigoResultado']) ?></span>
                <span class="res-nombre"><?= escapar($res['nombreResultadoAprendizaje']) ?></span>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
    <?php endforeach; ?>
</div>

<!-- Botones de acción -->
<div style="display:flex; gap:.75rem; flex-wrap:wrap; margin-bottom:2rem;">
    <form method="POST" action="procesar_proyecto_formativo.php?accion=importar" style="display:contents;">
        <button type="submit" class="btn btn-primario">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
            Confirmar e importar todo
        </button>
    </form>
    <form method="POST" action="procesar_proyecto_formativo.php?accion=cancelar" style="display:contents;">
        <button type="submit" class="btn btn-secundario">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            Cancelar
        </button>
    </form>
</div>

<?php endif; ?>

<script>
function mostrarNombre(input) {
    if (!input.files.length) return;
    document.getElementById('nombreArchivo').textContent = input.files[0].name;
    document.getElementById('btnAnalizar').disabled = false;
    const drop = document.getElementById('dropZone');
    drop.style.borderColor = 'var(--color-primario)';
    drop.style.background  = 'var(--color-primario-claro)';
}

function toggleComp(id) {
    document.getElementById(id).classList.toggle('abierto');
}

function toggleTodos(abrir) {
    document.querySelectorAll('.comp-fila').forEach(f => {
        abrir ? f.classList.add('abierto') : f.classList.remove('abierto');
    });
}

// Drag & Drop
const drop = document.getElementById('dropZone');
if (drop) {
    drop.addEventListener('dragover', e => { e.preventDefault(); drop.style.borderColor = 'var(--color-primario)'; });
    drop.addEventListener('dragleave', () => { drop.style.borderColor = ''; });
    drop.addEventListener('drop', e => {
        e.preventDefault();
        const file = e.dataTransfer.files[0];
        if (file && file.type === 'application/pdf') {
            const dt = new DataTransfer();
            dt.items.add(file);
            document.getElementById('archivoPdf').files = dt.files;
            mostrarNombre(document.getElementById('archivoPdf'));
        }
    });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
