<?php

namespace Tests\Feature\Anonimizacion;

use App\Exceptions\Anonimizacion\KAnonimatoValidacionException;
use App\Services\Api\ValidadorKAnonimato;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Grupo 3 — K-anonimato (Nivel 3).
 * Ver docs/tests-anonimizacion.md § Grupo 3.
 *
 * @group slow
 */
#[Group('slow')]
class KAnonimatoTest extends TestCase
{
    use RefreshDatabase;

    private ValidadorKAnonimato $validador;

    // Datasets fijos para garantizar determinismo. Distribuidos deliberadamente
    // para que ciertas combinaciones queden por debajo de K y activen la cascada.

    /**
     * 20 registros con distribución variada — algunos grupos tienen >= 5, otros < 5.
     * Sirve para test 3.1 y 3.7.
     *
     * @var list<array<string, mixed>>
     */
    private const DATASET_VARIADO = [
        // Grupo mayoritario: mujer + 1940-1949 + Calle Mayor + PSH (7 registros >= K=5)
        ['id' => 1,  'sexo' => 'mujer', 'anio_nacimiento' => 1943, 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
        ['id' => 2,  'sexo' => 'mujer', 'anio_nacimiento' => 1945, 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
        ['id' => 3,  'sexo' => 'mujer', 'anio_nacimiento' => 1941, 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
        ['id' => 4,  'sexo' => 'mujer', 'anio_nacimiento' => 1948, 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
        ['id' => 5,  'sexo' => 'mujer', 'anio_nacimiento' => 1944, 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
        ['id' => 6,  'sexo' => 'mujer', 'anio_nacimiento' => 1942, 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
        ['id' => 7,  'sexo' => 'mujer', 'anio_nacimiento' => 1946, 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
        // Grupo problemático: mujer + 1980 + Calle Pez + GEN (3 registros < K=5)
        ['id' => 8,  'sexo' => 'mujer', 'anio_nacimiento' => 1980, 'nombre_via' => 'Calle Pez',   'colectivo_principal' => 'GEN', 'distrito_codigo' => 'd01'],
        ['id' => 9,  'sexo' => 'mujer', 'anio_nacimiento' => 1982, 'nombre_via' => 'Calle Pez',   'colectivo_principal' => 'GEN', 'distrito_codigo' => 'd01'],
        ['id' => 10, 'sexo' => 'mujer', 'anio_nacimiento' => 1985, 'nombre_via' => 'Calle Pez',   'colectivo_principal' => 'GEN', 'distrito_codigo' => 'd01'],
        // Grupo mayoritario: hombre + 1960-1969 + Calle Alcalá + DRG (6 registros >= K=5)
        ['id' => 11, 'sexo' => 'hombre', 'anio_nacimiento' => 1960, 'nombre_via' => 'Calle Alcalá', 'colectivo_principal' => 'DRG', 'distrito_codigo' => 'd03'],
        ['id' => 12, 'sexo' => 'hombre', 'anio_nacimiento' => 1963, 'nombre_via' => 'Calle Alcalá', 'colectivo_principal' => 'DRG', 'distrito_codigo' => 'd03'],
        ['id' => 13, 'sexo' => 'hombre', 'anio_nacimiento' => 1965, 'nombre_via' => 'Calle Alcalá', 'colectivo_principal' => 'DRG', 'distrito_codigo' => 'd03'],
        ['id' => 14, 'sexo' => 'hombre', 'anio_nacimiento' => 1967, 'nombre_via' => 'Calle Alcalá', 'colectivo_principal' => 'DRG', 'distrito_codigo' => 'd03'],
        ['id' => 15, 'sexo' => 'hombre', 'anio_nacimiento' => 1961, 'nombre_via' => 'Calle Alcalá', 'colectivo_principal' => 'DRG', 'distrito_codigo' => 'd03'],
        ['id' => 16, 'sexo' => 'hombre', 'anio_nacimiento' => 1964, 'nombre_via' => 'Calle Alcalá', 'colectivo_principal' => 'DRG', 'distrito_codigo' => 'd03'],
        // Grupo mayoritario: otro + 1990 + Calle Luna + MEN (5 registros >= K=5)
        ['id' => 17, 'sexo' => 'otro', 'anio_nacimiento' => 1990, 'nombre_via' => 'Calle Luna', 'colectivo_principal' => 'MEN', 'distrito_codigo' => 'd04'],
        ['id' => 18, 'sexo' => 'otro', 'anio_nacimiento' => 1991, 'nombre_via' => 'Calle Luna', 'colectivo_principal' => 'MEN', 'distrito_codigo' => 'd04'],
        ['id' => 19, 'sexo' => 'otro', 'anio_nacimiento' => 1992, 'nombre_via' => 'Calle Luna', 'colectivo_principal' => 'MEN', 'distrito_codigo' => 'd04'],
        ['id' => 20, 'sexo' => 'otro', 'anio_nacimiento' => 1993, 'nombre_via' => 'Calle Luna', 'colectivo_principal' => 'MEN', 'distrito_codigo' => 'd04'],
        ['id' => 21, 'sexo' => 'otro', 'anio_nacimiento' => 1994, 'nombre_via' => 'Calle Luna', 'colectivo_principal' => 'MEN', 'distrito_codigo' => 'd04'],
    ];

    /**
     * Dataset con combinación única que no puede alcanzar K=5 ni con la cascada completa.
     * Sirve para test 3.4.
     *
     * @var list<array<string, mixed>>
     */
    private const DATASET_REGISTRO_UNICO = [
        // Único: hombre + 1955 + Calle Única + COL_RARO
        ['id' => 1, 'sexo' => 'hombre', 'anio_nacimiento' => 1955, 'nombre_via' => 'Calle Única', 'colectivo_principal' => 'COL_RARO', 'distrito_codigo' => 'd05'],
        // 5 registros en otro grupo para que el conjunto tenga sentido
        ['id' => 2, 'sexo' => 'mujer', 'anio_nacimiento' => 1980, 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
        ['id' => 3, 'sexo' => 'mujer', 'anio_nacimiento' => 1981, 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
        ['id' => 4, 'sexo' => 'mujer', 'anio_nacimiento' => 1982, 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
        ['id' => 5, 'sexo' => 'mujer', 'anio_nacimiento' => 1983, 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
        ['id' => 6, 'sexo' => 'mujer', 'anio_nacimiento' => 1984, 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->validador = app(ValidadorKAnonimato::class);
    }

    /**
     * @param iterable<array<string, mixed>> $registros
     * @param array<array-key, mixed> $identidades
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function evaluar(iterable $registros, int $k, array $identidades): Collection
    {
        return $this->validador->aplicar(
            $registros,
            $k,
            $identidades,
            ['sexo', 'anio_nacimiento', 'nombre_via', 'distrito_codigo', 'colectivo_principal'],
            ['anio_a_decada', 'via_suprimir', 'colectivo_suprimir'],
        );
    }

    // -------------------------------------------------------------------------
    // 3.1 El resultado insuficiente queda bloqueado
    // -------------------------------------------------------------------------

    #[Test]
    public function bloquea_si_alguna_combinacion_sigue_por_debajo_de_k(): void
    {
        $k = 5;
        $coleccion = collect(self::DATASET_VARIADO);

        $this->expectException(KAnonimatoValidacionException::class);

        $this->evaluar($coleccion, $k, array_column($coleccion->all(), 'id'));
    }

    // -------------------------------------------------------------------------
    // 3.2 Generalización en cascada — de calle a distrito
    // -------------------------------------------------------------------------

    #[Test]
    public function generaliza_en_cascada_de_calle_a_distrito(): void
    {
        $k = 5;

        // Dataset diseñado para que el paso 2 de la cascada resuelva el problema:
        // - Grupos individuales de Calle Pez, Calle Sol y Calle Naranja (< K=5 cada uno)
        // - Todos usan el mismo código distrital oficial y colectivo.
        // - Tras la generalización uniforme del territorio, el grupo conjunto alcanza K=5.
        $dataset = [
            // 3 en Calle Pez — ids 1,2,3
            ['id' => 1, 'sexo' => 'mujer', 'anio_nacimiento' => 1980, 'nombre_via' => 'Calle Pez',     'colectivo_principal' => 'GEN', 'distrito_codigo' => 'd01'],
            ['id' => 2, 'sexo' => 'mujer', 'anio_nacimiento' => 1982, 'nombre_via' => 'Calle Pez',     'colectivo_principal' => 'GEN', 'distrito_codigo' => 'd01'],
            ['id' => 3, 'sexo' => 'mujer', 'anio_nacimiento' => 1985, 'nombre_via' => 'Calle Pez',     'colectivo_principal' => 'GEN', 'distrito_codigo' => 'd01'],
            // 3 en Calle Sol — ids 4,5,6
            ['id' => 4, 'sexo' => 'mujer', 'anio_nacimiento' => 1981, 'nombre_via' => 'Calle Sol',     'colectivo_principal' => 'GEN', 'distrito_codigo' => 'd01'],
            ['id' => 5, 'sexo' => 'mujer', 'anio_nacimiento' => 1983, 'nombre_via' => 'Calle Sol',     'colectivo_principal' => 'GEN', 'distrito_codigo' => 'd01'],
            ['id' => 6, 'sexo' => 'mujer', 'anio_nacimiento' => 1986, 'nombre_via' => 'Calle Sol',     'colectivo_principal' => 'GEN', 'distrito_codigo' => 'd01'],
            // 1 en Calle Naranja — id 7
            ['id' => 7, 'sexo' => 'mujer', 'anio_nacimiento' => 1984, 'nombre_via' => 'Calle Naranja', 'colectivo_principal' => 'GEN', 'distrito_codigo' => 'd01'],
        ];

        $resultado = $this->evaluar(collect($dataset), $k, array_column($dataset, 'id'));

        // Todos los 7 registros deben seguir en el resultado (el grupo fusionado tiene 7 >= K=5)
        $this->assertCount(7, $resultado);

        // Las primeras tres filas (Calle Pez) deben conservar el distrito real y perder el nombre de vía.
        $registrosPez = $resultado->take(3);
        $this->assertCount(3, $registrosPez, 'Los 3 registros de Calle Pez deben sobrevivir');

        foreach ($registrosPez as $r) {
            $this->assertArrayNotHasKey('nombre_via', $r,
                'Los registros de Calle Pez debían perder nombre_via tras la cascada');
            $this->assertSame('d01', $r['distrito_codigo']);
        }

        // Verificar que la combinación generalizada aparece al menos K veces.
        $gruposFinales = $resultado->groupBy(function (array $r): string {
            $calle = $r['nombre_via'] ?? $r['distrito_codigo'] ?? null;

            return serialize([
                'sexo' => $r['sexo'] ?? null,
                'rango_edad' => $r['anio_nacimiento'] ?? $r['rango_edad'] ?? null,
                'calle_generalizada' => $calle,
                'colectivo_principal' => $r['colectivo_principal'] ?? null,
            ]);
        });
        foreach ($gruposFinales as $miembros) {
            $this->assertGreaterThanOrEqual($k, $miembros->count());
        }
    }

    // -------------------------------------------------------------------------
    // 3.3 Generalización en cascada — supresión de colectivo
    // -------------------------------------------------------------------------

    #[Test]
    public function generaliza_en_cascada_suprimiendo_colectivo_cuando_no_alcanza_k(): void
    {
        $k = 5;
        // Dataset donde incluso con generalización territorial una combinación sigue < K.
        // Para esto necesitamos que los registros de Calle Pez, al pasar al distrito real,
        // sigan estando solos (sin unirse a otros en el mismo distrito con misma combinación).
        // Añadimos un 4º registro diferente en el mismo distrito para que sumando no llegue a 5.
        $dataset = array_merge(self::DATASET_VARIADO, [
            ['id' => 99, 'sexo' => 'mujer', 'anio_nacimiento' => 1984, 'nombre_via' => 'Calle Sol', 'colectivo_principal' => 'GEN', 'distrito_codigo' => 'd01'],
            ['id' => 100, 'sexo' => 'mujer', 'anio_nacimiento' => 1987, 'nombre_via' => 'Calle Sol', 'colectivo_principal' => 'OTRO', 'distrito_codigo' => 'd01'],
        ]);

        $resultado = $this->evaluar(collect($dataset), $k, array_column($dataset, 'id'));

        $this->assertCount(23, $resultado);
        foreach ($resultado as $registro) {
            $this->assertArrayNotHasKey('colectivo_principal', $registro,
                'Una combinación residual exige generalizar el colectivo de toda la cohorte.');
            $this->assertArrayNotHasKey('distrito_proxy', $registro);
        }
    }

    // -------------------------------------------------------------------------
    // 3.4 Supresión de registro como último recurso
    // -------------------------------------------------------------------------

    #[Test]
    public function bloquea_cuando_la_cascada_completa_no_alcanza_k(): void
    {
        $k = 5;
        $coleccion = collect(self::DATASET_REGISTRO_UNICO);
        $this->expectException(KAnonimatoValidacionException::class);

        $this->evaluar($coleccion, $k, array_column($coleccion->all(), 'id'));
    }

    // -------------------------------------------------------------------------
    // 3.5 El job no entrega si no supera la validación
    // -------------------------------------------------------------------------

    #[Test]
    public function el_job_no_entrega_si_no_supera_la_validacion(): void
    {
        $this->markTestIncomplete(
            'Pendiente: requiere implementación del modelo Extraccion y '.
            'el job de extracción asíncrona. Ver docs/api.md § 8.'
        );
    }

    // -------------------------------------------------------------------------
    // 3.6 El resultado del job registra la versión del perfil aplicado
    // -------------------------------------------------------------------------

    #[Test]
    public function el_job_registra_la_version_del_perfil_aplicado(): void
    {
        $this->markTestIncomplete(
            'Pendiente: requiere implementación del modelo Extraccion. '.
            'Ver docs/tests-anonimizacion.md § 3.6.'
        );
    }

    // -------------------------------------------------------------------------
    // 3.7 Orden correcto de la cascada de generalización
    // -------------------------------------------------------------------------

    #[Test]
    public function la_cascada_sigue_el_orden_correcto_sin_saltarse_pasos(): void
    {
        $k = 5;
        // Combinación problemática: mujer + 1943 + Calle Mayor + PSH (2 registros)
        $dataset = [
            ['id' => 1, 'sexo' => 'mujer', 'anio_nacimiento' => 1943, 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
            ['id' => 2, 'sexo' => 'mujer', 'anio_nacimiento' => 1943, 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
            // Registros mayoritarios para que la cascada tenga con qué fusionar
            ['id' => 3, 'sexo' => 'mujer', 'rango_edad' => '1940-1949', 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
            ['id' => 4, 'sexo' => 'mujer', 'rango_edad' => '1940-1949', 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
            ['id' => 5, 'sexo' => 'mujer', 'rango_edad' => '1940-1949', 'nombre_via' => 'Calle Mayor', 'colectivo_principal' => 'PSH', 'distrito_codigo' => 'd01'],
        ];

        $resultado = $this->evaluar(collect($dataset), $k, array_column($dataset, 'id'));

        foreach ($resultado as $registro) {
            $this->assertArrayNotHasKey('anio_nacimiento', $registro,
                'El paso 1 debe convertir anio_nacimiento a rango_edad en toda la cohorte');
            $this->assertArrayHasKey('rango_edad', $registro);
            $this->assertSame('1940-1949', $registro['rango_edad']);
        }

        // El conjunto completo debe cumplir K-anonimato
        $grupos = $resultado->groupBy(function (array $r): string {
            $calle = $r['nombre_via'] ?? $r['distrito_codigo'] ?? null;

            return serialize([
                'sexo' => $r['sexo'] ?? null,
                'rango_edad' => $r['anio_nacimiento'] ?? $r['rango_edad'] ?? null,
                'calle_generalizada' => $calle,
                'colectivo_principal' => $r['colectivo_principal'] ?? null,
            ]);
        });
        foreach ($grupos as $miembros) {
            $this->assertGreaterThanOrEqual($k, $miembros->count());
        }
    }

    // -------------------------------------------------------------------------
    // 3.8 K-anonimato no se aplica en tiempo real
    // -------------------------------------------------------------------------

    #[Test]
    public function el_k_anonimato_no_se_aplica_en_tiempo_real(): void
    {
        $this->markTestIncomplete(
            'Pendiente: test arquitectural. Verificar que ningún controlador API '.
            'resuelve ValidadorKAnonimato en el contenedor de servicio de forma síncrona. '.
            'Ver docs/anonimizacion.md § 6.2.'
        );
    }
}
