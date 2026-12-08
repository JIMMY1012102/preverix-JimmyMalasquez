<?php
/** Llama al modelo. Solo propone: no escribe en la base ni asigna estados. */
class ExtractorServicio
{
    public const ATRIBUTOS = ['titulo', 'familia', 'nivel', 'sede', 'funcion', 'vinculo', 'canal', 'experiencia'];

    /** Esquema obligatorio de la sección 3.1 del Documento 4. */
    public static function esquema(): array
    {
        $texto = ['type' => 'string'];
        $campos = [
            'sujeto_tipo' => ['type' => 'string', 'enum' => ['organizacion', 'cargo', 'persona']],
            'sujeto' => $texto,
            'atributo' => ['type' => 'string', 'enum' => self::ATRIBUTOS],
            'valor' => $texto,
            'texto_literal' => $texto,
            'idioma' => ['type' => 'string', 'enum' => ['es', 'en']],
            'traduccion_es' => ['type' => ['string', 'null']],
            'es_inferencia' => ['type' => 'boolean'],
            'es_vacante' => ['type' => 'boolean'],
        ];
        return ['type' => 'object', 'additionalProperties' => false,
            'required' => ['afirmaciones', 'instrucciones_detectadas'],
            'properties' => [
                'afirmaciones' => ['type' => 'array', 'items' => ['type' => 'object',
                    'additionalProperties' => false, 'properties' => $campos, 'required' => array_keys($campos)]],
                'instrucciones_detectadas' => ['type' => 'array', 'items' => $texto],
            ]];
    }

    public static function entorno(): array
    {
        $archivo = dirname(__DIR__, 3) . '/.env';
        $env = [];
        foreach (is_file($archivo) ? file($archivo, FILE_IGNORE_NEW_LINES) : [] as $linea) {
            if ($linea !== '' && $linea[0] !== '#' && str_contains($linea, '=')) {
                [$k, $v] = explode('=', $linea, 2);
                $env[trim($k)] = trim($v, " \t\r\"'");
            }
        }
        return $env;
    }

    /** Toma la versión más alta de prompts/extractor_vN.md (solo la sección para el modelo). */
    public static function prompt(): array
    {
        $archivos = glob(dirname(__DIR__, 3) . '/prompts/extractor_v*.md');
        if (!$archivos) {
            throw new RuntimeException('No existe prompts/extractor_v1.md.');
        }
        natsort($archivos);
        $archivo = end($archivos);
        $partes = explode('## Instrucciones para el modelo', file_get_contents($archivo), 2);
        $cuerpo = trim($partes[1] ?? '');
        if ($cuerpo === '' || str_contains($cuerpo, 'ESCRIBE AQUÍ')) {
            throw new RuntimeException('Falta redactar la sección «Instrucciones para el modelo» en ' . basename($archivo) . '.');
        }
        return [basename($archivo), $cuerpo];
    }

    /** INV-7: el texto va delimitado como dato, separado de las instrucciones. */
    public function extraer(string $textoFuente): string
    {
        $env = self::entorno();
        [, $instrucciones] = self::prompt();
        $dato = "<<<FUENTE>>>\n" . str_replace(['<<<', '>>>'], ['« ', ' »'], $textoFuente) . "\n<<<FIN_FUENTE>>>";

        if (empty($env['GEMINI_API_KEY']) && empty($env['GROQ_API_KEY'])) {
            throw new RuntimeException('Falta GEMINI_API_KEY en el archivo .env.');
        }
        if (!empty($env['GEMINI_API_KEY'])) {
            $base = $env['GEMINI_URL'] ?? 'https://generativelanguage.googleapis.com/v1beta/models';
            [$codigo, $r] = $this->enviar(
                $base . '/' . rawurlencode($env['GEMINI_MODEL'] ?? 'gemini-3.8-flash') . ':generateContent',
                ['x-goog-api-key: ' . $env['GEMINI_API_KEY']],
                ['systemInstruction' => ['parts' => [['text' => $instrucciones]]],
                 'contents' => [['role' => 'user', 'parts' => [['text' => $dato]]]],
                 'generationConfig' => ['temperature' => 0, 'responseMimeType' => 'application/json',
                    'responseJsonSchema' => self::esquema()]]);
            if ($codigo === 200) {
                return implode('', array_column($r['candidates'][0]['content']['parts'] ?? [], 'text'));
            }
            if ($codigo !== 429 || empty($env['GROQ_API_KEY'])) {
                throw new RuntimeException("Gemini respondió $codigo: " . ($r['error']['message'] ?? 'sin detalle'));
            }
        }
        // Contingencia (declarar en la bitácora): Groq con el mismo esquema
        [$codigo, $r] = $this->enviar('https://api.groq.com/openai/v1/chat/completions',
            ['Authorization: Bearer ' . $env['GROQ_API_KEY']],
            ['model' => $env['GROQ_MODEL'] ?? '', 'temperature' => 0, 'response_format' => ['type' => 'json_object'],
             'messages' => [
                ['role' => 'system', 'content' => $instrucciones . "\n\nResponde en JSON con este esquema:\n" . json_encode(self::esquema())],
                ['role' => 'user', 'content' => $dato]]]);
        if ($codigo !== 200) {
            throw new RuntimeException("Groq respondió $codigo: " . ($r['error']['message'] ?? 'sin detalle'));
        }
        return $r['choices'][0]['message']['content'] ?? '';
    }

    private function enviar(string $url, array $cabeceras, array $cuerpo): array
    {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $cabeceras),
            CURLOPT_POSTFIELDS => json_encode($cuerpo, JSON_UNESCAPED_UNICODE)]);
        $r = curl_exec($c);
        if ($r === false) {
            throw new RuntimeException('No se pudo conectar con la API: ' . curl_error($c));
        }
        return [curl_getinfo($c, CURLINFO_RESPONSE_CODE), json_decode($r, true) ?? []];
    }
}
