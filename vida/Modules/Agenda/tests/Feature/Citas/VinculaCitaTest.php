<?php

namespace Modules\Agenda\Tests\Feature\Citas;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Livewire\Citas\Concerns\VinculaCita;
use Modules\Agenda\Tests\Concerns\CitasTestSetup;
use Modules\Atencion\Http\Livewire\AtencionesPersona;
use Modules\Atencion\Models\RegistroAtencion;
use Modules\Intervencion\Http\Livewire\EncargoPage;
use Modules\Intervencion\Http\Livewire\Herramientas\HerramientaAnotacion;
use Modules\Intervencion\Http\Livewire\Herramientas\HerramientaEntrevista;
use Modules\Intervencion\Http\Livewire\Herramientas\HerramientaGestion;
use Modules\Intervencion\Http\Livewire\Herramientas\HerramientaValoracion;
use Modules\Intervencion\Models\Apunte;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Trait `VinculaCita` (páginas grandes, fase 2, PG-7): la Historia Social, la ficha del ciudadano
 * y el encargo comparten el vínculo de la actuación con la cita de `?cita=`. La regla de qué cita
 * es vinculable sigue siendo de `AtencionCitaService`. El encargo se prueba en
 * `AnotacionesCitasEncargoTest` (TF-PG-08).
 *
 * @see docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase2-cita-accesos.md
 */
class VinculaCitaTest extends TestCase
{
    use CitasTestSetup;
    use RefreshDatabase;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEscenarioCitas();
    }

    /**
     * Las tres pantallas con vínculo de cita.
     *
     * @return array<string, array{class-string}>
     */
    public static function pantallas(): array
    {
        return [
            // Desde la fase 5 de páginas grandes, las herramientas de la Historia y las atenciones de la ficha
            'Historia Social: entrevista' => [HerramientaEntrevista::class],
            'Historia Social: anotación' => [HerramientaAnotacion::class],
            'Historia Social: gestión' => [HerramientaGestion::class],
            'Historia Social: valoración' => [HerramientaValoracion::class],
            'ficha del ciudadano: atenciones' => [AtencionesPersona::class],
            'encargo' => [EncargoPage::class],
        ];
    }

    /**
     * TF-PG-07 / 08 — Las tres pantallas usan el trait y no conservan su copia del vínculo.
     *
     * @param class-string $pantalla
     *
     * @return void
     */
    #[Test]
    #[DataProvider('pantallas')]
    public function la_pantalla_usa_el_trait_sin_copia_local(string $pantalla): void
    {
        $this->assertContains(VinculaCita::class, class_uses_recursive($pantalla));

        $trait = (new ReflectionClass(VinculaCita::class))->getFileName();
        foreach (['citaVinculable', 'olvidarCita', 'citaParaVincular'] as $metodo) {
            $this->assertSame($trait, (new ReflectionMethod($pantalla, $metodo))->getFileName(), "{$pantalla}::{$metodo}() no sale del trait");
        }
        // PHP admite redeclarar en la clase una propiedad idéntica a la del trait: se mira el fuente
        $fuente = (string) file_get_contents((string) (new ReflectionClass($pantalla))->getFileName());
        $this->assertDoesNotMatchRegularExpression('/public\s+\??(int|bool)\s+\$(citaPedida|vincularCita)\b/', $fuente);
    }

    /**
     * TF-PG-07 — La Historia Social expone la cita de `?cita=` (aunque no sea de hoy); al guardar el
     * apunte la completa, la quita de la URL y avisa al widget de accesos.
     *
     * @return void
     */
    #[Test]
    public function la_historia_expone_la_cita_pedida_y_la_olvida_al_guardar(): void
    {
        $cita = $this->citaConfirmada($this->maria, $this->tsr, '2026-10-07', '11:00');

        Livewire::withQueryParams(['cita' => $cita->id])
            ->actingAs($this->tsr)
            ->test(HerramientaAnotacion::class, ['historiaId' => $this->historiaMaria->id])
            ->assertSet('citaPedida', $cita->id)
            ->assertSet('citaVinculable.id', $cita->id)
            ->assertSee('Vincular a la cita de las 11:00')
            ->set('formAnotacion.contenido', 'Atendida desde la agenda')
            ->call('guardarAnotacion')
            ->assertHasNoErrors()
            ->assertSet('citaPedida', null)
            ->assertSet('vincularCita', true)
            ->assertSet('citaVinculable', null)
            ->assertDispatched('actuacion-registrada');

        $this->assertSame($cita->id, Apunte::where('historia_id', $this->historiaMaria->id)->latest('id')->value('cita_id'));
        $this->assertSame(EstadoCita::Completada, $cita->fresh()->estado);
    }

    /**
     * TF-PG-07 — La ficha expone la cita de `?cita=` en el registro de atención y la olvida al guardarlo.
     *
     * @return void
     */
    #[Test]
    public function la_ficha_expone_la_cita_pedida_y_la_olvida_al_guardar(): void
    {
        $cita = $this->citaConfirmada($this->juan, $this->auxiliar, '2026-10-06', '11:00', $this->tipoInformacion);

        Livewire::withQueryParams(['cita' => $cita->id])
            ->actingAs($this->auxiliar)
            ->test(AtencionesPersona::class, ['ciudadanoId' => $this->juan->id])
            ->assertSet('citaPedida', $cita->id)
            ->assertSet('citaVinculable.id', $cita->id)
            // Desde «Atender» en la agenda el registro se abre ya con la cita propuesta
            ->assertSet('modalAtencionAbierto', true)
            ->set('atencionDemanda', 'Información sobre ayudas de comedor')
            ->call('guardarAtencion')
            ->assertHasNoErrors()
            ->assertSet('citaPedida', null)
            ->assertSet('citaVinculable', null);

        $this->assertSame($cita->id, RegistroAtencion::where('ciudadano_id', $this->juan->id)->value('cita_id'));
        $this->assertSame(EstadoCita::Completada, $cita->fresh()->estado);
    }

    /**
     * TF-PG-09 — Una cita de otra persona, cancelada o de otro profesional no se expone ni se vincula. [negativo]
     *
     * @return void
     */
    #[Test]
    public function una_cita_no_vinculable_no_se_expone(): void
    {
        $deOtraPersona = $this->citaConfirmada($this->juan, $this->tsr, '2026-10-07', '09:00', $this->tipoInformacion);
        $cancelada = $this->citaConfirmada($this->maria, $this->tsr, '2026-10-07', '11:00');
        $cancelada->update(['estado' => EstadoCita::Cancelada]);
        $deOtroProfesional = $this->citaConfirmada($this->maria, $this->tsr2, '2026-10-07', '12:00');

        foreach ([$deOtraPersona, $cancelada, $deOtroProfesional] as $cita) {
            Livewire::withQueryParams(['cita' => $cita->id])
                ->actingAs($this->tsr)
                ->test(HerramientaAnotacion::class, ['historiaId' => $this->historiaMaria->id])
                ->assertSet('citaVinculable', null)
                ->assertDontSee('Vincular a la cita')
                ->set('formAnotacion.contenido', "Anotación sin cita {$cita->id}")
                ->call('guardarAnotacion')
                ->assertHasNoErrors();
        }

        $this->assertSame(0, Apunte::where('historia_id', $this->historiaMaria->id)->whereNotNull('cita_id')->count());
        $this->assertSame(EstadoCita::Confirmada, $deOtraPersona->fresh()->estado);
        $this->assertSame(EstadoCita::Confirmada, $deOtroProfesional->fresh()->estado);

        // En la ficha, la cita de otro profesional tampoco se propone al registrar la atención
        $deOtro = $this->citaConfirmada($this->juan, $this->tsr, '2026-10-06', '12:00', $this->tipoInformacion);
        Livewire::withQueryParams(['cita' => $deOtro->id])
            ->actingAs($this->auxiliar)
            ->test(AtencionesPersona::class, ['ciudadanoId' => $this->juan->id])
            ->assertSet('citaVinculable', null)
            ->assertSet('modalAtencionAbierto', false)
            ->assertDontSee('Vincular a la cita');
    }
}
