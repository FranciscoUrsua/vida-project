<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catálogo de tipos de unidad organizativa.
 *
 * Dato institucional de tipo (a): entra en `DatosInicialesSeeder`. Sin él, el formulario de UO
 * del backoffice no ofrece ningún tipo y no se puede crear la estructura (DS-2026-12-07-02).
 * Solo crea lo que falta, por código: no sobrescribe lo cambiado a mano.
 */
class TiposUnidadOrganizativaSeeder extends Seeder
{
    /** @var list<array{codigo: string, nombre: string}> */
    public const TIPOS = [
        ['codigo' => 'ayuntamiento', 'nombre' => 'Ayuntamiento'],
        ['codigo' => 'area_gobierno', 'nombre' => 'Área de Gobierno'],
        ['codigo' => 'coordinacion', 'nombre' => 'Coordinación General'],
        ['codigo' => 'distrito', 'nombre' => 'Distrito'],
        ['codigo' => 'dg', 'nombre' => 'Dirección General'],
        ['codigo' => 'sg', 'nombre' => 'Subdirección General'],
        ['codigo' => 'servicio', 'nombre' => 'Servicio'],
        ['codigo' => 'departamento', 'nombre' => 'Departamento'],
        ['codigo' => 'centro', 'nombre' => 'Centro'],
    ];

    public function run(): void
    {
        $existentes = DB::table('tipos_unidad_organizativa')->pluck('codigo')->all();

        foreach (self::TIPOS as $tipo) {
            if (in_array($tipo['codigo'], $existentes, true)) {
                continue;
            }

            DB::table('tipos_unidad_organizativa')->insert($tipo + ['created_at' => now(), 'updated_at' => now()]);
        }
    }
}
