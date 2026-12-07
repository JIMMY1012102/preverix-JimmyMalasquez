<?php
$dir = new DirectorioRepositorio();
$repo = new AfirmacionRepositorio();
$fuentes = array_column($repo->fuentes(), null, 'id_fuente');
$sujetos = [];
foreach ($dir->organizaciones() as $o) {
    $sujetos['organizacion:' . $o['id_organizacion']] = 'Organización · ' . $o['razon_social'];
}
foreach ($dir->cargos() as $c) {
    $sujetos['cargo:' . $c['id_cargo']] = 'Cargo · ' . $c['titulo_original'] . ' (' . $c['codigo'] . ')';
}
foreach ($dir->personas() as $p) {
    $sujetos['persona:' . $p['id_persona']] = 'Persona · ' . $p['nombre_completo'] . ' (' . $p['codigo'] . ')';
}

$previa = null;
if (ctype_digit(campo($_GET, 'corregir'))) {
    $previa = $repo->buscar((int) campo($_GET, 'corregir'));
    if (!$previa || $previa['es_historico']) {
        echo '<p class="error">Solo se puede corregir la versión actual.</p>';
        return;
    }
}
$d = $previa ?: ['atributo' => '', 'valor' => '', 'texto_literal' => '', 'id_fuente' => '', 'estado_evidencia' => ''];
$sujeto = $previa ? $previa['sujeto_tipo'] . ':' . $previa['sujeto_id'] : campo($_GET, 'tipo') . ':' . campo($_GET, 'id');
$segunda = null;
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['valor', 'texto_literal', 'id_fuente', 'estado_evidencia'] as $c) {
        $d[$c] = campo($_POST, $c);
    }
    if (!$previa) { // al corregir, el sujeto y el atributo no cambian
        $sujeto = campo($_POST, 'sujeto');
        $d['atributo'] = campo($_POST, 'atributo');
    }
    $segunda = ctype_digit(campo($_POST, 'segunda')) ? (int) campo($_POST, 'segunda') : null;
    if (!isset($sujetos[$sujeto])) {
        $errores[] = 'Seleccione el cargo, la persona o la organización.';
    }
    [$d['sujeto_tipo'], $d['sujeto_id']] = array_pad(explode(':', $sujeto, 2), 2, '');
    $errores = array_merge($errores, EvidenciaServicio::validar($d, $segunda, $fuentes));
    if (!$errores) {
        $d['estado_vigencia'] = EvidenciaServicio::vigencia($fuentes[$d['id_fuente']]['fecha_dato']);
        try {
            $repo->guardar($d, $previa ? (int) $previa['id_afirmacion'] : null,
                $d['estado_evidencia'] === 'Corroborado por fuentes independientes' ? $segunda : null);
            header('Location: ?p=detalle&tipo=' . urlencode($d['sujeto_tipo']) . '&id=' . (int) $d['sujeto_id'] . '&ok=1');
            exit;
        } catch (PDOException | RuntimeException $error) {
            $errores[] = 'La base rechazó el guardado: ' . $error->getMessage();
        }
    }
}
$etiqueta = fn ($f) => ($f['codigo'] ?? 'Oficial') . ' · ' . $f['titulo_documento'] . ' · dato: ' . ($f['fecha_dato'] ?? 'sin fecha');
?>
<h1>P4 · <?= $previa ? 'Corregir afirmación (creará la versión ' . ($previa['version'] + 1) . ')' : 'Registrar afirmación' ?></h1>
<?php if ($errores): ?><div class="error"><?= implode('<br>', array_map('e', $errores)) ?></div><?php endif ?>
<form method="post" class="panel">
<input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
<label>Sujeto *</label>
<select name="sujeto" required <?= $previa ? 'disabled' : '' ?>><option value="">— Seleccione —</option>
<?php foreach ($sujetos as $k => $n): ?><option value="<?= e($k) ?>" <?= $k === $sujeto ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach ?>
</select>
<label>Atributo *</label><input name="atributo" maxlength="60" value="<?= e($d['atributo']) ?>" required <?= $previa ? 'readonly' : '' ?>>
<label>Valor *</label><textarea name="valor" required><?= e($d['valor']) ?></textarea>
<label>Texto literal de la fuente *</label><textarea name="texto_literal" required><?= e($d['texto_literal']) ?></textarea>
<label>Fuente *</label>
<select name="id_fuente" required><option value="">— Sin fuente —</option>
<?php foreach ($fuentes as $f): ?><option value="<?= e($f['id_fuente']) ?>" <?= $d['id_fuente'] == $f['id_fuente'] ? 'selected' : '' ?>><?= e($etiqueta($f)) ?></option><?php endforeach ?>
</select>
<label>Estado de evidencia *</label>
<select name="estado_evidencia" required><option value="">— Seleccione —</option>
<?php foreach (EVIDENCIAS as $ev): ?><option <?= $d['estado_evidencia'] === $ev ? 'selected' : '' ?>><?= e($ev) ?></option><?php endforeach ?>
</select>
<label>Segunda fuente (solo para «Corroborado por fuentes independientes»)</label>
<select name="segunda"><option value="">— Ninguna —</option>
<?php foreach ($fuentes as $f): ?><option value="<?= e($f['id_fuente']) ?>" <?= $segunda == $f['id_fuente'] ? 'selected' : '' ?>><?= e($etiqueta($f)) ?></option><?php endforeach ?>
</select>
<p><small>La vigencia se calcula sola según la fecha del dato (12 meses).</small></p>
<button><?= $previa ? 'Guardar versión nueva' : 'Guardar' ?></button>
</form>
