<?php

namespace Modules\Centro\Tests\Feature\Encuestas;

use App\Filament\Resources\CentroResource\Pages\EditCentro;
use App\Filament\Resources\TipoCentroResource\Pages\CreateTipoCentro;
use App\Filament\Resources\TipoCentroResource\Pages\EditTipoCentro;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Centro\Models\TipoCentro;
use Modules\Centro\Services\TipoCentro\CentroService;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Encuestas de satisfacción, grupo A (activación): la opción «usa las encuestas de satisfacción
 * de VIDA» es solo del tipo (RN-04 del diseño). TF-ESA-02 y 03 van con las rutas del módulo.
 *
 * Los identificadores son TF-ESA, no TF-ENC (ya usados por el encargo profesional): DS-2026-12-10-01.
 *
 * @see docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md grupo A
 */
class ActivacionTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
        // Después del escenario, que fija su propia fecha
        Carbon::setTestNow('2026-12-15 10:42');
    }

    /** TF-ESA-01 — El administrador activa y desactiva la opción en el tipo; por defecto, no; en el centro, solo lectura. */
    #[Test]
    public function tf_esa_01_opcion_solo_del_tipo(): void
    {
        $this->assertFalse($this->tipoCiam->fresh()->usa_encuestas_satisfaccion);
        $this->assertFalse($this->ciamVallecas->usaEncuestasSatisfaccion());

        $this->actingAs($this->admin);

        Livewire::test(EditTipoCentro::class, ['record' => $this->tipoCiam->getRouteKey()])
            ->fillForm(['usa_encuestas_satisfaccion' => true])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertTrue($this->tipoCiam->fresh()->usa_encuestas_satisfaccion);
        $this->assertTrue($this->ciamVallecas->fresh()->usaEncuestasSatisfaccion());
        $this->assertTrue($this->ciamUsera->fresh()->usaEncuestasSatisfaccion());
        $this->assertFalse($this->cssNorte->fresh()->usaEncuestasSatisfaccion());

        Livewire::test(EditTipoCentro::class, ['record' => $this->tipoCiam->getRouteKey()])
            ->fillForm(['usa_encuestas_satisfaccion' => false])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertFalse($this->ciamVallecas->fresh()->usaEncuestasSatisfaccion());

        // Un tipo nuevo nace sin la opción
        Livewire::test(CreateTipoCentro::class)
            ->fillForm([
                'codigo' => 'centro_dia', 'nombre' => 'Centro de Día', 'siglas' => 'CD',
                'unidad_organizativa_id' => $this->uoPrimaria->id,
                'segmentos' => [$this->tipoCss->segmentos()->first()->id],
                'tiposPlan' => [$this->planPiso->id],
                'horario' => [
                    'dias_laborables' => [1, 2, 3, 4, 5],
                    'hora_apertura' => '08:00', 'hora_cierre' => '15:00',
                    'hora_inicio_atencion' => '09:00', 'hora_fin_atencion' => '14:00',
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertFalse(TipoCentro::where('codigo', 'centro_dia')->sole()->usa_encuestas_satisfaccion);
    }

    /** TF-ESA-01 [negativo] — El centro no tiene override: la ve en lectura y el servicio rechaza fijarla. */
    #[Test]
    public function tf_esa_01_el_centro_no_la_sobrescribe(): void
    {
        $this->tipoCiam->update(['usa_encuestas_satisfaccion' => true]);
        $this->actingAs($this->admin);

        Livewire::test(EditCentro::class, ['record' => $this->ciamVallecas->getRouteKey()])
            ->assertSee('Encuestas de satisfacción')
            ->assertFormFieldDoesNotExist('usa_encuestas_satisfaccion');

        try {
            app(CentroService::class)->actualizar($this->ciamVallecas, ['usa_encuestas_satisfaccion' => false], $this->admin);
            $this->fail('El centro no debe poder fijar la opción del tipo.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('usa_encuestas_satisfaccion', $e->getMessage());
        }
        $this->assertTrue($this->ciamVallecas->fresh()->usaEncuestasSatisfaccion());
    }
}
