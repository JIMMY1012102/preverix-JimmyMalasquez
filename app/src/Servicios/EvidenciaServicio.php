<?php
class EvidenciaServicio
{
    /** INV-4 / INV-5: sin fecha del dato o con más de 12 meses => vigencia pendiente. */
    public static function vigencia(?string $fechaDato): string
    {
        return $fechaDato !== null && $fechaDato >= date('Y-m-d', strtotime('-12 months'))
            ? 'Vigente con evidencia' : 'Vigencia pendiente';
    }

    /** Devuelve los errores de una afirmación propuesta. $fuentes va indexado por id. */
    public static function validar(array $d, ?int $segunda, array $fuentes): array
    {
        $errores = [];
        $fuente = $fuentes[$d['id_fuente']] ?? null;
        if ($fuente === null) {
            $errores[] = 'INV-1: seleccione una fuente. Una afirmación sin fuente no se guarda.';
        }
        foreach (['atributo' => 'Atributo', 'valor' => 'Valor', 'texto_literal' => 'Texto literal'] as $c => $n) {
            if ($d[$c] === '') {
                $errores[] = "Falta el campo: $n.";
            }
        }
        if (!in_array($d['estado_evidencia'], EVIDENCIAS, true)) {
            $errores[] = 'Seleccione un estado de evidencia.';
        }
        if ($fuente && $d['estado_evidencia'] === 'Confirmado por el cliente' && !$fuente['es_oficial']) {
            $errores[] = '«Confirmado por el cliente» exige una fuente oficial.';
        }
        if ($fuente && !$fuente['es_simulada'] && $d['sujeto_tipo'] !== 'organizacion') {
            $errores[] = 'Un cargo o persona simulados no pueden atribuirse a una fuente real.';
        }
        if ($d['estado_evidencia'] === 'Corroborado por fuentes independientes') {
            $otra = $fuentes[$segunda] ?? null;
            $origen = fn ($f) => $f['dominio_origen'] ?: $f['organizacion_emisora'];
            if (!$fuente || !$otra || $origen($fuente) === $origen($otra)) {
                $errores[] = 'Para corroborar se necesita una segunda fuente de origen distinto.';
            }
        }
        return $errores;
    }
}
