<?php
/**
 * tarjeta_kpi.php — Componente reutilizable para tarjetas KPI.
 * Variables esperadas: $titulo, $valor, $color (primario|exito|error|info|acento|advertencia), $icono (SVG inline)
 */
?>
<div class="tarjeta-kpi tarjeta-kpi--<?= escapar($color) ?>">
    <div class="tarjeta-kpi__icono <?= escapar($color) ?>"><?= $icono ?></div>
    <div class="tarjeta-kpi__valor"><?= escapar((string)$valor) ?></div>
    <div class="tarjeta-kpi__etiqueta"><?= escapar($titulo) ?></div>
</div>
