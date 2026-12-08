<?php
/** Único punto de escritura de afirmaciones. */
class AfirmacionRepositorio
{
    private const BASE = 'SELECT a.*, f.codigo AS codigo_fuente, f.titulo_documento, f.url,
        f.fecha_dato, f.fecha_consulta, f.organizacion_emisora
        FROM afirmacion a JOIN fuente f ON f.id_fuente = a.id_fuente';

    public function vigentes(): array
    {
        return consulta(self::BASE . ' WHERE a.es_historico = 0 ORDER BY a.sujeto_tipo, a.sujeto_id, a.atributo')->fetchAll();
    }

    public function deSujeto(string $tipo, int $id): array
    {
        return consulta(self::BASE . ' WHERE a.sujeto_tipo = ? AND a.sujeto_id = ? ORDER BY a.atributo, a.version DESC, a.id_afirmacion',
            [$tipo, $id])->fetchAll();
    }

    public function buscar(int $id): array|false
    {
        return consulta(self::BASE . ' WHERE a.id_afirmacion = ?', [$id])->fetch();
    }

    public function fuentesAdicionales(int $id): array
    {
        return consulta('SELECT f.* FROM afirmacion_fuente af JOIN fuente f ON f.id_fuente = af.id_fuente
            WHERE af.id_afirmacion = ?', [$id])->fetchAll();
    }

    public function fuentes(): array
    {
        return consulta('SELECT * FROM fuente ORDER BY id_fuente')->fetchAll();
    }

    /** INV-6: nunca cambia el valor; marca la versión anterior e inserta una nueva. */
    public function guardar(array $d, ?int $idAnterior, ?int $idSegunda): int
    {
        $pdo = conexion();
        $pdo->beginTransaction();
        try {
            $version = 1;
            $codigo = null;
            $sujetoTexto = null;
            if ($idAnterior !== null) {
                $previa = consulta('SELECT * FROM afirmacion WHERE id_afirmacion = ? FOR UPDATE', [$idAnterior])->fetch();
                if (!$previa || $previa['es_historico']) {
                    throw new RuntimeException('Esa versión ya no es la actual. Vuelva a abrir el detalle.');
                }
                consulta("UPDATE afirmacion SET es_historico = 1, estado_vigencia = 'Histórico' WHERE id_afirmacion = ?", [$idAnterior]);
                $version = $previa['version'] + 1;
                $codigo = $previa['codigo'];
                $sujetoTexto = $previa['sujeto_texto'];
            }
            $simulada = consulta('SELECT es_simulada FROM fuente WHERE id_fuente = ?', [$d['id_fuente']])->fetchColumn();
            if ($simulada && $codigo === null) {
                $codigo = 'DEMO-A-' . strtoupper(bin2hex(random_bytes(3)));
            }
            consulta('INSERT INTO afirmacion (codigo, sujeto_tipo, sujeto_id, atributo, valor, texto_literal, id_fuente,
                estado_evidencia, estado_vigencia, version, id_afirmacion_anterior, sujeto_texto) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                [$codigo, $d['sujeto_tipo'], $d['sujeto_id'], $d['atributo'], $d['valor'], $d['texto_literal'],
                 $d['id_fuente'], $d['estado_evidencia'], $d['estado_vigencia'], $version, $idAnterior, $sujetoTexto]);
            $id = (int) $pdo->lastInsertId();
            if ($idSegunda !== null) {
                consulta('INSERT INTO afirmacion_fuente (id_afirmacion, id_fuente) VALUES (?, ?)', [$id, $idSegunda]);
            }
            $pdo->commit();
            return $id;
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }
}
