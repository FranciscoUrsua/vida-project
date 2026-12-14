<?php

namespace Tests\Feature\Municipios;

use Database\Seeders\DatosInicialesSeeder;
use Database\Seeders\Municipios\MadridSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InstantaneaMunicipal;
use Tests\TestCase;

/**
 * `MadridSeeder` provisional (separación del municipio de Madrid, tarea 1.3).
 */
class MadridSeederTest extends TestCase
{
    use InstantaneaMunicipal;
    use RefreshDatabase;

    /** Instantánea de una instalación de Madrid tomada antes de la separación (paso 0, commit 01d9afec). */
    private const INSTANTANEA = 'tests/fixtures/municipios/instantanea-madrid-01d9afec.json';

    /** Día en que se tomó: las fechas de alta de los tipos de centro de la instantánea son las de ese día. */
    private const DIA_INSTANTANEA = '2026-12-14 12:00:00';

    /** TF-MUN-02 — El general más `MadridSeeder` dejan lo mismo que antes de la separación, y relanzarlo no duplica. */
    #[Test]
    public function tf_mun_02_madrid_seeder_completa_lo_de_hoy(): void
    {
        $this->travelTo(self::DIA_INSTANTANEA);
        /** @var array{recuentos: array<string, int>, datos: array<string, list<array<string, mixed>>>} $esperada */
        $esperada = json_decode((string) file_get_contents(base_path(self::INSTANTANEA)), true, flags: JSON_THROW_ON_ERROR);
        // La clave `codigo_ine` es nueva (tarea 2.6): no estaba en la instalación de antes
        $esperada['recuentos']['organizacion_configuracion']++;
        // `ciam` nacía inactiva porque la insertaba la migración 2026_09_30_100010 antes de que la
        // 2026_11_12_100006 desactivara el grupo; ahora la crea el seeder, como las otras 12 (DS-2026-12-14-09)
        foreach ($esperada['datos']['catalogos_sistema'] as $i => $fila) {
            if ($fila['grupo'] === 'centro.tipo' && $fila['clave'] === 'ciam') {
                $esperada['datos']['catalogos_sistema'][$i]['activo'] = true;
            }
        }
        usort($esperada['datos']['catalogos_sistema'], fn (array $a, array $b) => strcmp((string) json_encode($a), (string) json_encode($b)));

        // Dado los datos iniciales, cuando se lanza MadridSeeder
        $this->seed(DatosInicialesSeeder::class);
        $this->seed(MadridSeeder::class);

        // Entonces los recuentos y los datos son los de la instalación de antes
        $this->assertSame($esperada['recuentos'], $this->recuentosMunicipales());
        $foto = $this->instantaneaMunicipal();
        $ine = collect($foto['organizacion_configuracion'])->firstWhere('clave', 'codigo_ine');
        $this->assertSame('28079', $ine['valor'] ?? null);
        $foto['organizacion_configuracion'] = array_values(array_filter($foto['organizacion_configuracion'], fn (array $f) => $f['clave'] !== 'codigo_ine'));
        foreach ($esperada['datos'] as $tabla => $filas) {
            $this->assertEquals($filas, $foto[$tabla], "La tabla {$tabla} no coincide con la instantánea.");
        }

        // Y lanzarlo otra vez no duplica nada
        $this->seed(MadridSeeder::class);
        $this->assertSame($esperada['recuentos'], $this->recuentosMunicipales());
    }
}
