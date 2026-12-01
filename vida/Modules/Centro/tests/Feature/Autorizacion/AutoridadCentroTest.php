<?php

namespace Modules\Centro\Tests\Feature\Autorizacion;

use App\Models\AccesoProtegido;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\User;
use App\Services\ResolucionAccesoProtegido;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Centro\Models\Centro;
use Modules\Centro\Policies\CentroPolicy;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Mensajes\Models\Alerta;
use Modules\Usuarios\Models\Cargo;
use Modules\Usuarios\Models\Profesional;
use Modules\Usuarios\Models\TipoRelacionProfesional;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-AUT-10 a 13 — D-1 (DS-2026-12-01-09): la autoridad del centro (editarlo, su horario, sus
 * cierres y exclusiones, y resolver los accesos a sus personas protegidas, RN-18) es de la
 * supervisión adscrita directamente a su UO. El nombramiento de director no da permisos.
 * Sustituye a la caracterización de la Fase 1 (TF-AUT-07).
 *
 * @see docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md
 */
class AutoridadCentroTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    /**
     * Organigrama de Tipo de Centro.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
    }

    /** TF-AUT-10 — Nombrado director del CSS Norte con supervisión adscrita al CSS Sur: no edita el Norte ni resuelve sus accesos. [negativo] */
    #[Test]
    public function tf_aut_10_el_nombramiento_no_da_autoridad(): void
    {
        $profesional = $this->profesional('Director', 'Ajeno');
        $directorAjeno = $this->usuario('director.ajeno', 'supervision', $this->uoCssSur, $profesional);
        $this->cssNorte->nombrarDirector(['profesional_id' => $profesional->id, 'fecha_inicio' => '2026-10-01']);
        $norte = $this->cssNorte->fresh();

        $this->assertFalse($directorAjeno->can('update', $norte));
        $this->assertFalse($directorAjeno->can('gestionarCalendario', $norte));
        $this->assertFalse($directorAjeno->can('excluirCatalogo', $norte));
        $this->assertNotContains($norte->id, app(CentroPolicy::class)->centrosConCalendario($directorAjeno)->pluck('id')->all());

        $acceso = $this->solicitudEn($this->uoCssNorte->id);
        $this->assertFalse($directorAjeno->can('resolver', $acceso));
        $this->assertFalse(app(ResolucionAccesoProtegido::class)->resolutores($acceso->ciudadano_id)->contains('id', $directorAjeno->id));
    }

    /** TF-AUT-11 — Supervisión adscrita al CSS Norte sin nombramiento: edita, gestiona el calendario y resuelve; con director nombrado, resuelven las dos y el aviso llega a ambas. */
    #[Test]
    public function tf_aut_11_la_supervision_adscrita_sin_nombramiento(): void
    {
        $supervisora = $this->usuario('supervisora.norte', 'supervision', $this->uoCssNorte);
        $norte = $this->cssNorte->fresh();

        $this->assertTrue($supervisora->can('update', $norte));
        $this->assertTrue($supervisora->can('gestionarCalendario', $norte));
        $this->assertTrue($supervisora->can('excluirCatalogo', $norte));
        $this->assertTrue($supervisora->can('gestionarAlgunCalendario', Centro::class));
        $this->assertSame([$norte->id], app(CentroPolicy::class)->centrosConCalendario($supervisora)->pluck('id')->all());

        // La directora del helper sigue nombrada en el Norte: resuelven las dos y las dos reciben el aviso
        $persona = $this->personaProtegidaEn($this->uoCssNorte->id);
        $acceso = app(ResolucionAccesoProtegido::class)->solicitar($this->psicologa, $persona->id, 'Coordinación del caso con el CIAM');

        $this->assertTrue($supervisora->can('resolver', $acceso));
        $this->assertTrue($this->directoraNorte->can('resolver', $acceso));
        $avisadas = Alerta::where('origen_type', AccesoProtegido::class)->where('origen_id', $acceso->id)->pluck('destinatario_usuario_id')->sort()->values()->all();
        $this->assertSame(collect([$supervisora->id, $this->directoraNorte->id])->sort()->values()->all(), $avisadas);
    }

    /** TF-AUT-12 — La directora nombrada puede por su supervisión adscrita; sin `supervision` pierde la autoridad aunque siga nombrada. [negativo] */
    #[Test]
    public function tf_aut_12_sin_supervision_no_basta_el_nombramiento(): void
    {
        $norte = $this->cssNorte->fresh();
        $acceso = $this->solicitudEn($this->uoCssNorte->id);
        $this->assertTrue($this->directoraNorte->can('update', $norte));
        $this->assertTrue($this->directoraNorte->can('resolver', $acceso));

        $this->directoraNorte->syncRoles(['intervencion']);
        $directora = User::find($this->directoraNorte->id);
        $this->assertNotNull($norte->directorActivo(), 'sigue nombrada');

        $this->assertFalse($directora->can('update', $norte));
        $this->assertFalse($directora->can('gestionarCalendario', $norte));
        $this->assertFalse($directora->can('gestionarAlgunCalendario', Centro::class));
        $this->assertFalse($directora->can('resolver', $acceso));
    }

    /** TF-AUT-13 — La supervisión de una UO superior ve el centro pero no lo edita ni resuelve sus accesos. [negativo] */
    #[Test]
    public function tf_aut_13_la_uo_superior_no_tiene_la_autoridad(): void
    {
        $jefaJunta = $this->usuario('jefa.junta.norte', 'supervision', $this->uoJuntaNorte);
        $norte = $this->cssNorte->fresh();

        $this->assertTrue($jefaJunta->can('view', $norte), 'el centro está en su ámbito');
        $this->assertFalse($jefaJunta->can('update', $norte));
        $this->assertFalse($jefaJunta->can('gestionarCalendario', $norte));
        $this->assertNotContains($norte->id, app(CentroPolicy::class)->centrosConCalendario($jefaJunta)->pluck('id')->all());

        $acceso = $this->solicitudEn($this->uoCssNorte->id);
        $this->assertFalse($jefaJunta->can('resolver', $acceso));
    }

    /**
     * Profesional con cargo de dirección, para nombrarlo director.
     *
     * @param string $nombre
     * @param string $apellido
     *
     * @return Profesional
     */
    private function profesional(string $nombre, string $apellido): Profesional
    {
        return Profesional::create([
            'nombre' => $nombre,
            'apellido1' => $apellido,
            'sexo' => 'M',
            'cargo_id' => Cargo::firstOrCreate(['nombre' => 'Dirección de centro'], ['activo' => true])->id,
            'tipo_relacion_id' => TipoRelacionProfesional::firstOrCreate(['nombre' => 'Funcionario/a de carrera'], ['es_externo' => false, 'activo' => true])->id,
            'fecha_inicio' => '2020-01-01',
            'activo' => true,
        ]);
    }

    /**
     * Persona protegida con Historia Social abierta en la UO indicada.
     *
     * @param int $uoId
     *
     * @return Ciudadano
     */
    private function personaProtegidaEn(int $uoId): Ciudadano
    {
        $persona = Ciudadano::factory()->create(['colectivo_extra_protegido' => true]);
        HistoriaSocial::create(['ciudadano_id' => $persona->id, 'unidad_organizativa_id' => $uoId, 'estado' => 'abierta', 'ciudadano_protegido' => true]);

        return $persona;
    }

    /**
     * Solicitud pendiente de la psicóloga del CIAM sobre una persona protegida de la UO indicada.
     *
     * @param int $uoId
     *
     * @return AccesoProtegido
     */
    private function solicitudEn(int $uoId): AccesoProtegido
    {
        return AccesoProtegido::create([
            'usuario_id' => $this->psicologa->id, 'solicitante_id' => $this->psicologa->id,
            'ciudadano_id' => $this->personaProtegidaEn($uoId)->id,
            'justificacion' => 'Coordinación del caso', 'estado' => 'pendiente',
        ]);
    }
}
