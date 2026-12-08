<?php
$dir = new DirectorioRepositorio();
$repo = new AfirmacionRepositorio();
$tipo = campo($_GET, 'tipo');
$id = (int) campo($_GET, 'id');
$listas = ['organizacion' => [$dir->organizaciones(), 'id_organizacion', 'razon_social'],
           'cargo' => [$dir->cargos(), 'id_cargo', 'titulo_original'],
           'persona' => [$dir->personas(), 'id_persona', 'nombre_completo']];
$sujeto = null;
if (isset($listas[$tipo])) {
    $sujeto = array_column($listas[$tipo][0], null, $listas[$tipo][1])[$id] ?? null;
}
if (!$sujeto) {
    echo '<p class="error">Registro no encontrado.</p>';
    return;
}
$porAtributo = [];
foreach ($repo->deSujeto($tipo, $id) as $a) {
    $porAtributo[$a['atributo']][] = $a;
}
?>
<h1>P3 · Detalle con evidencia</h1>
<h2><?= e($sujeto[$listas[$tipo][2]]) ?><?= simulado($sujeto['codigo'] ?? null) ?></h2>
<?php if (campo($_GET, 'ok')): ?><p class="ok">Afirmación guardada.</p><?php endif ?>
<?php if ($tipo === 'cargo'): ?>
<table>
<tr><th>Título original</th><th>Idioma del título</th><th>Traducción</th></tr>
<tr><td><?= e($sujeto['titulo_original']) ?></td><td><?= e($sujeto['idioma_titulo']) ?></td>
<td><?= e($sujeto['titulo_traduccion'] ?? 'Sin traducción') ?></td></tr>
</table>
<?php endif ?>
<?php if ($tipo === 'persona'):
    $porCargo = array_column($dir->cargos(), null, 'id_cargo'); ?>
<table>
<tr><th>Título original del cargo</th><th>Idioma</th><th>Traducción</th></tr>
<?php foreach ($dir->vinculos() as $v): if ($v['id_persona'] == $id && $v['id_cargo']): $c = $porCargo[$v['id_cargo']]; ?>
<tr><td><?= e($c['titulo_original']) ?></td><td><?= e($c['idioma_titulo']) ?></td><td><?= e($c['titulo_traduccion'] ?? 'Sin traducción') ?></td></tr>
<?php endif; endforeach ?>
</table>
<?php endif ?>
<a class="boton" href="?p=afirmacion&tipo=<?= e($tipo) ?>&id=<?= $id ?>">Registrar afirmación</a>
<?php if (!$porAtributo): ?><p>Sin afirmaciones registradas.</p><?php endif ?>
<?php foreach ($porAtributo as $atributo => $versiones): ?>
<h3><?= e($atributo) ?></h3>
<table>
<tr><th>Versión</th><th>Valor y texto literal</th><th>Estado</th><th>Fuente</th><th>Fecha del dato</th><th>Fecha de consulta</th><th></th></tr>
<?php foreach ($versiones as $a): ?>
<tr class="<?= $a['es_historico'] ? 'historico' : '' ?>">
<td><b><?= e($a['version']) ?></b><br><?= $a['es_historico'] ? 'Histórica' : 'Actual' ?></td>
<td><?= $a['sujeto_texto'] && $tipo === 'organizacion' ? e($a['sujeto_texto']) . ' — ' : '' ?><?= e($a['valor']) ?><?= simulado($a['codigo']) ?><br><small>«<?= e($a['texto_literal']) ?>»</small></td>
<td><?= insignias($a) ?></td>
<td><?= e($a['titulo_documento']) ?> (<?= e($a['organizacion_emisora']) ?>)<?= simulado($a['codigo_fuente']) ?><br>
<?php if ($a['url']): ?><a href="<?= e($a['url']) ?>" target="_blank" rel="noopener">Abrir enlace</a><?php else: ?><small>Sin enlace (fuente simulada)</small><?php endif ?>
<?php foreach ($repo->fuentesAdicionales($a['id_afirmacion']) as $x): ?><br>También: <?= e($x['titulo_documento']) ?><?= simulado($x['codigo']) ?><?php endforeach ?></td>
<td><?= e($a['fecha_dato'] ?? 'Sin fecha') ?></td>
<td><?= e($a['fecha_consulta']) ?></td>
<td><?php if (!$a['es_historico']): ?><a href="?p=afirmacion&corregir=<?= e($a['id_afirmacion']) ?>">Corregir</a><?php endif ?></td>
</tr>
<?php endforeach ?>
</table>
<?php endforeach ?>
