<?php

namespace Modules\Escalas\Tests\Feature;

use App\Filament\Resources\TipoEscalaResource\Pages\CreateTipoEscala;
use App\Filament\Resources\TipoEscalaResource\Pages\EditTipoEscala;
use App\Models\CatalogoSistema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Escalas\Models\TipoEscala;
use Modules\Escalas\Tests\Concerns\EscalaSeccionesSetup;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Configuración de la interpretación por sección y de los tonos en Filament (TF-PFE-23).
 */
class FilamentInterpretacionTest extends TestCase
{
    use CircuitoTestSetup;
    use EscalaSeccionesSetup;
    use RefreshDatabase;

    private TipoEscala $escala;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
        CatalogoSistema::firstOrCreate(['grupo' => 'escala.contexto', 'clave' => 'dependencia'], ['etiqueta' => 'Dependencia']);

        // Parte de una escala solo con rangos del total, como las de hoy
        $this->escala = TipoEscala::factory()->create([
            'nombre' => 'Escala por secciones (test)',
            'schema' => $this->schemaSecciones(),
            'rangos_interpretacion' => ['rangos' => [
                ['desde' => 0, 'hasta' => 20, 'etiqueta' => 'Bajo', 'codigo' => 'bajo'],
                ['desde' => 21, 'hasta' => 38, 'etiqueta' => 'Alto', 'codigo' => 'alto'],
            ], 'nota_interpretacion' => null],
        ]);
    }

    /** TF-PFE-23 — `$admin` configura `por_seccion` y tonos; se guarda en el formato del paso 4.1 y se recarga igual. */
    #[Test]
    public function tf_pfe_23_configura_la_interpretacion_por_seccion(): void
    {
        $this->actingAs($this->admin);
        $esperado = $this->rangosSecciones();

        $pagina = Livewire::test(EditTipoEscala::class, ['record' => $this->escala->getRouteKey()])
            ->set('data.rangos', [])
            ->set('data.interpretacion_secciones', [
                'a' => ['seccion' => 's1', 'modo' => 'porcentaje', 'rangos' => $esperado['por_seccion']['s1']['rangos']],
                'b' => ['seccion' => 's2', 'modo' => 'absoluto', 'rangos' => $esperado['por_seccion']['s2']['rangos']],
            ])
            // El selector de secciones muestra la puntuación máxima de cada una
            ->assertSee('s1 (máx. 20)')
            ->assertSee('s2 (máx. 12)')
            ->assertSee('s3 (máx. 6)')
            ->assertSee('Atención')
            ->call('save')
            ->assertHasNoFormErrors();

        $guardada = $this->escala->fresh();
        $this->assertEquals($esperado, $guardada->rangos_interpretacion);
        $this->assertSame($this->schemaSecciones()['secciones'][0]['items'][0]['id'], $guardada->schema['secciones'][0]['items'][0]['id'], 'El schema no se pierde al guardar.');
        $pagina->assertNotified();

        // Al volver a editar se carga igual
        $recarga = Livewire::test(EditTipoEscala::class, ['record' => $this->escala->getRouteKey()]);
        $secciones = array_values($recarga->get('data.interpretacion_secciones'));
        $this->assertSame(['s1', 's2'], array_column($secciones, 'seccion'));
        $this->assertSame(['porcentaje', 'absoluto'], array_column($secciones, 'modo'));
        $this->assertSame(
            array_column($esperado['por_seccion']['s1']['rangos'], 'tono'),
            array_column(array_values($secciones[0]['rangos']), 'tono'),
        );
    }

    /** Un rango mal configurado no se guarda: se avisa y la escala queda como estaba [negativo]. */
    #[Test]
    public function tf_pfe_23_rangos_por_seccion_invalidos_no_se_guardan(): void
    {
        $this->actingAs($this->admin);
        $rangos = $this->rangosSecciones()['por_seccion']['s1']['rangos'];
        $rangos[2]['hasta'] = 90;

        Livewire::test(EditTipoEscala::class, ['record' => $this->escala->getRouteKey()])
            ->set('data.interpretacion_secciones', ['a' => ['seccion' => 's1', 'modo' => 'porcentaje', 'rangos' => $rangos]])
            ->call('save')
            ->assertNotified('Error en los datos de la escala');

        $this->assertArrayNotHasKey('por_seccion', $this->escala->fresh()->rangos_interpretacion);
    }

    /** Editar una escala guarda los cambios con su schema (antes la edición no llegaba a guardar). */
    #[Test]
    public function editar_guarda_sin_perder_el_schema(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditTipoEscala::class, ['record' => $this->escala->getRouteKey()])
            ->set('data.nombre', 'Nombre corregido')
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotNotified('Error en los datos de la escala');
        $guardada = $this->escala->fresh();
        $this->assertSame('Nombre corregido', $guardada->nombre);
        $this->assertCount(3, $guardada->schema['secciones']);
    }

    /** Dar de alta una escala desde el formulario guarda sus secciones (filas nuevas con clave UUID). */
    #[Test]
    public function alta_guarda_las_secciones_nuevas(): void
    {
        $this->actingAs($this->admin);
        $opciones = ['o-1' => ['valor' => 0, 'etiqueta' => 'No'], 'o-2' => ['valor' => 2, 'etiqueta' => 'Sí']];

        Livewire::test(CreateTipoEscala::class)
            ->set('data.nombre', 'Escala nueva')
            ->set('data.codigo', 'escala_nueva')
            ->set('data.contextos', ['dependencia'])
            ->set('data.schema', [
                '3f1c0a5e-uuid-seccion' => ['type' => 'seccion', 'data' => [
                    'titulo' => 'Única', 'instrucciones' => null,
                    'items' => ['9b7e-uuid-item' => ['texto' => 'Pregunta', 'instrucciones' => null, 'opciones' => $opciones]],
                ]],
            ])
            ->set('data.interpretacion_secciones', ['a' => ['seccion' => 'sec_1', 'modo' => 'absoluto', 'rangos' => [
                ['desde' => 0, 'hasta' => 1, 'etiqueta' => 'Bajo', 'codigo' => 'bajo', 'tono' => 'neutro'],
                ['desde' => 2, 'hasta' => 2, 'etiqueta' => 'Alto', 'codigo' => 'alto', 'tono' => 'atencion'],
            ]]])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotNotified('Error en los datos de la escala');

        $escala = TipoEscala::where('codigo', 'escala_nueva')->sole();
        $this->assertSame('sec_1', $escala->schema['secciones'][0]['id']);
        $this->assertSame('item_1_1', $escala->schema['secciones'][0]['items'][0]['id']);
        $this->assertSame(2, $escala->maximoSeccion('sec_1'));
        $this->assertSame('absoluto', $escala->rangos_interpretacion['por_seccion']['sec_1']['modo']);
    }
}
