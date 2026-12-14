<?php

namespace Tests\Feature\Municipios;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * El código de la aplicación no lleva datos de Madrid (separación del municipio de Madrid,
 * tarea 2.8): los tipos de centro, sus UO funcionales y los centros de Entrevías estaban en
 * `MigracionTipoCentro`; ahora vienen del paquete, y lo de Entrevías queda congelado en la
 * migración histórica que lo usaba.
 */
class NucleoSinMadridTest extends TestCase
{
    use RefreshDatabase;

    /** Textos que solo tienen sentido en Madrid, y que estaban en el código de la aplicación. */
    private const TEXTOS_DE_MADRID = ['Entrevías', 'Dirección General de Servicios Sociales', 'CIAM - Centros Integrales'];

    /** TF-MUN-16 — Las migraciones, en una base vacía, no crean tipos de centro, centros ni UO. */
    #[Test]
    public function tf_mun_16_las_migraciones_no_crean_datos_del_municipio(): void
    {
        foreach (['tipos_centro', 'centros', 'unidades_organizativas'] as $tabla) {
            $this->assertSame(0, DB::table($tabla)->count(), $tabla);
        }
    }

    /** TF-MUN-16 — Ninguna clase de `app/` ni de `Modules/{modulo}/app/` contiene datos de Madrid. [negativo] */
    #[Test]
    public function tf_mun_16_ninguna_clase_de_la_aplicacion_tiene_datos_de_madrid(): void
    {
        $encontrados = [];
        foreach ((new Finder)->files()->name('*.php')->in([app_path(), ...glob(base_path('Modules/*/app'))]) as $fichero) {
            foreach (self::TEXTOS_DE_MADRID as $texto) {
                if (str_contains($fichero->getContents(), $texto)) {
                    $encontrados[] = $fichero->getRelativePathname()." («{$texto}»)";
                }
            }
        }

        $this->assertSame([], $encontrados);
    }
}
