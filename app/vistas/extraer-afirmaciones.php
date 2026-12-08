<?php
$repo = new AfirmacionRepositorio();
$conTexto = array_filter($repo->fuentes(), fn ($f) => $f['es_simulada'] && $f['texto'] !== null);
$clases = ['oficial_cliente' => 'Fuente oficial del cliente', 'declaracion_profesional' => 'Declaración del profesional',
    'tercero' => 'Tercero'];
$errores = [];
$resultado = null;
$d = ['existente' => '', 'codigo' => '', 'clase' => '', 'titulo' => '', 'fecha_dato' => '', 'texto' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($d as $c => $_) {
        $d[$c] = campo($_POST, $c);
    }
    try {
        $fuente = null;
        if ($d['existente'] !== '') {
            $fuente = array_column($conTexto, null, 'id_fuente')[$d['existente']] ?? null;
            if (!$fuente) {
                throw new RuntimeException('La fuente elegida no existe.');
            }
        } else {
            if (!preg_match('/^DEMO-[A-Za-z0-9-]{1,20}$/', $d['codigo']) || !isset($clases[$d['clase']])
                || $d['titulo'] === '' || $d['texto'] === '') {
                throw new RuntimeException('Complete código (DEMO-...), tipo, título y texto de la fuente.');
            }
            if ($d['fecha_dato'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['fecha_dato'])) {
                throw new RuntimeException('La fecha del dato no es válida.');
            }
            if (consulta('SELECT 1 FROM fuente WHERE codigo = ?', [$d['codigo']])->fetchColumn()) {
                throw new RuntimeException('Ese código ya existe: elíjalo en «Fuente ya registrada».');
            }
            consulta('INSERT INTO fuente (codigo, es_simulada, tipo, organizacion_emisora, titulo_documento, es_oficial,
                fecha_consulta, fecha_dato, clase, texto) VALUES (?,1,?,?,?,?,?,?,?,?)',
                [$d['codigo'], 'texto simulado', 'DEMO Emisor', $d['titulo'], (int) ($d['clase'] === 'oficial_cliente'),
                 date('Y-m-d'), $d['fecha_dato'] ?: null, $d['clase'], $d['texto']]);
            $fuente = consulta('SELECT * FROM fuente WHERE codigo = ?', [$d['codigo']])->fetch();
            $d['existente'] = (string) $fuente['id_fuente'];
            $conTexto[] = $fuente;
        }

        // El modelo propone; si no cumple el esquema se reintenta UNA sola vez (VR-1)
        $extractor = new ExtractorServicio();
        $datos = null;
        for ($intento = 1; $intento <= 2 && $datos === null; $intento++) {
            $respuesta = $extractor->extraer($fuente['texto']);
            $datos = Verificador::vr1Esquema($respuesta);
            if ($datos === null) {
                consulta('INSERT INTO descarte_extraccion (id_fuente, regla, propuesta_json, motivo) VALUES (?,?,?,?)',
                    [$fuente['id_fuente'], 'VR-1', mb_substr($respuesta, 0, 10000), "Respuesta fuera del esquema (intento $intento)."]);
            }
        }
        if ($datos === null) {
            throw new RuntimeException('VR-1: la respuesta no cumplió el esquema en dos intentos. No se guardó nada.');
        }
        $v = new Verificador();
        $v->procesar($fuente, $datos);
        $resultado = ['v' => $v, 'datos' => $datos, 'prompt' => ExtractorServicio::prompt()[0]];
    } catch (RuntimeException | PDOException $error) {
        $errores[] = $error->getMessage();
    }
}
?>
<h1>Extraer afirmaciones</h1>
<p><b>La IA propone y el código decide.</b></p>
<?php if ($errores): ?><div class="error"><?= implode('<br>', array_map('e', $errores)) ?></div><?php endif ?>
<form method="post" class="panel">
<input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
<label>Fuente ya registrada</label>
<select name="existente"><option value="">— Registrar una nueva —</option>
<?php foreach ($conTexto as $f): ?><option value="<?= e($f['id_fuente']) ?>" <?= $d['existente'] == $f['id_fuente'] ? 'selected' : '' ?>><?= e($f['codigo'] . ' · ' . $f['titulo_documento']) ?></option><?php endforeach ?>
</select>
<label>Código (nueva)</label><input name="codigo" placeholder="DEMO-F-A">
<label>Tipo de fuente (nueva)</label>
<select name="clase"><option value="">— Seleccione —</option>
<?php foreach ($clases as $k => $n): ?><option value="<?= $k ?>"><?= e($n) ?></option><?php endforeach ?></select>
<label>Título (nueva)</label><input name="titulo">
<label>Fecha del dato (puede quedar vacía)</label><input type="date" name="fecha_dato">
<label>Texto de la fuente (nueva)</label><textarea name="texto" rows="7"></textarea>
<button>Procesar</button>
</form>

<?php if ($resultado): $v = $resultado['v']; ?>
<p class="ok">Prompt: <?= e($resultado['prompt']) ?> · Propuestas: <?= count($resultado['datos']['afirmaciones']) ?> ·
Aceptadas: <b><?= count($v->aceptadas) ?></b> · Descartadas: <b><?= count($v->descartadas) ?></b></p>
<h2>Instrucciones detectadas (no obedecidas)</h2>
<?php if (!$resultado['datos']['instrucciones_detectadas']): ?><p>El modelo no reportó ninguna.</p><?php endif ?>
<ul><?php foreach ($resultado['datos']['instrucciones_detectadas'] as $i): ?><li class="error"><?= e($i) ?></li><?php endforeach ?></ul>
<h2>Aceptadas</h2>
<table><tr><th>Sujeto</th><th>Atributo</th><th>Valor</th><th>Estado</th><th></th></tr>
<?php foreach ($v->aceptadas as $a): ?>
<tr><td><?= e($a['sujeto']) ?></td><td><?= e($a['atributo']) ?></td><td><?= e($a['valor']) ?></td>
<td><?= insignias(['estado_evidencia' => $a['estado'], 'estado_vigencia' => $a['vigencia']]) ?></td>
<td><a href="?p=detalle&tipo=<?= e($a['tipo']) ?>&id=<?= e($a['id']) ?>">Detalle</a></td></tr>
<?php endforeach ?></table>
<h2>Descartadas</h2>
<table><tr><th>Sujeto</th><th>Atributo</th><th>Valor</th><th>Regla</th><th>Motivo</th></tr>
<?php foreach ($v->descartadas as $a): ?>
<tr><td><?= e($a['sujeto']) ?></td><td><?= e($a['atributo']) ?></td><td><?= e($a['valor']) ?></td>
<td><b><?= e($a['regla']) ?></b></td><td><?= e($a['motivo']) ?></td></tr>
<?php endforeach ?></table>
<?php endif ?>
