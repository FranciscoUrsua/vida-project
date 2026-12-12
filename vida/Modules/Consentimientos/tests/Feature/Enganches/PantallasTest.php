<?php

namespace Modules\Consentimientos\Tests\Feature\Enganches;

use App\Models\HistoriaSocial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Centro\Models\InscripcionSesion;
use Modules\Centro\Models\SesionActividad;
use Modules\Ciudadania\Http\Livewire\ActividadesPersona;
use Modules\Consentimientos\Services\VerificadorConsentimiento;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use Modules\Intervencion\Http\Livewire\PlanPage;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Requisitos\Models\RequisitoJustificacion;
use Modules\Requisitos\Support\Condicion;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-CON-33: las acciones Livewire de inscribir y crear plan, llamadas sin pasar por la
 * previsualización, las rechaza el servicio y la pantalla enseña el motivo, sin un 500. Dar cita,
 * en `CitasTest`, sobre el escenario de citas.
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class PantallasTest extends TestCase
{
    use ConsentimientosTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarConsentimientos();
        $this->planPia->update(['admite_entrada_directa' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** TF-CON-33 — Inscribir sin justificar un salvable: la pantalla pide la justificación y no inscribe. [negativo] */
    #[Test]
    public function tf_con_33_inscribir(): void
    {
        $this->requisito(AccionRequisito::InscribirActividad, AmbitoRequisito::Centro, $this->ciamVallecas->id, $this->tipoActividades->id, NivelRequisito::Salvable, Condicion::edadMenorQue(18));
        $actividad = $this->actividadEn($this->ciamVallecas, 'Taller libre');
        $sesion = SesionActividad::create(['actividad_id' => $actividad->id, 'fecha' => now()->addWeek()->toDateString(), 'hora_inicio' => '10:00', 'hora_fin' => '12:00', 'estado' => 'programada']);

        $pantalla = Livewire::actingAs($this->psicologaVallecas)->test(ActividadesPersona::class, ['ciudadanoId' => $this->nina->id]);

        // Sin elegir la actividad no hay previsualización: la llamada directa la rechaza el servicio
        $pantalla->set('sesionId', $sesion->id)->call('inscribir')
            ->assertOk()
            ->assertHasErrors('justificacionRequisitos');
        $this->assertSame(0, InscripcionSesion::count());

        // Con la actividad elegida, se ve el resultado y se puede justificar
        $pantalla->call('abrirInscripcion')->set('actividadId', $actividad->id)->set('sesionId', $sesion->id);
        $this->assertNotNull($pantalla->get('requisitosInscripcion'));
        $pantalla->assertSee('Justificación para hacerlo igualmente')
            ->set('justificacionRequisitos', 'La madre firmará la autorización el lunes.')
            ->call('inscribir')
            ->assertHasNoErrors();

        $inscripcion = InscripcionSesion::sole();
        $this->assertSame($inscripcion->id, RequisitoJustificacion::where('sujeto_type', InscripcionSesion::class)->sole()->sujeto_id);
    }

    /** TF-CON-33 — Crear el plan con un bloqueante sin cumplir: la pantalla da el motivo y no lo crea. [negativo] */
    #[Test]
    public function tf_con_33_crear_plan(): void
    {
        $this->requisito(AccionRequisito::CrearPlan, AmbitoRequisito::TipoPlan, $this->planPia->id, $this->tipoPsico->id);
        $historia = HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $this->lucas->id)->sole();

        $pantalla = Livewire::withQueryParams(['historia' => $historia->id])
            ->actingAs($this->psicologaVallecas)
            ->test(PlanPage::class)
            ->set('tipoPlanId', $this->planPia->id);

        // Elegir el tipo ya no crea el plan: enseña el requisito
        $this->assertSame(0, PlanDeIntervencion::count());
        $this->assertTrue($pantalla->get('requisitosPlan')->bloquea());
        $pantalla->assertSee('No se puede hacer: hay un requisito obligatorio sin cumplir.')
            // Con el atajo a la tarjeta de consentimientos de la ficha, donde se resuelve (paso 7)
            ->assertSeeHtml('href="'.e(route('ciudadania.ciudadano.ficha', $this->lucas->id).'#ficha-consentimientos').'"');

        // Llamar a la acción igualmente: rechazada por el servicio, con el mensaje
        $pantalla->call('crearNuevoPlan')->assertOk()->assertHasErrors('requisitos');
        $this->assertSame(0, PlanDeIntervencion::count());
    }

    private function requisito(AccionRequisito $accion, AmbitoRequisito $ambito, int $ambitoId, int $tipoId, NivelRequisito $nivel = NivelRequisito::Bloqueante, ?Condicion $condicion = null): RequisitoAccion
    {
        return RequisitoAccion::create([
            'accion' => $accion,
            'ambito_tipo' => $ambito,
            'ambito_id' => $ambitoId,
            'condicion' => $condicion?->aArray(),
            'tipo_requisito' => VerificadorConsentimiento::CLAVE,
            'parametros' => ['tipo_id' => $tipoId],
            'nivel' => $nivel,
            'activo' => true,
        ]);
    }
}
