<?php
$dir = new DirectorioRepositorio();
$org = $dir->organizacion();
$cargos = $dir->cargos();
$vinculos = $dir->vinculos();
$f = ['familia' => campo($_GET, 'familia'), 'nivel' => campo($_GET, 'nivel'),
      'evidencia' => campo($_GET, 'evidencia'), 'vigencia' => campo($_GET, 'vigencia'),
      'titular' => campo($_GET, 'titular')];

// Estado y vigencia filtran los datos (afirmaciones vigentes de cada sujeto)
$datos = [];
foreach ((new AfirmacionRepositorio())->vigentes() as $a) {
    if (($f['evidencia'] === '' || $a['estado_evidencia'] === $f['evidencia'])
        && ($f['vigencia'] === '' || $a['estado_vigencia'] === $f['vigencia'])) {
        $datos[$a['sujeto_tipo']][$a['sujeto_id']][] = $a;
    }
}
$filtraDatos = $f['evidencia'] !== '' || $f['vigencia'] !== '';

$titulares = [];
$cargosDe = [];
foreach ($vinculos as $v) {
    if ($v['id_cargo']) {
        $titulares[$v['id_cargo']][] = $v;
        $cargosDe[$v['id_persona']][] = $v;
    }
}
$cargoCumple = fn ($c) => ($f['familia'] === '' || $c['familia_funcional'] === $f['familia'])
    && ($f['nivel'] === '' || $c['nivel'] === $f['nivel']);
$porId = array_column($cargos, null, 'id_cargo');

$mostrarCargos = array_filter($cargos, fn ($c) => $cargoCumple($c)
    && (!$filtraDatos || isset($datos['cargo'][$c['id_cargo']]))
    && ($f['titular'] === '' || !isset($titulares[$c['id_cargo']])));
$mostrarPersonas = array_filter($dir->personas(), function ($p) use ($f, $filtraDatos, $datos, $cargosDe, $porId, $cargoCumple) {
    $suyos = $cargosDe[$p['id_persona']] ?? [];
    if ($filtraDatos && !isset($datos['persona'][$p['id_persona']])) {
        return false;
    }
    if ($f['titular'] !== '') {
        return !$suyos; // vista «vacíos»: personas sin cargo
    }
    if ($f['familia'] === '' && $f['nivel'] === '') {
        return true;
    }
    foreach ($suyos as $v) {
        if ($cargoCumple($porId[$v['id_cargo']])) {
            return true;
        }
    }
    return false;
});

function listaDatos(array $lista): string
{
    $html = '';
    foreach ($lista as $a) {
        $sug = $a['estado_evidencia'] === 'Sugerido por PREVERIX' ? ' es-sugerido' : '';
        $html .= '<div class="dato' . $sug . '"><b>' . e($a['atributo']) . ':</b> '
            . ($a['sujeto_texto'] && $a['sujeto_tipo'] === 'organizacion' ? e($a['sujeto_texto']) . ' — ' : '') . e($a['valor'])
            . simulado($a['codigo']) . '<br>' . insignias($a)
            . ' <small>Fuente: ' . e($a['codigo_fuente'] ?? $a['titulo_documento']) . '</small></div>';
    }
    return $html ?: '<i>Sin datos registrados</i>';
}
function opciones(string $nombre, string $titulo, array $valores, string $actual): void
{
    echo '<label>' . e($titulo) . ' <select name="' . $nombre . '"><option value="">Todos</option>';
    foreach ($valores as $v) {
        echo '<option' . ($v === $actual ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    echo '</select></label>';
}
?>
<h1>P2 · Directorio</h1>
<form method="get" class="panel filtros">
<input type="hidden" name="p" value="directorio">
<?php
opciones('familia', 'Familia', array_values(array_unique(array_column($cargos, 'familia_funcional'))), $f['familia']);
opciones('nivel', 'Nivel', array_values(array_unique(array_column($cargos, 'nivel'))), $f['nivel']);
opciones('evidencia', 'Evidencia', EVIDENCIAS, $f['evidencia']);
opciones('vigencia', 'Vigencia', VIGENCIAS, $f['vigencia']);
?>
<label><input type="checkbox" name="titular" value="no" <?= $f['titular'] ? 'checked' : '' ?>> Solo cargos sin titular y personas sin cargo</label>
<button>Filtrar</button> <a href="?p=directorio">Limpiar</a>
</form>

<h2>Organización</h2>
<table>
<tr><th>Organización</th><th>Datos</th><th></th></tr>
<tr><td><?= e($org['razon_social']) ?><br>Nombre comercial: <?= e($org['nombre_comercial']) ?><br>Dominio: <?= e($org['dominio_oficial']) ?><br>
<?php foreach ($dir->alias($org['id_organizacion']) as $al): ?>Alias (<?= e($al['idioma']) ?>): <?= e($al['alias']) ?><br><?php endforeach ?></td>
<td><?= listaDatos($datos['organizacion'][$org['id_organizacion']] ?? []) ?></td>
<td><a href="?p=detalle&tipo=organizacion&id=<?= e($org['id_organizacion']) ?>">Detalle</a></td></tr>
</table>

<h2>Cargos (<?= count($mostrarCargos) ?>)</h2>
<table>
<tr><th>Familia / Nivel</th><th>Cargo</th><th>Titular</th><th>Datos</th><th></th></tr>
<?php foreach ($mostrarCargos as $c): ?>
<tr>
<td><?= e($c['familia_funcional']) ?><br><small><?= e($c['nivel']) ?></small></td>
<td><?= e($c['titulo_original']) ?> <small>(<?= e($c['idioma_titulo']) ?>)</small><?= simulado($c['codigo']) ?></td>
<td><?php foreach ($titulares[$c['id_cargo']] ?? [] as $t): ?>
<?= e($t['nombre_completo']) ?><?= simulado($t['codigo_persona']) ?><br><small><?= e($t['sede'] ?? 'Ámbito no especificado') ?></small><br>
<?php endforeach ?><?= isset($titulares[$c['id_cargo']]) ? '' : '<b>Sin titular registrado</b>' ?></td>
<td><?= listaDatos($datos['cargo'][$c['id_cargo']] ?? []) ?></td>
<td><a href="?p=detalle&tipo=cargo&id=<?= e($c['id_cargo']) ?>">Detalle</a></td>
</tr>
<?php endforeach ?>
</table>

<h2>Personas (<?= count($mostrarPersonas) ?>)</h2>
<table>
<tr><th>Persona</th><th>Cargo</th><th>Datos</th><th></th></tr>
<?php foreach ($mostrarPersonas as $p): ?>
<tr>
<td><?= e($p['nombre_completo']) ?><?= simulado($p['codigo']) ?></td>
<td><?php foreach ($cargosDe[$p['id_persona']] ?? [] as $v): ?><?= e($v['titulo_original']) ?><br><?php endforeach ?>
<?= isset($cargosDe[$p['id_persona']]) ? '' : '<b>Sin cargo conocido</b>' ?></td>
<td><?= listaDatos($datos['persona'][$p['id_persona']] ?? []) ?></td>
<td><a href="?p=detalle&tipo=persona&id=<?= e($p['id_persona']) ?>">Detalle</a></td>
</tr>
<?php endforeach ?>
</table>
