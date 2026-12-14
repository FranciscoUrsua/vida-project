<?php

namespace Tests\Feature\Municipios;

use App\Services\Municipios\PaqueteMunicipal;
use Database\Seeders\DatosInicialesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InstantaneaMunicipal;
use Tests\TestCase;

/**
 * Equivalencia del paquete `madrid` con la instalación de antes de la separación (tarea 2.4).
 */
class EquivalenciaPaqueteTest extends TestCase
{
    use InstantaneaMunicipal;
    use RefreshDatabase;

    /** Instantánea de una instalación de Madrid tomada antes de la separación (paso 0, commit 01d9afec). */
    private const INSTANTANEA = 'tests/fixtures/municipios/instantanea-madrid-01d9afec.json';

    /** Día en que se tomó: las fechas de alta de la instantánea son las de ese día. */
    private const DIA_INSTANTANEA = '2026-12-14 12:00:00';

    /**
     * TF-MUN-11 — El general más `vida:municipio:cargar madrid` dejan la instantánea del paso 0,
     * salvo las diferencias declaradas aquí, cada una con su porqué.
     * [negativo: cambiar una etiqueta en un CSV del paquete lo hace fallar]
     */
    #[Test]
    public function tf_mun_11_el_paquete_deja_lo_de_antes_salvo_lo_declarado(): void
    {
        $this->travelTo(self::DIA_INSTANTANEA);
        /** @var array{recuentos: array<string, int>, datos: array<string, list<array<string, mixed>>>} $instantanea */
        $instantanea = json_decode((string) file_get_contents(base_path(self::INSTANTANEA)), true, flags: JSON_THROW_ON_ERROR);
        $esperada = $instantanea['datos'];
        $paquete = PaqueteMunicipal::porSlug('madrid');
        /** @var list<array<string, mixed>> $uoPaquete */
        $uoPaquete = $paquete->yaml('organizacion/uo.yaml')['unidades_organizativas'];
        $centrosPaquete = $paquete->yaml('centros/centros.yaml')['centros'];

        $this->seed(DatosInicialesSeeder::class);
        $this->artisan('vida:municipio:cargar', ['slug' => 'madrid'])->assertExitCode(0);
        $foto = $this->instantaneaMunicipal();

        // 1. Configuración. `provincia` ya no se crea: sale del código INE (tarea 1.3, DS-2026-12-14-13).
        // `codigo_ine` es nueva (tarea 1.3), y el responsable del tratamiento y el delegado, D2.
        $esperada['organizacion_configuracion'] = array_values(array_filter($esperada['organizacion_configuracion'], fn (array $f) => $f['clave'] !== 'provincia'));
        $nuevas = ['codigo_ine' => '28079', 'responsable_tratamiento' => 'Dirección General responsable del tratamiento', 'delegado_proteccion_datos' => 'Delegado de Protección de Datos'];
        $foto['organizacion_configuracion'] = array_values(array_filter($foto['organizacion_configuracion'], function (array $f) use ($nuevas) {
            if (! array_key_exists($f['clave'], $nuevas)) {
                return true;
            }
            $this->assertSame($nuevas[$f['clave']], $f['valor'], "Valor de {$f['clave']}");

            return false;
        }));

        // 2. Catálogo `centro.tipo`: `ciam` activa, como las otras 12 (DS-2026-12-14-09), y el tipo
        // `centro_mayores`, nuevo (tarea 2.10, D2).
        $esperada['catalogos_sistema'] = array_map(fn (array $f) => $f['grupo'] === 'centro.tipo' && $f['clave'] === 'ciam' ? [...$f, 'activo' => true] : $f, $esperada['catalogos_sistema']);
        $foto['catalogos_sistema'] = $this->sinFila($foto['catalogos_sistema'], fn (array $f) => $f['grupo'] === 'centro.tipo' && $f['clave'] === 'centro_mayores');

        // 3. Tipos de centro. Su UO funcional existe ahora porque el paquete crea las UO (D1): antes
        // colgaban todos de la raíz. `ciam` tiene la intervención comunitaria (CIAM-7). `centro_mayores`, 2.10.
        $uoFuncional = [];
        foreach ($paquete->yaml('centros/tipos_centro.yaml')['tipos_centro'] as $tipo) {
            $uo = current(array_filter($uoPaquete, fn (array $u) => $u['nombre'] === $tipo['uo_funcional'] || ($u['alias_repo'] ?? null) === $tipo['uo_funcional']));
            $this->assertIsArray($uo, "La UO funcional de {$tipo['codigo']} está en el paquete");
            $uoFuncional[$tipo['codigo']] = "unidades_organizativas:{$uo['nombre']}|{$uo['tipo']}";
        }
        $esperada['tipos_centro'] = array_map(fn (array $f) => [
            ...$f,
            'unidad_organizativa_id' => $uoFuncional[$f['codigo']],
            'intervencion_comunitaria' => $f['codigo'] === 'ciam' ? true : $f['intervencion_comunitaria'],
        ], $esperada['tipos_centro']);
        $foto['tipos_centro'] = $this->sinFila($foto['tipos_centro'], fn (array $f) => $f['codigo'] === 'centro_mayores');

        // 4. UO y centros: los crea el paquete (D1); antes una instalación limpia solo tenía la raíz.
        // Cada centro lleva su UO instrumental (RN-14, DS-2026-12-14-14).
        $nombresUo = array_merge(array_column($uoPaquete, 'nombre'), array_column($centrosPaquete, 'nombre'));
        $this->assertEqualsCanonicalizing($nombresUo, array_column($foto['unidades_organizativas'], 'nombre'));
        $foto['unidades_organizativas'] = array_values(array_filter($foto['unidades_organizativas'], fn (array $f) => $f['parent_id'] === null));
        $this->assertEqualsCanonicalizing(array_column($centrosPaquete, 'nombre'), array_column($foto['centros'], 'nombre'));
        $foto['centros'] = [];

        // 5. Consentimientos del CIAM: antes no se creaban porque no existía «CIAM Puente de Vallecas»;
        // ahora el paquete trae el centro (D1).
        $this->assertEqualsCanonicalizing(
            array_column($paquete->yaml('consentimientos/tipos.yaml')['tipos_consentimiento'], 'codigo'),
            array_column($foto['tipos_consentimiento'], 'codigo'),
        );
        $this->assertCount(4, $foto['consentimiento_versiones']);
        $foto['tipos_consentimiento'] = $foto['consentimiento_versiones'] = [];

        // Y lo demás, fila a fila, como antes
        foreach ($esperada as $tabla => $filas) {
            usort($filas, fn (array $a, array $b) => strcmp((string) json_encode($a), (string) json_encode($b)));
            $this->assertEquals($filas, $foto[$tabla], "La tabla {$tabla} tiene una diferencia no declarada.");
        }
    }

    /**
     * La fila que cumple la condición, comprobando que hay exactamente una.
     *
     * @param list<array<string, mixed>> $filas
     *
     * @return list<array<string, mixed>>
     */
    private function sinFila(array $filas, callable $es): array
    {
        $resto = array_values(array_filter($filas, fn (array $f) => ! $es($f)));
        $this->assertCount(count($filas) - 1, $resto, 'Hay exactamente una fila nueva declarada.');

        return $resto;
    }
}
