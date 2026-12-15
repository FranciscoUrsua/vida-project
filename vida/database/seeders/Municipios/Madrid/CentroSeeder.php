<?php

namespace Database\Seeders\Municipios\Madrid;

use App\Models\UnidadOrganizativa;
use Database\Seeders\Concerns\SoloFueraDeProduccion;
use Illuminate\Database\Seeder;
use Modules\Centro\Database\Seeders\CatalogosCentroSeeder;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\Red;
use Modules\Centro\Models\SegmentoPoblacion;
use Modules\Centro\Models\TipoCentro;
use RuntimeException;

/**
 * Seeder del módulo Centro.
 *
 * Datos de ejemplo (tipo c, nunca en producción). Siembra:
 * 1-3. Los catálogos base, con `CatalogosCentroSeeder` (tipo a).
 * 4. Los tipos de centro no los crea: vienen del paquete del municipio, que se carga antes
 *    (`php artisan vida:municipio:cargar madrid`; separación del municipio de Madrid, tarea 2.8).
 * 5. Tres centros de ejemplo, cada uno con su UO instrumental (RN-14):
 *    - Albergue Municipal San Isidro (personas sin hogar) — en Red de Albergues
 *    - Albergue Municipal Vallecas (personas sin hogar)  — en Red de Albergues
 *    - Centro de Día Retiro (personas mayores)           — sin red, segmento distinto
 * 6. Una red de ejemplo que agrupa los dos albergues.
 *
 * Seeder idempotente: usa firstOrCreate en todos los registros.
 *
 * Ejecución directa:
 *   php artisan db:seed --class=Database\\Seeders\\Municipios\\Madrid\\CentroSeeder
 */
class CentroSeeder extends Seeder
{
    use SoloFueraDeProduccion;

    /**
     * Crea o actualiza los centros de ejemplo con su configuración.
     *
     * @return void
     */
    public function run(): void
    {
        $this->call(CatalogosCentroSeeder::class);

        $segmentos = array_map(
            fn (array $def): SegmentoPoblacion => SegmentoPoblacion::where('slug', $def['slug'])->firstOrFail(),
            CatalogosCentroSeeder::SEGMENTOS,
        );
        $this->sembrarCentrosYRed($segmentos);
    }

    // -------------------------------------------------------------------------
    // Centros y red
    // -------------------------------------------------------------------------

    /**
     * Crea tres centros de ejemplo y una red que agrupa los dos albergues.
     *
     * @param array<string, SegmentoPoblacion> $segmentos
     */
    private function sembrarCentrosYRed(array $segmentos): void
    {
        // Cada centro tiene su propia UO (RN-14), colgada del Departamento de Atención Primaria
        $uoDepartamento = UnidadOrganizativa::where('nombre', 'Departamento de Atención Primaria')->first();
        $uoDe = fn (string $nombre): ?int => UnidadOrganizativa::firstOrCreate(
            ['nombre' => $nombre],
            ['tipo' => 'centro', 'parent_id' => $uoDepartamento?->id, 'activa' => true],
        )->id;
        $tipo = fn (string $codigo): TipoCentro => TipoCentro::where('codigo', $codigo)->first()
            ?? throw new RuntimeException("No existe el tipo de centro «{$codigo}»: carga antes el paquete del municipio (php artisan vida:municipio:cargar madrid).");

        // ---- Centro 1: Albergue Municipal San Isidro ----------------------------
        $albergueSanIsidro = Centro::firstOrCreate(
            ['nombre' => 'Albergue Municipal San Isidro'],
            [
                'tipo_centro_id' => $tipo('albergue')->id,
                'nombre_corto' => 'Albergue San Isidro',
                'tipo_gestion' => 'municipal_directo',
                'unidad_organizativa_id' => $uoDe('Albergue Municipal San Isidro'),
                'direccion_texto' => 'Calle Mesón de Paredes, 2',
                'direccion_normalizada' => false,
                'codigo_postal' => '28012',
                'municipio' => 'Madrid',
                'telefono' => '915 000 001',
                'email' => 'albergue.sanisidro@madrid.es',
                'activo' => true,
                'fecha_alta' => '2020-01-01',
                'notas' => 'Centro de referencia de acogida nocturna y atención a personas sin hogar.',
            ]
        );
        // El público destinatario es del tipo, no del centro (docs/modulo-tipo-centro.md §4)
        $tipo('albergue')->segmentos()->syncWithoutDetaching([$segmentos['personas_sin_hogar']->id]);

        // ---- Centro 2: Albergue Municipal Vallecas ------------------------------
        $albergueVallecas = Centro::firstOrCreate(
            ['nombre' => 'Albergue Municipal Vallecas'],
            [
                'tipo_centro_id' => $tipo('albergue')->id,
                'nombre_corto' => 'Albergue Vallecas',
                'tipo_gestion' => 'municipal_concertado',
                'unidad_organizativa_id' => $uoDe('Albergue Municipal Vallecas'),
                'direccion_texto' => 'Avenida de la Albufera, 89',
                'direccion_normalizada' => false,
                'codigo_postal' => '28038',
                'municipio' => 'Madrid',
                'telefono' => '915 000 002',
                'email' => 'albergue.vallecas@madrid.es',
                'activo' => true,
                'fecha_alta' => '2021-06-01',
                'notas' => 'Centro concertado de acogida nocturna para el distrito de Vallecas.',
            ]
        );

        // ---- Centro 3: Centro de Día Retiro (personas mayores) -----------------
        $centroDiaRetiro = Centro::firstOrCreate(
            ['nombre' => 'Centro de Día Retiro'],
            [
                'tipo_centro_id' => $tipo('centro_dia')->id,
                'nombre_corto' => 'CD Retiro',
                'tipo_gestion' => 'municipal_directo',
                'unidad_organizativa_id' => $uoDe('Centro de Día Retiro'),
                'direccion_texto' => 'Calle Ibiza, 45',
                'direccion_normalizada' => false,
                'codigo_postal' => '28009',
                'municipio' => 'Madrid',
                'telefono' => '915 000 003',
                'email' => 'centrodia.retiro@madrid.es',
                'activo' => true,
                'fecha_alta' => '2019-03-15',
                'notas' => 'Centro de atención diurna para personas mayores del distrito de Retiro.',
            ]
        );
        $tipo('centro_dia')->segmentos()->syncWithoutDetaching([$segmentos['personas_mayores']->id]);

        // ---- Red: agrupa los dos albergues --------------------------------------
        $redAlbergues = Red::firstOrCreate(
            ['nombre' => 'Red de Albergues Municipales'],
            [
                'nombre_corto' => 'Red Albergues',
                'descripcion' => 'Red que unifica la lista de espera y el pool de plazas de los albergues municipales de acogida nocturna.',
                'activa' => true,
                'fecha_alta' => '2021-06-01',
            ]
        );
        $redAlbergues->centros()->syncWithoutDetaching([
            $albergueSanIsidro->id,
            $albergueVallecas->id,
        ]);

        $this->command->info('✓ 3 centros de ejemplo creados (2 en Red de Albergues, 1 Centro de Día independiente).');
        $this->command->info('✓ Red de Albergues Municipales creada.');
    }
}
