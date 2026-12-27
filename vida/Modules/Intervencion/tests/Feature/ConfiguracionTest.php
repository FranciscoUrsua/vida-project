<?php

namespace Modules\Intervencion\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Intervencion\Database\Seeders\FichasGeneralesSeeder;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoValoracion;
use Modules\Intervencion\Models\TipoValoracionFicha;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\EjemploValoracionAsp;
use Tests\TestCase;

/**
 * Tests funcionales — Grupo G: Integridad de configuración.
 *
 * @see docs/modulo-intervencion.md §4, §10 Grupo G
 */
class ConfiguracionTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Tests
    // -------------------------------------------------------------------------

    /**
     * TF-INT-G01: TipoFicha con schema JSON inválido no puede guardarse.
     */
    #[Test]
    public function tipo_ficha_con_schema_json_invalido_no_puede_guardarse(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        TipoFicha::create([
            'nombre' => 'Ficha inválida',
            'schema' => 'esto no es json{',
            'activo' => true,
        ]);
    }

    /**
     * TF-INT-G02: las fichas generales son tres y la valoración de ejemplo las enlaza en orden, sin cambiarlas.
     */
    #[Test]
    public function la_valoracion_de_ejemplo_usa_las_fichas_generales(): void
    {
        $this->seed(FichasGeneralesSeeder::class);
        TipoFicha::where('nombre', 'Situación económica')->sole()->update(['descripcion' => 'Revisada a mano']);
        $this->assertSame(0, TipoValoracion::count(), 'Las fichas generales no traen tipos de valoración');

        $valoracion = EjemploValoracionAsp::crear();

        // La migración ya siembra la ficha inicial de la persona: se cuentan solo las de valoración
        $this->assertSame(3, TipoFicha::deValoracion()->count());
        $this->assertSame('Revisada a mano', TipoFicha::where('nombre', 'Situación económica')->sole()->descripcion);
        $this->assertSame(
            [['Situación económica', true], ['Situación de vivienda', false], ['Valoración social libre', false]],
            $valoracion->tipoValoracionFichas()->orderBy('orden')->get()->map(fn (TipoValoracionFicha $f) => [$f->tipoFicha->nombre, $f->obligatoria])->all(),
        );
        TipoFicha::all()->each(fn (TipoFicha $ficha) => $this->assertNotEmpty($ficha->schema, "El schema de '{$ficha->nombre}' no puede estar vacío"));
    }

    /**
     * TF-INT-G03: TipoFicha inactivo no aparece en scopes de fichas activas.
     */
    #[Test]
    public function tipo_ficha_inactivo_no_aparece_en_scope_activos(): void
    {
        TipoFicha::factory()->create(['activo' => true,  'nombre' => 'Ficha activa']);
        TipoFicha::factory()->create(['activo' => false, 'nombre' => 'Ficha inactiva']);

        // Sin la ficha inicial de la persona que siembra la migración
        $activas = TipoFicha::activos()->whereNull('codigo')->get();

        $this->assertCount(1, $activas, 'El scope activos debe devolver solo los tipos de ficha activos');
        $this->assertEquals('Ficha activa', $activas->first()->nombre);
    }
}
