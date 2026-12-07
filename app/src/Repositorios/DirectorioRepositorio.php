<?php
class DirectorioRepositorio
{
    public function organizacion(): array
    {
        return consulta('SELECT * FROM organizacion ORDER BY id_organizacion LIMIT 1')->fetch();
    }

    public function organizaciones(): array
    {
        return consulta('SELECT * FROM organizacion ORDER BY nombre_comercial')->fetchAll();
    }

    public function alias(int $id): array
    {
        return consulta('SELECT alias, idioma FROM organizacion_alias WHERE id_organizacion = ?', [$id])->fetchAll();
    }

    public function cargos(): array
    {
        return consulta('SELECT * FROM cargo ORDER BY familia_funcional, nivel, titulo_original')->fetchAll();
    }

    public function personas(): array
    {
        return consulta('SELECT * FROM persona ORDER BY codigo')->fetchAll();
    }

    /** INV-3: el cargo y la persona solo se relacionan por el vínculo (cargo opcional). */
    public function vinculos(): array
    {
        return consulta('SELECT v.*, p.nombre_completo, p.codigo AS codigo_persona, c.titulo_original, s.nombre AS sede
            FROM vinculo v
            JOIN persona p ON p.id_persona = v.id_persona
            LEFT JOIN cargo c ON c.id_cargo = v.id_cargo
            LEFT JOIN sede s ON s.id_sede = v.id_sede')->fetchAll();
    }
}
