<?php
class ExpedienteRepositorio
{
    public const CAMPOS = [
        'id_organizacion' => 'Cliente', 'pais' => 'País', 'oferta_proveedor' => 'Oferta del proveedor',
        'objetivo' => 'Objetivo', 'sector' => 'Sector', 'relacion_actual' => 'Relación actual',
        'area_interes' => 'Área de interés', 'ruta' => 'Ruta', 'hito_exito' => 'Hito de éxito',
        'idiomas_busqueda' => 'Idiomas de búsqueda', 'profundidad' => 'Profundidad',
        'justificacion_profundidad' => 'Justificación de la profundidad', 'modo_trabajo' => 'Modo de trabajo',
        'justificacion_modo_trabajo' => 'Justificación del modo de trabajo', 'formato_entrega' => 'Formato de entrega',
        'justificacion_formato_entrega' => 'Justificación del formato de entrega',
    ];

    public function todos(): array
    {
        return consulta('SELECT e.*, o.nombre_comercial FROM expediente e
            JOIN organizacion o ON o.id_organizacion = e.id_organizacion ORDER BY id_expediente')->fetchAll();
    }

    public function buscar(int $id): array|false
    {
        return consulta('SELECT * FROM expediente WHERE id_expediente = ?', [$id])->fetch();
    }

    public function guardar(array $d, ?int $id): int
    {
        // Los nombres de columna salen de la constante CAMPOS, nunca del usuario.
        $columnas = array_keys(self::CAMPOS);
        $valores = array_map(fn ($c) => $d[$c], $columnas);
        if ($id === null) {
            consulta('INSERT INTO expediente (' . implode(', ', $columnas) . ') VALUES ('
                . implode(', ', array_fill(0, count($columnas), '?')) . ')', $valores);
            return (int) conexion()->lastInsertId();
        }
        $valores[] = $id;
        consulta('UPDATE expediente SET ' . implode(' = ?, ', $columnas) . ' = ? WHERE id_expediente = ?', $valores);
        return $id;
    }
}
