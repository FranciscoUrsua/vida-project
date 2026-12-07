<?php

namespace Database\Seeders;

use App\Models\UnidadOrganizativa;
use Illuminate\Database\Seeder;
use Modules\Organizacion\Models\Configuracion;

/**
 * UO raíz de una instalación nueva, con el nombre de `configuracion.nombre_organizacion`.
 *
 * Los tipos de centro necesitan una UO funcional (columna obligatoria) y en una instalación
 * nueva no hay ninguna UO cuando se cargan los datos iniciales (DS-2026-12-07-02, opción A).
 * Si ya existe alguna UO, aunque esté dada de baja, no hace nada: la estructura es de la
 * organización y se configura en el backoffice.
 */
class UnidadOrganizativaRaizSeeder extends Seeder
{
    public function run(): void
    {
        if (UnidadOrganizativa::withTrashed()->exists()) {
            return;
        }

        $nombre = Configuracion::where('clave', 'nombre_organizacion')->value('valor');

        UnidadOrganizativa::create([
            'nombre' => filled($nombre) ? $nombre : 'Organización',
            'tipo' => 'ayuntamiento',
            'parent_id' => null,
            'activa' => true,
        ]);
    }
}
