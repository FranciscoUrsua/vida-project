<?php

namespace Modules\Centro\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Centro\Support\MigracionTipoCentro;

/**
 * Tipos de centro base, uno por clave del catálogo `centro.tipo`.
 *
 * Pasan a dato institucional de tipo (a) porque las prestaciones de la Guía se enlazan a
 * ellos por código (DS-2026-12-07-01, punto 3). Sin ellos, `PrestacionesSeeder` crea las
 * prestaciones sin tipos de centro y no lo corrige al volver a lanzarse. Necesita la UO
 * raíz (`UnidadOrganizativaRaizSeeder`): los tipos cuya UO funcional prevista no existe
 * quedan colgados de ella y `adm_sistema` la cambia después en la ficha del tipo.
 * Solo crea los tipos que faltan.
 */
class TiposCentroSeeder extends Seeder
{
    public function run(MigracionTipoCentro $migracion): void
    {
        $migracion->ejecutar();
    }
}
