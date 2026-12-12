<?php

namespace Modules\Consentimientos\Tests\Feature\Enganches;

use App\Models\HistoriaSocial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\InscripcionSesion;
use Modules\Centro\Models\SesionActividad;
use Modules\Centro\Services\Actividades\InscripcionActividadService;
use Modules\Centro\Services\PrescripcionService;
use Modules\Consentimientos\Services\VerificadorConsentimiento;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Services\AperturaHistoriaService;
use Modules\Intervencion\Services\PlanDeIntervencionService;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Exceptions\JustificacionRequeridaException;
use Modules\Requisitos\Exceptions\RequisitoNoCumplidoException;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Requisitos\Models\RequisitoJustificacion;
use Modules\Requisitos\Support\Condicion;
use Modules\Usuarios\Models\Cargo;
use Modules\Usuarios\Models\Profesional;
use Modules\Usuarios\Models\TipoRelacionProfesional;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Las acciones que exigen requisitos (TF-CON-30, 31 y 34): abrir la Historia Social, crear un plan
 * e inscribir en una actividad, libre o por prescripción. Citas, atención y derivación, en
 * `CitasTest` y `CircuitoTest`, sobre sus escenarios.
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class AccionesTest extends TestCase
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

    /** TF-CON-30 — Crear el PIA de Lucas exige la atención psicológica firmada por los dos titulares. [negativo] */
    #[Test]
    public function tf_con_30_crear_plan(): void
    {
        $this->requisitoConsentimiento(AccionRequisito::CrearPlan, AmbitoRequisito::TipoPlan, $this->planPia->id, $this->tipoPsico->id);

        $this->assertThrows(fn () => $this->crearPia(), RequisitoNoCumplidoException::class);
        $this->assertSame(0, PlanDeIntervencion::count());

        $this->otorgado($this->tipoPsico, $this->lucas, [$this->ana, $this->pedro]);

        $this->assertSame(EstadoPlan::Borrador, $this->crearPia()->estado);
    }

    /** TF-CON-30 — Abrir la Historia Social con un requisito sin cumplir: rechazado y sin historia. [negativo] */
    #[Test]
    public function tf_con_30_abrir_historia(): void
    {
        $this->requisitoConsentimiento(AccionRequisito::AbrirHistoria, AmbitoRequisito::Centro, $this->ciamVallecas->id, $this->tipoDatos->id);

        $this->assertThrows(fn () => app(AperturaHistoriaService::class)->abrir($this->pedro->id, $this->psicologaVallecas), RequisitoNoCumplidoException::class);
        $this->assertFalse(HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $this->pedro->id)->exists());

        $this->otorgado($this->tipoDatos, $this->pedro, [$this->pedro]);

        $this->assertSame($this->pedro->id, app(AperturaHistoriaService::class)->abrir($this->pedro->id, $this->psicologaVallecas)->ciudadano_id);
    }

    /**
     * TF-CON-31 — Salvable para menores en el CIAM: sin justificación, rechazado; con ella, inscrita
     * y la justificación vinculada a la inscripción. Por prescripción, igual; en otro centro no
     * aplica (el CIAM de Usera en lugar de `$centroJovenes`). [negativo]
     */
    #[Test]
    public function tf_con_31_inscribir(): void
    {
        $this->requisitoConsentimiento(AccionRequisito::InscribirActividad, AmbitoRequisito::Centro, $this->ciamVallecas->id, $this->tipoActividades->id, NivelRequisito::Salvable, Condicion::edadMenorQue(18));
        $inscripciones = app(InscripcionActividadService::class);
        $sesion = $this->sesionDe($this->actividadEn($this->ciamVallecas, 'Taller libre'));

        $this->assertThrows(fn () => $inscripciones->inscribir($sesion, $this->nina, $this->psicologaVallecas), JustificacionRequeridaException::class);
        $this->assertThrows(fn () => $inscripciones->inscribir($sesion, $this->nina, $this->psicologaVallecas, false, 'Demasiado corta'), JustificacionRequeridaException::class);
        $this->assertSame(0, InscripcionSesion::count());

        $inscripcion = $inscripciones->inscribir($sesion, $this->nina, $this->psicologaVallecas, false, 'La madre firmará la autorización el lunes.');
        $this->assertJustificadaEn($inscripcion);

        // Por prescripción
        $mixta = $this->actividadEn($this->ciamVallecas, 'Taller mixto');
        $mixta->update(['modo_acceso' => 'mixta']);
        $prescrita = $this->sesionDe($mixta);
        $this->assertThrows(fn () => $this->prescribir($prescrita), JustificacionRequeridaException::class);
        $this->assertSame(1, InscripcionSesion::count());

        $this->prescribir($prescrita, 'La madre firmará la autorización el lunes.');
        $this->assertJustificadaEn(InscripcionSesion::where('sesion_actividad_id', $prescrita->id)->sole());

        // En otro centro no aplica
        $enUsera = $inscripciones->inscribir($this->sesionDe($this->actividadEn($this->ciamUsera, 'Taller de Usera')), $this->nina, $this->psicologaUsera);
        $this->assertSame(0, RequisitoJustificacion::where('sujeto_id', $enUsera->id)->where('sujeto_type', InscripcionSesion::class)->count());
    }

    /** TF-CON-34 — Sin requisitos, abrir historia, crear plan e inscribir funcionan como antes y no dejan justificaciones. */
    #[Test]
    public function tf_con_34_sin_requisitos(): void
    {
        $this->assertSame($this->pedro->id, app(AperturaHistoriaService::class)->abrir($this->pedro->id, $this->psicologaVallecas)->ciudadano_id);
        $this->crearPia();
        app(InscripcionActividadService::class)->inscribir($this->sesionDe($this->actividadEn($this->ciamVallecas, 'Taller libre')), $this->nina, $this->psicologaVallecas);

        $this->assertSame(1, PlanDeIntervencion::count());
        $this->assertSame(1, InscripcionSesion::count());
        $this->assertSame(0, RequisitoJustificacion::count());
    }

    private function requisitoConsentimiento(AccionRequisito $accion, AmbitoRequisito $ambito, ?int $ambitoId, int $tipoId, NivelRequisito $nivel = NivelRequisito::Bloqueante, ?Condicion $condicion = null): RequisitoAccion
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

    private function crearPia(): PlanDeIntervencion
    {
        $historia = HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $this->lucas->id)->sole();

        return app(PlanDeIntervencionService::class)->crear(
            ['historia_id' => $historia->id, 'tipo_plan_id' => $this->planPia->id, 'estado' => EstadoPlan::Borrador, 'fecha_inicio' => '2026-12-15', 'version' => 1],
            $this->ciamVallecas,
            $this->psicologaVallecas,
        );
    }

    private function sesionDe(Actividad $actividad): SesionActividad
    {
        return SesionActividad::create(['actividad_id' => $actividad->id, 'fecha' => '2026-12-21', 'hora_inicio' => '10:00', 'hora_fin' => '12:00', 'estado' => 'programada']);
    }

    private function prescribir(SesionActividad $sesion, ?string $justificacion = null): void
    {
        // La prescripción guarda el perfil profesional de quien prescribe
        if ($this->psicologaVallecas->profesional_id === null) {
            $this->psicologaVallecas->update(['profesional_id' => Profesional::create([
                'nombre' => 'Psicóloga', 'apellido1' => 'Prueba', 'sexo' => 'F',
                'cargo_id' => Cargo::create(['nombre' => 'Psicólogo/a', 'slug' => 'psicologo', 'activo' => true])->id,
                'tipo_relacion_id' => TipoRelacionProfesional::firstOrCreate(['nombre' => 'Funcionario/a de carrera'], ['es_externo' => false, 'activo' => true])->id,
                'fecha_inicio' => '2020-01-01', 'activo' => true,
            ])->id]);
        }

        app(PrescripcionService::class)->crear([
            'profesional_id' => $this->psicologaVallecas->profesional_id,
            'ciudadano_id' => $this->nina->id,
            'plan_intervencion_id' => null,
            'tipo_destino' => 'sesion_actividad',
            'destino_id' => $sesion->id,
            'fecha_prescripcion' => today()->toDateString(),
        ], $this->psicologaVallecas, false, $justificacion);
    }

    private function assertJustificadaEn(InscripcionSesion $inscripcion): void
    {
        $justificacion = RequisitoJustificacion::where('sujeto_type', InscripcionSesion::class)->where('sujeto_id', $inscripcion->id)->sole();
        $this->assertSame($this->nina->id, $justificacion->ciudadano_id);
    }
}
