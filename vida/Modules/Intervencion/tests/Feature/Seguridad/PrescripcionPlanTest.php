<?php

namespace Modules\Intervencion\Tests\Feature\Seguridad;

use App\Models\HistoriaSocial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Centro\Models\ColeccionPlazas;
use Modules\Centro\Models\Espacio;
use Modules\Centro\Models\Plaza;
use Modules\Centro\Models\Prescripcion;
use Modules\Centro\Models\TipoEspacio;
use Modules\Centro\Tests\Concerns\ActividadesTestSetup;
use Modules\Intervencion\Http\Livewire\PrescribirRecursoModal;
use Modules\Prestaciones\Models\PrestacionPersona;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-LHF-10 a 12 — Quién prescribe y con qué plan (L3 y L3 bis de
 * docs/instrucciones-cli/2026-11-low-hanging-fruit.md).
 */
class PrescripcionPlanTest extends TestCase
{
    use ActividadesTestSetup;
    use RefreshDatabase;

    private ColeccionPlazas $coleccion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarActividades();

        $this->coleccion = ColeccionPlazas::create([
            'centro_id' => $this->cssNorte->id, 'nombre' => 'Pisos de acogida', 'tipo_plaza' => 'pernocta',
            'modo_acceso' => 'prescripcion_directa', 'capacidad' => 5, 'activa' => true, 'fecha_alta' => today()->toDateString(),
        ]);
        // Plazas libres: con plaza, la prescripción queda asignada y nace la prestación de la persona
        $espacio = Espacio::create([
            'coleccion_plazas_id' => $this->coleccion->id,
            'tipo_espacio_id' => TipoEspacio::firstOrCreate(['slug' => 'habitacion-test'], ['nombre' => 'Habitación', 'activo' => true])->id,
            'nombre' => 'Habitación 1', 'capacidad' => 3, 'accesible' => false, 'activo' => true,
        ]);
        foreach ([1, 2, 3] as $n) {
            Plaza::create(['espacio_id' => $espacio->id, 'nombre' => "Plaza {$n}", 'estado' => 'libre', 'activa' => true]);
        }
    }

    /** TF-LHF-10 — Desde un plan, sin poder editarlo, no se confirma (plaza ni sesión), tampoco llamando a la acción. [negativo] */
    #[Test]
    public function tf_lhf_10_prescribir_sin_poder_editar_el_plan(): void
    {
        // tsNorte2 es del centro, pero ni responsable ni referencia del PISO de Ana
        $this->modal($this->tsNorte2, $this->historiaAna, planContexto: $this->pisoAna->id)
            ->call('abrir')
            ->assertSet('abierto', false)
            ->assertDispatched('toast', message: 'Solo puede prescribir desde este plan quien puede editarlo.');

        // Llamando a confirmar sin pasar por abrir: plaza…
        $this->modal($this->tsNorte2, $this->historiaAna, planContexto: $this->pisoAna->id)
            ->set('tipoRecurso', 'pernocta')
            ->set('destinoId', $this->coleccion->id)
            ->call('confirmar')
            ->assertHasErrors('destino');

        // …y sesión de actividad
        $this->modal($this->tsNorte2, $this->historiaAna, planContexto: $this->pisoAna->id)
            ->set('tipoRecurso', PrescribirRecursoModal::RECURSO_ACTIVIDAD)
            ->set('actividadId', $this->tallerCiam->id)
            ->set('destinoId', $this->sesion9->id)
            ->set('inscribirEnCentro', true)
            ->call('confirmar')
            ->assertHasErrors('destino');

        // Desde la Historia Social tampoco: la persona tiene plan activo y no puede editarlo
        $this->modal($this->tsNorte2, $this->historiaAna)
            ->call('abrir')
            ->assertSet('abierto', false)
            ->assertDispatched('toast', message: 'La persona tiene un plan activo: solo puede prescribir quien puede editar ese plan.');

        $this->assertSame(0, Prescripcion::count());
    }

    /** TF-LHF-11 — Sin adscripción al centro, rechazo con el mensaje de RN-15, con plan y sin plan. [negativo] */
    #[Test]
    public function tf_lhf_11_prescribir_sin_centro(): void
    {
        $sinCentro = $this->usuario('tecnica.sin.centro', 'intervencion', $this->uoIgualdad);
        [, $sinPlan] = $this->personaEnCentro($this->cssNorte, referencia: $this->tsNorte);

        foreach ([[$this->historiaAna, $this->pisoAna->id], [$sinPlan, null]] as [$historia, $plan]) {
            $this->modal($sinCentro, $historia, planContexto: $plan)
                ->call('abrir')
                ->assertSet('abierto', false)
                ->assertDispatched('toast');

            $this->modal($sinCentro, $historia, planContexto: $plan)
                ->set('tipoRecurso', 'pernocta')
                ->set('destinoId', $this->coleccion->id)
                ->call('confirmar')
                ->assertDispatched('toast');
        }

        $this->assertSame(0, Prescripcion::count());
    }

    /** TF-LHF-12 — Con plan queda ligada al plan (y su prestación); sin plan, con plan nulo; sin gestionar la historia, no. */
    #[Test]
    public function tf_lhf_12_prescripcion_con_y_sin_plan(): void
    {
        // Desde el plan: plan guardado y la prestación de la persona ligada a él
        $this->modal($this->tsNorte, $this->historiaAna, planContexto: $this->pisoAna->id)
            ->call('abrir', prestacionId: $this->pTaller->id)
            ->assertSet('abierto', true)
            ->set('tipoRecurso', 'pernocta')
            ->set('destinoId', $this->coleccion->id)
            ->call('confirmar')
            ->assertHasNoErrors();
        $conPlan = Prescripcion::where('ciudadano_id', $this->ana->id)->sole();
        $this->assertSame($this->pisoAna->id, $conPlan->plan_intervencion_id);
        $this->assertSame($this->pisoAna->id, PrestacionPersona::where('origen_id', $conPlan->id)->sole()->plan_id);

        // Desde la Historia Social, sin plan activo: se prescribe con plan nulo, sin error
        [$persona, $sinPlan] = $this->personaEnCentro($this->cssNorte, referencia: $this->tsNorte);
        $this->modal($this->tsNorte, $sinPlan)
            ->call('abrir')
            ->assertSet('abierto', true)
            ->assertSet('planId', null)
            ->set('tipoRecurso', 'pernocta')
            ->set('destinoId', $this->coleccion->id)
            ->call('confirmar')
            ->assertHasNoErrors();
        $this->assertNull(Prescripcion::where('ciudadano_id', $persona->id)->sole()->plan_intervencion_id);

        // Supervisión con intervención, del centro, también prescribe sin plan (L3 bis, opción C)
        $this->supNorte->assignRole('intervencion');
        $this->modal($this->supNorte->fresh(), $sinPlan)->call('abrir')->assertSet('abierto', true);

        // [negativo] Quien no gestiona la historia (otro centro) no prescribe sin plan
        $this->modal($this->psicologaVallecas, $sinPlan)
            ->call('abrir')
            ->assertSet('abierto', false)
            ->assertDispatched('toast', message: 'Para prescribir sin plan tienes que gestionar la Historia Social de la persona.');
        $this->modal($this->psicologaVallecas, $sinPlan)
            ->set('tipoRecurso', 'pernocta')
            ->set('destinoId', $this->coleccion->id)
            ->call('confirmar')
            ->assertHasErrors('destino');
        $this->assertSame(1, Prescripcion::where('ciudadano_id', $persona->id)->count());
    }

    /** L3 bis — Con varios planes activos, el profesional elige; sin elegir no se confirma. */
    #[Test]
    public function con_varios_planes_activos_elige_el_profesional(): void
    {
        $segundo = $this->planActivo($this->historiaAna, $this->planPsicologico, $this->cssNorte, $this->tsNorte);

        $modal = $this->modal($this->tsNorte, $this->historiaAna)
            ->call('abrir')
            ->assertSet('abierto', true)
            ->assertSet('planId', null)
            ->set('tipoRecurso', 'pernocta')
            ->set('destinoId', $this->coleccion->id)
            ->call('confirmar')
            ->assertHasErrors('destino');
        $this->assertSame(0, Prescripcion::count());

        $modal->set('planId', $segundo->id)->call('confirmar')->assertHasNoErrors();
        $this->assertSame($segundo->id, Prescripcion::sole()->plan_intervencion_id);
    }

    /**
     * Modal de prescripción de una historia, opcionalmente montado en la página de un plan.
     *
     * @param User $usuario
     * @param HistoriaSocial $historia
     * @param int|null $planContexto
     *
     * @return Testable
     */
    private function modal(User $usuario, HistoriaSocial $historia, ?int $planContexto = null): Testable
    {
        return Livewire::actingAs($usuario)->test(PrescribirRecursoModal::class, ['historiaId' => $historia->id, 'planContextoId' => $planContexto]);
    }
}
