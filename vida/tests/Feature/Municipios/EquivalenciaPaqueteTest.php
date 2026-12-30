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
        // `geocoder.proveedor`: la crea el cargador con el geocodificador que declara el paquete (tarea
        // 3.6, TER-11); antes solo la creaba la migración donde ya había callejero importado.
        $esperada['organizacion_configuracion'] = array_values(array_filter($esperada['organizacion_configuracion'], fn (array $f) => $f['clave'] !== 'provincia'));
        $nuevas = ['codigo_ine' => '28079', 'responsable_tratamiento' => 'Dirección General responsable del tratamiento', 'delegado_proteccion_datos' => 'Delegado de Protección de Datos', 'geocoder.proveedor' => 'callejero'];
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

        // Los objetivos generales de las prestaciones llevan las etiquetas de la Guía, del paquete; antes
        // los creaba el seeder general con otras (DS-2026-12-15-01)
        $objetivos = array_column($paquete->csv('prestaciones/objetivos_generales.csv'), 'etiqueta', 'clave');
        $esperada['catalogos_sistema'] = array_map(fn (array $f) => $f['grupo'] === 'prestacion.objetivo_general' ? [...$f, 'etiqueta' => $objetivos[$f['clave']]] : $f, $esperada['catalogos_sistema']);

        // Idiomas y países ampliados desde sus fuentes oficiales (DS-2026-12-29-02 y encargo del 29 dic)
        [$esperada['catalogos_sistema'], $foto['catalogos_sistema']] = $this->declararCatalogosAmpliados($esperada['catalogos_sistema'], $foto['catalogos_sistema']);

        // 2 bis. Tipos de UO `coordinacion` y `servicio`, nuevos en el seeder general: niveles de la RPT
        // del Área sin tipo hasta ahora (tarea 2.11, D5)
        foreach (['coordinacion', 'servicio'] as $tipoUo) {
            $foto['tipos_unidad_organizativa'] = $this->sinFila($foto['tipos_unidad_organizativa'], fn (array $f) => $f['codigo'] === $tipoUo);
        }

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

        // 6. El servicio CIAM (D3, tarea 2.9): antes lo creaba `ConfiguracionCiamSeeder`, a mano y fuera
        // de producción, y no era parte de la instalación; ahora es un módulo del paquete. Sus
        // prestaciones, fichas, tipos de plan y recomendaciones, enlazados al tipo `ciam`, son todo lo nuevo.
        $servicio = fn (string $fichero, string $lista, string $clave) => array_column($paquete->yaml("servicios/ciam/{$fichero}")[$lista], $clave);
        $prestacionesCiam = array_map(fn (string $c) => "prestaciones:{$c}", $servicio('prestaciones.yaml', 'prestaciones', 'codigo'));
        $planesCiam = $servicio('tipos_plan.yaml', 'tipos_plan', 'slug');
        $this->assertEqualsCanonicalizing($servicio('prestaciones.yaml', 'prestaciones', 'codigo'), array_column(array_filter($foto['prestaciones'], fn (array $f) => in_array("prestaciones:{$f['codigo']}", $prestacionesCiam, true)), 'codigo'));
        $foto['prestaciones'] = array_values(array_filter($foto['prestaciones'], fn (array $f) => ! in_array("prestaciones:{$f['codigo']}", $prestacionesCiam, true)));
        $foto['prestacion_tipo_centro'] = array_values(array_filter($foto['prestacion_tipo_centro'], fn (array $f) => ! in_array($f['prestacion_id'], $prestacionesCiam, true)));
        $this->assertEqualsCanonicalizing($planesCiam, array_column(array_filter($foto['tipos_plan'], fn (array $f) => in_array($f['slug'], $planesCiam, true)), 'slug'));
        $foto['tipos_plan'] = array_values(array_filter($foto['tipos_plan'], fn (array $f) => ! in_array($f['slug'], $planesCiam, true)));
        $foto['tipo_centro_tipo_plan'] = array_values(array_filter($foto['tipo_centro_tipo_plan'], fn (array $f) => $f['tipo_centro_id'] !== 'tipos_centro:ciam'));
        foreach (['tipo_centro_tipo_ficha', 'tipo_plan_escalas_recomendadas', 'tipo_plan_fichas_recomendadas'] as $tabla) {
            $this->assertNotEmpty($foto[$tabla], $tabla);
            $foto[$tabla] = [];
        }

        // Columnas nuevas: `sigla` (DS-2026-12-15-02), que en el paquete solo lleva el tipo principal, y
        // `propone_proteccion` (DS-2026-12-27-06), que el paquete no activa en ninguno
        $esperada['tipos_plan'] = array_map(fn (array $f) => [...$f, 'sigla' => $f['slug'] === 'asp_general' ? 'PISO' : null, 'propone_proteccion' => false], $esperada['tipos_plan']);

        // DS-2026-12-23-02: el catálogo de planes de cada tipo de centro se completa desde el paquete.
        foreach ([['css_general', 'asp_general'], ['css_especializado', 'esp_mayores'], ['css_especializado', 'esp_familia_infancia']] as [$centro, $plan]) {
            $foto['tipo_centro_tipo_plan'] = $this->sinFila($foto['tipo_centro_tipo_plan'], fn (array $f) => $f['tipo_centro_id'] === "tipos_centro:{$centro}" && $f['tipo_plan_id'] === "tipos_plan:{$plan}");
        }

        // Y lo demás, fila a fila, como antes
        foreach ($esperada as $tabla => $filas) {
            usort($filas, fn (array $a, array $b) => strcmp((string) json_encode($a), (string) json_encode($b)));
            $this->assertEquals($filas, $foto[$tabla], "La tabla {$tabla} tiene una diferencia no declarada.");
        }
    }

    /**
     * Declara la ampliación de `comun.idioma` y `comun.pais`: las filas nuevas son solo lenguas de
     * signos, Taiwán, Kosovo y las claves de apátridas y refugiados (DS-2026-12-29-03); en las que ya estaban solo cambian el orden y el código del INE.
     *
     * @param list<array<string, mixed>> $esperada
     * @param list<array<string, mixed>> $foto
     *
     * @return array{list<array<string, mixed>>, list<array<string, mixed>>} Las dos listas, listas para comparar.
     */
    private function declararCatalogosAmpliados(array $esperada, array $foto): array
    {
        $id = fn (array $f): string => "{$f['grupo']}|{$f['clave']}";
        $ampliado = fn (array $f): bool => in_array($f['grupo'], ['comun.idioma', 'comun.pais'], true);
        $antes = array_flip(array_map($id, $esperada));
        $ahora = array_combine(array_map($id, $foto), $foto);

        $nuevas = array_filter($ahora, fn (array $f): bool => $ampliado($f) && ! isset($antes[$id($f)]));
        $signos = array_filter($nuevas, fn (array $f): bool => $f['grupo'] === 'comun.idioma');
        $this->assertCount(161, $signos);
        foreach ($signos as $fila) {
            $this->assertTrue(json_decode((string) $fila['atributos'], true)['lengua_signos'] ?? false, "{$fila['clave']} es lengua de signos");
        }
        $this->assertEqualsCanonicalizing(['comun.pais|TWN', 'comun.pais|XKX', 'comun.pais|XXA', 'comun.pais|XXB', 'comun.pais|XXC'], array_keys(array_diff_key($nuevas, $signos)));

        foreach ($esperada as $i => $fila) {
            if (! $ampliado($fila)) {
                continue;
            }
            $actual = $ahora[$id($fila)] ?? null;
            $this->assertNotNull($actual, "{$id($fila)} sigue en el catálogo");
            $esperada[$i]['orden'] = $actual['orden'];

            if ($fila['grupo'] === 'comun.pais') {
                $this->assertEquals(
                    [...json_decode((string) $fila['equivalencias'], true), 'ine' => null],
                    [...json_decode((string) $actual['equivalencias'], true), 'ine' => null],
                    "En {$fila['clave']} solo cambia el código del INE",
                );
                $esperada[$i]['equivalencias'] = $actual['equivalencias'];
            }
        }

        return [$esperada, array_values(array_filter($foto, fn (array $f): bool => ! isset($nuevas[$id($f)])))];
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
