<?php

namespace Modules\Requisitos\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Ciudadania\Enums\AmbitoRepresentacion;
use Modules\Requisitos\Enums\TipoCondicion;
use Modules\Requisitos\Support\Condicion;
use Modules\Requisitos\Support\EvaluadorCondicion;
use Modules\Requisitos\Tests\Concerns\RequisitosTestSetup;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Condiciones del catálogo (TF-CON-07 y 08): edad a la fecha de la verificación y falta de datos.
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class CondicionesTest extends TestCase
{
    use RefreshDatabase;
    use RequisitosTestSetup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarRequisitos();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return array<string, array{0: array<string, int|string>, 1: string, 2: bool}> */
    public static function casosDeEdad(): array
    {
        return [
            'menor de 14 con 13 años y 364 días' => [['tipo' => 'edad_menor_que', 'n' => 14], '2012-12-16', true],
            'menor de 14 el día que cumple 14' => [['tipo' => 'edad_menor_que', 'n' => 14], '2012-12-15', false],
            'entre 14 y 18 con 17' => [['tipo' => 'edad_entre', 'desde' => 14, 'hasta' => 18], '2009-06-01', true],
            'entre 14 y 18 con 18' => [['tipo' => 'edad_entre', 'desde' => 14, 'hasta' => 18], '2008-12-15', false],
            'entre 14 y 18 con 14 recién cumplidos' => [['tipo' => 'edad_entre', 'desde' => 14, 'hasta' => 18], '2012-12-15', true],
            'mayor de edad con 18 hoy' => [['tipo' => 'mayor_de_edad'], '2008-12-15', true],
            'mayor de edad a un día de los 18' => [['tipo' => 'mayor_de_edad'], '2008-12-16', false],
        ];
    }

    /**
     * TF-CON-07 — Condiciones de edad, a la fecha de la verificación (2026-12-15).
     *
     * @param array<string, int|string> $condicion
     */
    #[Test]
    #[DataProvider('casosDeEdad')]
    public function tf_con_07_condiciones_de_edad(array $condicion, string $nacimiento, bool $esperado): void
    {
        $persona = $this->persona('Edad', $nacimiento);

        $this->assertSame($esperado, app(EvaluadorCondicion::class)->evaluar(Condicion::desdeArray($condicion), $persona, Carbon::parse('2026-12-15')));
    }

    /** TF-CON-08 — Sin fecha de nacimiento, o con una curatela sin alcance, no se sabe: null. */
    #[Test]
    public function tf_con_08_falta_de_datos(): void
    {
        $evaluador = app(EvaluadorCondicion::class);
        $hoy = Carbon::today();

        foreach ([Condicion::edadMenorQue(14), Condicion::edadEntre(14, 18), Condicion::de(TipoCondicion::MayorDeEdad)] as $condicion) {
            $this->assertNull($evaluador->evaluar($condicion, $this->sinFecha, $hoy), $condicion->etiqueta());
        }

        $conCuratelaSinAlcance = $this->personaConHistoria('Rosa', '1960-01-01');
        $this->relacionar($conCuratelaSinAlcance, $this->persona('Curador', '1955-01-01'), 'curador_representativo');
        $medida = Condicion::de(TipoCondicion::MedidaApoyoRepresentativa);

        $this->assertNull($evaluador->evaluar($medida, $conCuratelaSinAlcance, $hoy, AmbitoRepresentacion::Imagen));
        $this->assertNull($evaluador->evaluar($medida, $conCuratelaSinAlcance, $hoy));
        $this->assertTrue($evaluador->evaluar($medida, $this->elena, $hoy, AmbitoRepresentacion::Imagen));
        $this->assertFalse($evaluador->evaluar($medida, $this->ana, $hoy));
        $this->assertTrue($evaluador->evaluar(Condicion::de(TipoCondicion::TutelaEntidadPublica), $this->iker, $hoy));
    }

    /** Una condición con parámetros imposibles no se acepta. [negativo] */
    #[Test]
    public function condicion_invalida_rechazada(): void
    {
        $this->expectException(\DomainException::class);

        Condicion::desdeArray(['tipo' => 'edad_entre', 'desde' => 18, 'hasta' => 14]);
    }
}
