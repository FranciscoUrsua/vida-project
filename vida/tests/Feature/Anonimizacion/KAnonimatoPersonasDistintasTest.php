<?php

namespace Tests\Feature\Anonimizacion;

use App\Exceptions\Anonimizacion\KAnonimatoValidacionException;
use App\Services\Api\ValidadorKAnonimato;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class KAnonimatoPersonasDistintasTest extends TestCase
{
    #[Test]
    public function diez_hechos_de_una_persona_no_cumplen_k_de_diez(): void
    {
        $hechos = collect(array_fill(0, 10, [
            'sexo' => 'mujer',
            'anio_nacimiento' => 1984,
            'distrito_codigo' => '28',
            'colectivo_principal' => 'general',
        ]));
        $personas = array_fill(0, 10, 'ciudadano-1');

        $this->expectException(KAnonimatoValidacionException::class);

        app(ValidadorKAnonimato::class)->aplicar($hechos, 10, $personas, ['sexo'], []);
    }

    #[Test]
    public function los_hechos_de_dos_personas_cumplen_k_dos_sin_exportar_la_clave_interna(): void
    {
        $hechos = collect([
            ['id' => 101, 'ciudadano_id' => 1, 'sexo' => 'mujer', 'anio_nacimiento' => 1984, 'distrito_codigo' => '28'],
            ['id' => 102, 'ciudadano_id' => 2, 'sexo' => 'mujer', 'anio_nacimiento' => 1984, 'distrito_codigo' => '28'],
        ]);

        $resultado = app(ValidadorKAnonimato::class)->aplicar($hechos, 2, ['ciudadano-1', 'ciudadano-2'], ['sexo'], []);

        $this->assertCount(2, $resultado);
        $this->assertArrayNotHasKey('id', $resultado->first());
        $this->assertArrayNotHasKey('ciudadano_id', $resultado->first());
        $this->assertArrayNotHasKey('distrito_proxy', $resultado->first());
    }

    #[Test]
    public function bloquea_escalones_no_implementados_en_la_evaluacion(): void
    {
        $hechos = collect([
            ['sexo' => 'mujer'],
            ['sexo' => 'mujer'],
        ]);

        $this->expectException(KAnonimatoValidacionException::class);

        app(ValidadorKAnonimato::class)->aplicar($hechos, 2, ['ciudadano-1', 'ciudadano-2'], ['sexo'], ['distrito_proxy']);
    }

    #[Test]
    public function bloquea_identificadores_directos_como_cuasi_identificadores(): void
    {
        $hechos = collect([
            ['dni' => 'ficticio-1'],
            ['dni' => 'ficticio-2'],
        ]);

        $this->expectException(KAnonimatoValidacionException::class);

        app(ValidadorKAnonimato::class)->aplicar($hechos, 2, ['ciudadano-1', 'ciudadano-2'], ['dni'], []);
    }

    #[Test]
    public function no_evaluar_todas_las_identidades_bloquea_el_resultado(): void
    {
        $this->expectException(KAnonimatoValidacionException::class);

        app(ValidadorKAnonimato::class)->aplicar(collect([['sexo' => 'mujer']]), 2, [], ['sexo'], []);
    }
}
