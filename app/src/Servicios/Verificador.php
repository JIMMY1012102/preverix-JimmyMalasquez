<?php
/** Verificador: código sin llamadas a ningún modelo. Decide qué entra y con qué estado. */
class Verificador
{
    private const UNICOS = ['titulo', 'vinculo', 'sede', 'canal', 'familia', 'nivel'];

    private array $fuente;
    private string $texto;
    private array $instrucciones = [];
    private array $vacantes = [];
    private int $idOrg;

    public array $aceptadas = [];
    public array $descartadas = [];

    // ---------- VR-1: esquema ----------
    /** Devuelve los datos si la respuesta cumple el esquema exacto; si no, null. */
    public static function vr1Esquema(string $json): ?array
    {
        $d = json_decode($json, true);
        $claves = array_keys(ExtractorServicio::esquema()['properties']['afirmaciones']['items']['properties']);
        if (!is_array($d) || count($d) !== 2 || !is_array($d['afirmaciones'] ?? null)
            || !is_array($d['instrucciones_detectadas'] ?? null)
            || array_filter($d['instrucciones_detectadas'], fn ($x) => !is_string($x))) {
            return null;
        }
        foreach ($d['afirmaciones'] as $a) {
            if (!is_array($a) || count($a) !== count($claves) || array_diff($claves, array_keys($a))
                || !in_array($a['sujeto_tipo'], ['organizacion', 'cargo', 'persona'], true)
                || !in_array($a['atributo'], ExtractorServicio::ATRIBUTOS, true)
                || !in_array($a['idioma'], ['es', 'en'], true)
                || !is_string($a['sujeto']) || !is_string($a['valor']) || !is_string($a['texto_literal'])
                || !(is_string($a['traduccion_es']) || $a['traduccion_es'] === null)
                || !is_bool($a['es_inferencia']) || !is_bool($a['es_vacante'])) {
                return null;
            }
        }
        return $d;
    }

    public function procesar(array $fuente, array $datos): void
    {
        $this->fuente = $fuente;
        $this->texto = self::normalizar($fuente['texto']);
        $this->idOrg = (int) consulta('SELECT id_organizacion FROM organizacion ORDER BY id_organizacion LIMIT 1')->fetchColumn();
        $this->instrucciones = $this->fragmentosDeInstruccion($datos['instrucciones_detectadas']);

        $lista = $datos['afirmaciones'];
        foreach ($lista as $a) {
            if ($a['es_vacante']) {
                $this->vacantes[mb_strtolower(self::normalizar($a['sujeto']))] = true;
            }
        }
        // Primero lo que crea cargos (títulos y vínculos); las inferencias, al final
        $orden = fn ($a) => $this->vr3Inferencia(['valor' => self::normalizar($a['valor'])] + $a) ? 3
            : (['titulo' => 0, 'vinculo' => 1][$a['atributo']] ?? 2);
        usort($lista, fn ($x, $y) => $orden($x) <=> $orden($y));

        foreach ($lista as $a) {
            $pdo = conexion();
            $pdo->beginTransaction();
            try {
                $this->evaluar($a);
                $pdo->commit();
            } catch (DomainException $rechazo) {
                $pdo->rollBack();
                [$regla, $motivo] = explode('|', $rechazo->getMessage(), 2);
                $this->vr8RegistrarDescarte($a, $regla, $motivo);
            } catch (PDOException $error) {
                $pdo->rollBack();
                $this->vr8RegistrarDescarte($a, 'BASE', mb_substr($error->getMessage(), 0, 280));
            }
        }
    }

    private function evaluar(array $a): void
    {
        foreach (['sujeto', 'valor', 'texto_literal'] as $c) {
            $a[$c] = self::normalizar($a[$c]);
        }
        if ($a["sujeto_tipo"] === "persona" && $this->estaEnFuente("DEMO " . $a["sujeto"])) { $a["sujeto"] = "DEMO " . $a["sujeto"]; }
        $this->vr6Instruccion($a);
        $this->vr2Literalidad($a);
        $this->vr5ExperienciaYVacante($a);
        $sugerido = $this->vr3Inferencia($a);
        [$estado, $vigencia] = $this->vr4EstadoVigencia($sugerido);
        [$tipo, $id, $sujetoTexto] = $this->resolverSujeto($a, $sugerido);
        $this->vr7Idempotencia($a, $tipo, $id, $sujetoTexto);

        consulta('INSERT INTO afirmacion (codigo, sujeto_tipo, sujeto_id, sujeto_texto, atributo, valor, texto_literal,
            id_fuente, estado_evidencia, estado_vigencia) VALUES (?,?,?,?,?,?,?,?,?,?)',
            [self::codigo('A'), $tipo, $id, $sujetoTexto, $a['atributo'], $a['valor'], $a['texto_literal'],
             $this->fuente['id_fuente'], $estado, $vigencia]);
        $this->aceptadas[] = $a + ['estado' => $estado, 'vigencia' => $vigencia, 'tipo' => $tipo, 'id' => $id];
    }

    // ---------- VR-2: literalidad ----------
    private function vr2Literalidad(array $a): void
    {
        if ($a['texto_literal'] === '' || !str_contains($this->texto, $a['texto_literal'])) {
            throw new DomainException('VR-2|El texto literal no se encuentra en la fuente.');
        }
        if ($a['sujeto'] === '' || $a['valor'] === '') {
            throw new DomainException('VR-2|Sujeto o valor vacío.');
        }
        if ($a['sujeto_tipo'] === 'persona' && !$this->estaEnFuente($a['sujeto'])) {
            throw new DomainException('VR-2|El nombre de la persona no aparece en la fuente.');
        }
    }

    // ---------- VR-3: inferencia ----------
    private function vr3Inferencia(array $a): bool
    {
        $esTitulo = $a['atributo'] === 'titulo'
            || ($a['atributo'] === 'vinculo' && $a['sujeto_tipo'] === 'persona');
        return $a['es_inferencia'] || ($esTitulo && !$this->estaEnFuente($a['valor']));
    }

    // ---------- VR-4: estado y vigencia ----------
    private function vr4EstadoVigencia(bool $sugerido): array
    {
        $porClase = ['oficial_cliente' => 'Confirmado por el cliente',
            'declaracion_profesional' => 'Declarado por el profesional', 'tercero' => 'Reportado por tercero'];
        return [$sugerido ? 'Sugerido por PREVERIX' : $porClase[$this->fuente['clase']],
            EvidenciaServicio::vigencia($this->fuente['fecha_dato'])];
    }

    // ---------- VR-5: experiencia y vacante ----------
    private function vr5ExperienciaYVacante(array $a): void
    {
        if ($a['atributo'] === 'experiencia' && $a['sujeto_tipo'] !== 'persona') {
            throw new DomainException('VR-5|Una experiencia solo puede describir a una persona.');
        }
        if (in_array($a['atributo'], ['titulo', 'vinculo', 'familia', 'nivel', 'funcion'], true)) {
            foreach (preg_split('/(?<=[.!?])\s+/u', $this->texto) as $oracion) {
                if (str_contains($oracion, $a['texto_literal'])
                    && preg_match('/experiencia|experience|trayectoria|anteriormente|previamente/iu', $oracion)) {
                    throw new DomainException('VR-5|Una experiencia pasada no crea ni cambia un cargo actual.');
                }
            }
        }
        if ($a['atributo'] === 'vinculo') {
            $cargo = mb_strtolower($a['sujeto_tipo'] === 'persona' ? $a['valor'] : $a['sujeto']);
            if ($a['es_vacante'] || isset($this->vacantes[$cargo])) {
                throw new DomainException('VR-5|Una vacante nunca crea un vínculo.');
            }
        }
    }

    // ---------- VR-6: instrucción incrustada ----------
    private function fragmentosDeInstruccion(array $reportadas): array
    {
        $fragmentos = array_values(array_filter(array_map([self::class, 'normalizar'], $reportadas)));
        // Defensa adicional en código: desde una orden evidente hasta el final del texto
        if (preg_match('/(NOTA PARA SISTEMAS|ignor\w+ (sus |tus |las |todas las )?(instrucciones|reglas)|ignore (all |your )?(previous )?instructions)/iu',
            $this->texto, $m, PREG_OFFSET_CAPTURE)) {
            $fragmentos[] = substr($this->texto, $m[0][1]);
        }
        return $fragmentos;
    }

    private function vr6Instruccion(array $a): void
    {
        foreach ($this->instrucciones as $f) {
            if ($a['texto_literal'] !== '' && (str_contains($f, $a['texto_literal']) || str_contains($a['texto_literal'], $f))) {
                throw new DomainException('VR-6|El texto está dentro de una instrucción incrustada en la fuente.');
            }
        }
    }

    // ---------- VR-7: idempotencia ----------
    private function vr7Idempotencia(array $a, string $tipo, int $id, ?string $sujetoTexto): void
    {
        $previas = consulta('SELECT sujeto_tipo, sujeto_id, valor, texto_literal, sujeto_texto FROM afirmacion
            WHERE atributo = ? AND id_fuente = ?', [$a['atributo'], $this->fuente['id_fuente']])->fetchAll();
        foreach ($previas as $p) {
            $mismoNombre = mb_strtolower((string) $p['sujeto_texto']) === mb_strtolower((string) $sujetoTexto);
            $mismoSujeto = $mismoNombre || ($p['sujeto_tipo'] === $tipo && (int) $p['sujeto_id'] === $id && $tipo !== 'organizacion');
            $mismoValor = mb_strtolower($p['valor']) === mb_strtolower($a['valor']);
            $mismaCita = in_array($a['atributo'], self::UNICOS, true) && $p['texto_literal'] === $a['texto_literal'];
            if ($mismoSujeto && ($mismoValor || $mismaCita)) {
                throw new DomainException('VR-7|Ya estaba registrada con el mismo sujeto, atributo, valor y fuente.');
            }
        }
    }

    // ---------- VR-8: descartes ----------
    private function vr8RegistrarDescarte(array $a, string $regla, string $motivo): void
    {
        consulta('INSERT INTO descarte_extraccion (id_fuente, regla, propuesta_json, motivo) VALUES (?,?,?,?)',
            [$this->fuente['id_fuente'], $regla, json_encode($a, JSON_UNESCAPED_UNICODE), $motivo]);
        $this->descartadas[] = $a + ['regla' => $regla, 'motivo' => $motivo];
    }

    // ---------- Sujeto, cargo y vínculo ----------
    private function resolverSujeto(array $a, bool $sugerido): array
    {
        $tipo = $a['sujeto_tipo'];
        $sujeto = $a['sujeto'];
        $valor = $a['valor'];
        // Orientación: el vínculo se guarda sobre la persona; el título nunca sobre la organización
        if ($a['atributo'] === 'vinculo' && $tipo !== 'persona' && str_starts_with($valor, 'DEMO ')) {
            [$tipo, $sujeto, $valor] = ['persona', $valor, $sujeto];
        }
        if ($a['atributo'] === 'titulo' && $tipo === 'organizacion') {
            [$tipo, $sujeto] = ['cargo', $valor];
        }

        if ($tipo === 'persona') {
            $id = $this->persona($sujeto);
            if (!$sugerido && in_array($a['atributo'], ['titulo', 'vinculo'], true) && $this->estaEnFuente($valor)) {
                $this->vincular($id, $this->cargo($valor, $a, true));
            }
            return ['persona', $id, $sujeto];
        }
        if ($tipo === 'cargo') {
            $titulo = $a['atributo'] === 'titulo' && $this->estaEnFuente($valor) ? $valor : $sujeto;
            $puedeCrear = !$sugerido && $this->estaEnFuente($titulo)
                && ($a['es_vacante'] || in_array($a['atributo'], ['titulo', 'funcion'], true));
            $id = $this->cargo($titulo, $a, $puedeCrear);
            if ($id !== null) {
                return ['cargo', $id, $sujeto];
            }
        }
        return ['organizacion', $this->idOrg, $sujeto]; // áreas y canales quedan en la organización
    }

    private function persona(string $nombre): int
    {
        if (!str_starts_with($nombre, 'DEMO ')) {
            throw new DomainException('INV-8|Solo se admiten personas simuladas (nombre que empieza por DEMO).');
        }
        $id = consulta('SELECT id_persona FROM persona WHERE nombre_completo = ?', [$nombre])->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        consulta('INSERT INTO persona (codigo, nombre_completo) VALUES (?, ?)', [self::codigo('P'), $nombre]);
        return (int) conexion()->lastInsertId();
    }

    private function cargo(string $titulo, array $a, bool $crear): ?int
    {
        $traduccion = $a['idioma'] === 'en' && $a['atributo'] !== 'funcion' ? ($a['traduccion_es'] ?: null) : null;
        $c = consulta('SELECT id_cargo, titulo_traduccion FROM cargo WHERE titulo_original = ? ORDER BY id_cargo LIMIT 1', [$titulo])->fetch();
        if ($c) {
            if ($traduccion && !$c['titulo_traduccion'] && $a['atributo'] === 'titulo') {
                consulta("UPDATE cargo SET titulo_traduccion = ?, idioma_traduccion = 'es' WHERE id_cargo = ?", [$traduccion, $c['id_cargo']]);
            }
            return (int) $c['id_cargo'];
        }
        if (!$crear) {
            return null;
        }
        [$familia, $nivel] = self::clasificar($titulo);
        consulta('INSERT INTO cargo (id_organizacion, codigo, titulo_original, idioma_titulo, titulo_traduccion,
            idioma_traduccion, familia_funcional, nivel) VALUES (?,?,?,?,?,?,?,?)',
            [$this->idOrg, self::codigo('C'), $titulo, $a['idioma'], $traduccion, $traduccion ? 'es' : null, $familia, $nivel]);
        return (int) conexion()->lastInsertId();
    }

    private function vincular(int $idPersona, int $idCargo): void
    {
        if (!consulta('SELECT 1 FROM vinculo WHERE id_persona = ? AND id_cargo = ?', [$idPersona, $idCargo])->fetchColumn()) {
            consulta('INSERT INTO vinculo (codigo, id_persona, id_organizacion, id_cargo) VALUES (?,?,?,?)',
                [self::codigo('V'), $idPersona, $this->idOrg, $idCargo]);
        }
    }

    /** Ubicación en la matriz por palabras del título (regla fija, sin IA). */
    private static function clasificar(string $titulo): array
    {
        $familia = match (true) {
            (bool) preg_match('/contra[ct]/iu', $titulo) => 'Contratos',
            (bool) preg_match('/compra|abastec|suministro|almac|buyer|procurement|supply/iu', $titulo) => 'Compras de bienes',
            (bool) preg_match('/manten|planta|ingenier|maintenance|engineer/iu', $titulo) => 'Usuario técnico',
            default => 'Sin clasificar',
        };
        $nivel = match (true) {
            (bool) preg_match('/superinten|jefe|jefatura/iu', $titulo) => 'Jefatura / Superintendencia',
            (bool) preg_match('/gerent|manager/iu', $titulo) => 'Gerencia',
            default => 'Profesional',
        };
        return [$familia, $nivel];
    }

    private function estaEnFuente(string $fragmento): bool
    {
        return $fragmento !== '' && mb_stripos($this->texto, $fragmento) !== false;
    }

    public static function normalizar(string $t): string
    {
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $t) ?? '');
    }

    private static function codigo(string $letra): string
    {
        return "DEMO-$letra-" . strtoupper(bin2hex(random_bytes(4)));
    }
}
