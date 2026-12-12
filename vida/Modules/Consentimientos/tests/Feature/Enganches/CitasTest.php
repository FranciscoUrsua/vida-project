<?php

namespace Modules\Consentimientos\Tests\Feature\Enganches;

use App\Models\Ciudadano;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Agenda\Enums\AccionCitaEvento;
use Modules\Agenda\Enums\ModoAsignacionCita;
use Modules\Agenda\Livewire\Citas\CitaDirectaPage;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\CitaEvento;
use Modules\Agenda\Models\SolicitudCita;
use Modules\Agenda\Services\Citas\CitacionService;
use Modules\Agenda\Services\Citas\CitaPrevia\CitaExternaRecibida;
use Modules\Agenda\Services\Citas\SolicitudCitaService;
use Modules\Agenda\Tests\Concerns\CitasTestSetup;
use Modules\Ciudadania\Models\CiudadanoIdentificador;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Exceptions\JustificacionRequeridaException;
use Modules\Requisitos\Exceptions\RequisitoNoCumplidoException;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Requisitos\Models\RequisitoJustificacion;
use Modules\Requisitos\Services\RegistroTiposRequisito;
use Modules\Requisitos\Support\Condicion;
use Modules\Requisitos\Tests\Concerns\TipoRequisitoDePrueba;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Dar cita con requisitos (TF-CON-32, la parte de citas; TF-CON-34 de las citas), sobre el
 * escenario de citas: un requisito para menores en el centro de las citas en lugar de `$nina` en
 * el CIAM.
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class CitasTest extends TestCase
{
    use CitasTestSetup;
    use RefreshDatabase;

    private Ciudadano $menor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEscenarioCitas();
        app(RegistroTiposRequisito::class)->registrar(new TipoRequisitoDePrueba);

        $this->menor = Ciudadano::factory()->create(['nombre' => 'Nina', 'fecha_nacimiento' => '2014-08-08']);
        CiudadanoIdentificador::create(['ciudadano_id' => $this->menor->id, 'tipo' => 'dni', 'valor' => '87654321X', 'fecha_inicio' => '2020-01-01']);
        $this->tsr->givePermissionTo('derivacion.registrar_resultado');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** TF-CON-32 — Los tres flujos internos rechazan a la menor sin dejar cita ni solicitud. [negativo] */
    #[Test]
    public function tf_con_32_flujos_internos_rechazan(): void
    {
        $this->requisitoMenores(NivelRequisito::Bloqueante);
        $solicitud = $this->solicitud();
        $slots = SolicitudCita::count();

        $this->assertThrows(fn () => app(CitacionService::class)->citar($solicitud, $this->slotDe($this->tsr, '2026-10-07', '09:00'), ModoAsignacionCita::ProfesionalConcreto, $this->consulta), RequisitoNoCumplidoException::class);
        $this->assertThrows(fn () => app(CitacionService::class)->citarDirecto($this->datos(), $this->slotDe($this->tsr, '2026-10-07', '11:00'), ModoAsignacionCita::ProfesionalConcreto, $this->consulta), RequisitoNoCumplidoException::class);
        $this->assertThrows(fn () => app(CitacionService::class)->citarEnAgendaPropia($this->datos(), $this->slotDe($this->tsr, '2026-10-07', '12:00'), $this->tsr), RequisitoNoCumplidoException::class);

        $this->assertSame(0, Cita::where('ciudadano_id', $this->menor->id)->count());
        $this->assertSame($slots, SolicitudCita::count());

        // A un adulto no se le exige
        $this->assertSame($this->maria->id, app(CitacionService::class)->citarDirecto($this->datos($this->maria), $this->slotDe($this->tsr, '2026-10-07', '11:00'), ModoAsignacionCita::ProfesionalConcreto, $this->consulta)->ciudadano_id);
    }

    /** TF-CON-32 — Un salvable pide la justificación; con ella, cita y justificación vinculada. */
    #[Test]
    public function tf_con_32_salvable_con_justificacion(): void
    {
        $this->requisitoMenores(NivelRequisito::Salvable);
        $slot = $this->slotDe($this->tsr, '2026-10-07', '09:00');

        $this->assertThrows(fn () => app(CitacionService::class)->citarDirecto($this->datos(), $slot, ModoAsignacionCita::ProfesionalConcreto, $this->consulta), JustificacionRequeridaException::class);

        $cita = app(CitacionService::class)->citarDirecto($this->datos(), $slot, ModoAsignacionCita::ProfesionalConcreto, $this->consulta, 'La madre lo traerá firmado a la cita.');

        $justificacion = RequisitoJustificacion::sole();
        $this->assertSame([Cita::class, $cita->id], [$justificacion->sujeto_type, $justificacion->sujeto_id]);
    }

    /** TF-CON-32 — El canal externo no se bloquea: crea la cita y deja el evento «requisitos pendientes». */
    #[Test]
    public function tf_con_32_canal_externo_avisa(): void
    {
        $this->requisitoMenores(NivelRequisito::Bloqueante);

        $cita = app(CitacionService::class)->recibirExterna($this->externa('EXT-1', $this->slotDe($this->tsr, '2026-10-07', '09:00')->id, '87654321X'))['cita'];

        $this->assertSame($this->menor->id, $cita->ciudadano_id);
        $this->assertTrue(CitaEvento::where('cita_id', $cita->id)->where('accion', AccionCitaEvento::RequisitosPendientes)->exists());

        // Persona sin identificar: no hay a quién verificar, sin evento
        $otra = app(CitacionService::class)->recibirExterna($this->externa('EXT-2', $this->slotDe($this->tsr, '2026-10-07', '11:00')->id, null))['cita'];
        $this->assertFalse(CitaEvento::where('cita_id', $otra->id)->where('accion', AccionCitaEvento::RequisitosPendientes)->exists());
    }

    /** TF-CON-33 — Dar cita desde la pantalla: el bloqueante se enseña y la llamada directa la rechaza el servicio, sin un 500. [negativo] */
    #[Test]
    public function tf_con_33_pantalla_de_cita(): void
    {
        $this->requisitoMenores(NivelRequisito::Bloqueante);

        $pagina = Livewire::withQueryParams(['ciudadano' => $this->menor->id])
            ->actingAs($this->consulta)
            ->test(CitaDirectaPage::class)
            ->set('formSolicitud.tipo_cita_id', (string) $this->tipoInformacion->id)
            ->set('formSolicitud.destino', 'profesional_concreto')
            ->set('formSolicitud.profesional_destino_id', (string) $this->tsr->id)
            ->call('buscarHuecos');

        $this->assertTrue($pagina->get('requisitosCita')->bloquea());
        $propuesta = collect($pagina->get('propuestas'))->first();

        $pagina->call('citar', $propuesta['slot_id'])->assertOk()->assertHasErrors('requisitos');
        $this->assertSame(0, Cita::where('ciudadano_id', $this->menor->id)->count());
        $this->assertNotNull($pagina->get('propuestas'));
    }

    /** TF-CON-34 — Sin requisitos, los tres flujos y el canal externo funcionan como antes. */
    #[Test]
    public function tf_con_34_sin_requisitos(): void
    {
        $citacion = app(CitacionService::class);

        $citacion->citar($this->solicitud(), $this->slotDe($this->tsr, '2026-10-07', '09:00'), ModoAsignacionCita::ProfesionalConcreto, $this->consulta);
        $citacion->citarDirecto($this->datos(), $this->slotDe($this->tsr, '2026-10-08', '09:00'), ModoAsignacionCita::ProfesionalConcreto, $this->consulta);
        $citacion->citarEnAgendaPropia($this->datos(), $this->slotDe($this->tsr, '2026-10-09', '09:00'), $this->tsr);
        $externa = $citacion->recibirExterna($this->externa('EXT-3', $this->slotDe($this->tsr, '2026-10-12', '09:00')->id, '87654321X'))['cita'];

        $this->assertSame(4, Cita::where('ciudadano_id', $this->menor->id)->count());
        $this->assertFalse(CitaEvento::where('cita_id', $externa->id)->where('accion', AccionCitaEvento::RequisitosPendientes)->exists());
        $this->assertSame(0, RequisitoJustificacion::count());
    }

    private function requisitoMenores(NivelRequisito $nivel): void
    {
        RequisitoAccion::create([
            'accion' => AccionRequisito::DarCita,
            'ambito_tipo' => AmbitoRequisito::Centro,
            'ambito_id' => $this->centro->id,
            'condicion' => Condicion::edadMenorQue(18)->aArray(),
            'tipo_requisito' => TipoRequisitoDePrueba::CLAVE,
            'parametros' => ['resultado' => 'no_cumple'],
            'nivel' => $nivel,
            'activo' => true,
        ]);
    }

    private function solicitud(): SolicitudCita
    {
        return app(SolicitudCitaService::class)->crear($this->datos(), $this->consulta);
    }

    /** @return array<string, mixed> */
    private function datos(?Ciudadano $persona = null): array
    {
        return [
            'ciudadano_id' => ($persona ?? $this->menor)->id,
            'centro_id' => $this->centro->id,
            'tipo_cita_id' => $this->tipoInformacion->id,
            'urgencia' => 'ordinaria',
            'destino' => 'profesional_concreto',
            'profesional_destino_id' => $this->tsr->id,
        ];
    }

    private function externa(string $referencia, int $slotId, ?string $documento): CitaExternaRecibida
    {
        return new CitaExternaRecibida($slotId, $referencia, $this->tipoInformacion->id, $documento === null ? null : 'dni', $documento, ['nombre' => 'Nina']);
    }
}
