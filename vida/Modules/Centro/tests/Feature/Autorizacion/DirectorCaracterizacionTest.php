<?php

namespace Modules\Centro\Tests\Feature\Autorizacion;

use App\Models\AccesoProtegido;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Centro\Models\Centro;
use Modules\Centro\Policies\CentroPolicy;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Usuarios\Models\Cargo;
use Modules\Usuarios\Models\Profesional;
use Modules\Usuarios\Models\TipoRelacionProfesional;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-AUT-07 — Caracterización del «Director» en la Fase 1: la regla sigue siendo el nombramiento
 * (`DirectorCentro`), ahora concentrada en `CentroPolicy` y `AccesoProtegidoPolicy`. Fija lo que
 * cambiaría con D-1 (DS-2026-12-01-09): un director con `supervision` adscrita a otra UO hoy
 * edita el centro y resuelve los accesos de sus personas.
 *
 * @see docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md
 */
class DirectorCaracterizacionTest extends TestCase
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

    /** TF-AUT-07 — Nombrado director del CSS Norte con supervisión adscrita al CSS Sur: hoy edita el CSS Norte y resuelve sus accesos; la supervisión del Norte sin nombramiento, no. */
    #[Test]
    public function tf_aut_07_el_nombramiento_decide_hoy(): void
    {
        $profesional = Profesional::create([
            'nombre' => 'Director',
            'apellido1' => 'Ajeno',
            'sexo' => 'M',
            'cargo_id' => Cargo::firstOrCreate(['nombre' => 'Dirección de centro'], ['activo' => true])->id,
            'tipo_relacion_id' => TipoRelacionProfesional::firstOrCreate(['nombre' => 'Funcionario/a de carrera'], ['es_externo' => false, 'activo' => true])->id,
            'fecha_inicio' => '2020-01-01',
            'activo' => true,
        ]);
        $directorAjeno = $this->usuario('director.ajeno', 'supervision', $this->uoCssSur, $profesional);
        $this->cssNorte->nombrarDirector(['profesional_id' => $profesional->id, 'fecha_inicio' => '2026-10-01']);

        // La directora anterior sigue con `supervision` en la UO del Norte, ya sin nombramiento
        $supervisionNorte = $this->directoraNorte;

        $this->assertTrue($directorAjeno->can('update', $this->cssNorte->fresh()));
        $this->assertTrue($directorAjeno->can('gestionarCalendario', $this->cssNorte->fresh()));
        $this->assertTrue($directorAjeno->can('gestionarAlgunCalendario', Centro::class));
        $this->assertContains($this->cssNorte->id, app(CentroPolicy::class)->centrosConCalendario($directorAjeno)->pluck('id')->all());

        $this->assertFalse($supervisionNorte->can('update', $this->cssNorte->fresh()));

        // Persona protegida del CSS Norte y una solicitud de acceso de otra profesional
        $persona = Ciudadano::factory()->create(['colectivo_extra_protegido' => true]);
        HistoriaSocial::create(['ciudadano_id' => $persona->id, 'unidad_organizativa_id' => $this->uoCssNorte->id, 'estado' => 'abierta', 'ciudadano_protegido' => true]);
        $acceso = AccesoProtegido::create([
            'usuario_id' => $this->psicologa->id, 'solicitante_id' => $this->psicologa->id, 'ciudadano_id' => $persona->id,
            'justificacion' => 'Coordinación del caso', 'estado' => 'pendiente',
        ]);

        // Con director nombrado, resuelve solo él (aunque su supervisión esté en otra UO)
        $this->assertTrue($directorAjeno->can('resolver', $acceso));
        $this->assertFalse($supervisionNorte->can('resolver', $acceso));
        $this->assertFalse($this->psicologa->can('resolver', $acceso));
    }
}
