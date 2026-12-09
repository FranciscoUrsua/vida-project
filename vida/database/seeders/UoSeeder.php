<?php

namespace Database\Seeders;

use App\Models\UnidadOrganizativa;
use Database\Seeders\Concerns\SoloFueraDeProduccion;
use Illuminate\Database\Seeder;

/**
 * Seeder de Unidades Organizativas — estructura mínima para desarrollo.
 *
 * Crea una jerarquía de ejemplo que refleja la estructura real del
 * Ayuntamiento de Madrid descrita en docs/modulo-usuarios-permisos.md § 1.2:
 *
 *   Ayuntamiento de Madrid (raíz)
 *   └── Área de Gobierno de Políticas Sociales
 *       └── Dirección General de Servicios Sociales
 *           └── Departamento de Atención Primaria
 *               ├── CSS Arganzuela
 *               └── CSS Retiro
 *
 * Datos de ejemplo (tipo c, nunca en producción). El catálogo de tipos de UO lo carga
 * `TiposUnidadOrganizativaSeeder` (tipo a, DS-2026-12-07-02).
 */
class UoSeeder extends Seeder
{
    use SoloFueraDeProduccion;

    /**
     * Crea los tipos de UO y la estructura mínima de ejemplo.
     */
    public function run(): void
    {
        $this->call(TiposUnidadOrganizativaSeeder::class);
        $this->crearEstructura();
    }

    /**
     * Crea la jerarquía de UO de ejemplo para desarrollo.
     */
    private function crearEstructura(): void
    {
        // Nodo raíz
        $ayuntamiento = UnidadOrganizativa::firstOrCreate(
            ['nombre' => 'Ayuntamiento de Madrid', 'tipo' => 'ayuntamiento'],
            ['parent_id' => null, 'activa' => true]
        );

        // Área de Gobierno
        $areaGobierno = UnidadOrganizativa::firstOrCreate(
            ['nombre' => 'Área de Gobierno de Políticas Sociales, Familia e Igualdad', 'tipo' => 'area_gobierno'],
            ['parent_id' => $ayuntamiento->id, 'activa' => true]
        );

        // Dirección General
        $dgServicios = UnidadOrganizativa::firstOrCreate(
            ['nombre' => 'Dirección General de Servicios Sociales', 'tipo' => 'dg'],
            ['parent_id' => $areaGobierno->id, 'activa' => true]
        );

        // Dirección General
        $dgIgualdad = UnidadOrganizativa::firstOrCreate(
            ['nombre' => 'Dirección General de Igualdad', 'tipo' => 'dg'],
            ['parent_id' => $areaGobierno->id, 'activa' => true]
        );

        // Dirección General
        $dgMayores = UnidadOrganizativa::firstOrCreate(
            ['nombre' => 'Dirección General de Mayores', 'tipo' => 'dg'],
            ['parent_id' => $areaGobierno->id, 'activa' => true]
        );

        // Departamento
        $deptoAtencion = UnidadOrganizativa::firstOrCreate(
            ['nombre' => 'Departamento de Atención Primaria', 'tipo' => 'departamento'],
            ['parent_id' => $dgServicios->id, 'activa' => true]
        );

        // Distritos
        $disArganzuela = UnidadOrganizativa::firstOrCreate(
            ['nombre' => 'Arganzuela', 'tipo' => 'distrito'],
            ['parent_id' => $ayuntamiento->id, 'activa' => true]
        );

        $disRetiro = UnidadOrganizativa::firstOrCreate(
            ['nombre' => 'Retiro', 'tipo' => 'distrito'],
            ['parent_id' => $ayuntamiento->id, 'activa' => true]
        );

        // Centros
        UnidadOrganizativa::firstOrCreate(
            ['nombre' => 'Centro de Servicios Sociales Arganzuela', 'tipo' => 'centro'],
            ['parent_id' => $disArganzuela->id, 'activa' => true]
        );

        UnidadOrganizativa::firstOrCreate(
            ['nombre' => 'Centro de Servicios Sociales Retiro', 'tipo' => 'centro'],
            ['parent_id' => $disRetiro->id, 'activa' => true]
        );

        $this->command->info('✓ Estructura de UO de ejemplo creada (Ayuntamiento → Área → DG → Departamento → 2 Centros).');
    }
}
