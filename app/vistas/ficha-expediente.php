<?php
$repo = new ExpedienteRepositorio();
$organizaciones = (new DirectorioRepositorio())->organizaciones();
$id = ctype_digit(campo($_GET, 'id')) ? (int) campo($_GET, 'id') : null;
$d = $id ? ($repo->buscar($id) ?: []) : [];
if (!$d) {
    $id = null;
}
$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (ExpedienteRepositorio::CAMPOS as $c => $nombre) {
        $d[$c] = campo($_POST, $c);
        if ($d[$c] === '') {
            $errores[] = "Falta el campo obligatorio: $nombre.";
        }
    }
    if (!$errores) {
        $nuevo = $repo->guardar($d, $id);
        header("Location: ?p=expediente&id=$nuevo&ok=1");
        exit;
    }
}
$largos = ['objetivo', 'oferta_proveedor', 'justificacion_profundidad', 'justificacion_modo_trabajo', 'justificacion_formato_entrega'];
?>
<h1>P1 · Ficha de expediente</h1>
<?php if (campo($_GET, 'ok')): ?><p class="ok">Expediente guardado.</p><?php endif ?>
<table>
<tr><th>N.º</th><th>Cliente</th><th>País</th><th>Objetivo</th><th></th></tr>
<?php foreach ($repo->todos() as $x): ?>
<tr><td><?= e($x['id_expediente']) ?></td><td><?= e($x['nombre_comercial']) ?></td><td><?= e($x['pais']) ?></td>
<td><?= e($x['objetivo']) ?></td><td><a href="?p=expediente&id=<?= e($x['id_expediente']) ?>">Ver / editar</a></td></tr>
<?php endforeach ?>
</table>
<a class="boton" href="?p=expediente">Nuevo expediente</a>
<h2><?= $id ? "Editar expediente N.º $id" : 'Crear expediente' ?></h2>
<?php if ($errores): ?><div class="error"><?= implode('<br>', array_map('e', $errores)) ?></div><?php endif ?>
<form method="post" class="panel">
<input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
<?php foreach (ExpedienteRepositorio::CAMPOS as $c => $nombre): ?>
<label for="<?= $c ?>"><?= e($nombre) ?> *</label>
<?php if ($c === 'id_organizacion'): ?>
<select name="<?= $c ?>" id="<?= $c ?>" required><option value="">— Seleccione —</option>
<?php foreach ($organizaciones as $o): ?>
<option value="<?= e($o['id_organizacion']) ?>" <?= ($d[$c] ?? '') == $o['id_organizacion'] ? 'selected' : '' ?>><?= e($o['nombre_comercial']) ?></option>
<?php endforeach ?>
</select>
<?php elseif (in_array($c, $largos, true)): ?>
<textarea name="<?= $c ?>" id="<?= $c ?>" rows="2" required><?= e($d[$c] ?? '') ?></textarea>
<?php else: ?>
<input name="<?= $c ?>" id="<?= $c ?>" value="<?= e($d[$c] ?? '') ?>" required>
<?php endif ?>
<?php endforeach ?>
<button>Guardar expediente</button>
</form>
