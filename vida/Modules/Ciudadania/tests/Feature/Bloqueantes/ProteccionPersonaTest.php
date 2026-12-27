<?php

namespace Modules\Ciudadania\Tests\Feature\Bloqueantes;

use App\Models\Audit;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use App\Services\AmbitoUsuario;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Ciudadania\Http\Livewire\AltaCiudadano;
use Modules\Ciudadania\Http\Livewire\ProteccionPersona;
use Modules\Ciudadania\Models\ProteccionCiudadano;
use Modules\Ciudadania\Services\ProteccionCiudadanoService;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Http\Livewire\BuscarCiudadanoPage;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\PlanParticipante;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Marcar y desmarcar la protección especial de una persona (B11 de los bloqueantes de la 1.0):
 * el alta VVG la pone sola; la marcan intervención con acceso y la dirección del centro, con
 * motivo; la quitan la dirección del centro de la marca y quien la marcó mientras siga actuando con
 * la persona (decisión del 17 dic 2026). Cada cambio queda como registro inmutable y
 * auditado, y tiene efecto al instante.
 *
 * @see docs/instrucciones-cli/2026-12-bloqueantes-1-0.md (fase 3, TF-BLQ-25 a 28)
 */
class ProteccionPersonaTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    private ?User $otraDelCiam = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
    }

    /** TF-BLQ-25 — El alta VVG deja a la persona protegida, y quien la da de alta sigue con ella (abre la historia). */
    #[Test]
    public function tf_blq_25_alta_vvg_protege(): void
    {
        $alta = Livewire::actingAs($this->tsNorte)->test(AltaCiudadano::class)
            ->call('seleccionarExcepcionPadron', 'vvg')
            ->set('nombre', 'Lucía')
            ->set('apellido1', 'Prueba')
            ->set('sexo', 'M')
            ->call('guardar')
            ->assertHasNoErrors();

        $persona = Ciudadano::withoutGlobalScopes()->findOrFail($alta->get('ciudadanoIdCreado'));
        $this->assertTrue($persona->colectivo_extra_protegido);
        $this->assertTrue($persona->es_vvg);
        $this->assertSame('marcar', ProteccionCiudadano::where('ciudadano_id', $persona->id)->sole()->accion);

        // Trabajo en curso: abre la historia y sigue viendo a la persona
        $alta->set('abrirHistoria', true)->call('confirmarAlta')->assertHasNoErrors();
        app(AmbitoUsuario::class)->olvidar();
        $this->assertTrue(HistoriaSocial::where('ciudadano_id', $persona->id)->value('ciudadano_protegido'));
        $this->assertTrue($this->tsNorte->can('view', $persona->fresh()));
    }

    /** TF-BLQ-26 — Intervención con acceso marca con motivo y queda auditado; sin motivo, o sin acceso, se rechaza. [negativo] */
    #[Test]
    public function tf_blq_26_marcar_con_motivo(): void
    {
        $servicio = app(ProteccionCiudadanoService::class);

        try {
            $servicio->marcar($this->ana, $this->tsNorte, '   ');
            $this->fail('Sin motivo no se marca');
        } catch (ValidationException) {
        }
        $this->assertFalse($this->ana->fresh()->colectivo_extra_protegido);

        // [negativo] Intervención sin acceso a la persona (otro centro)
        $this->assertFalse(Gate::forUser($this->psicologaVallecas)->allows('marcarProtegida', $this->ana));

        $this->actingAs($this->tsNorte);
        $servicio->marcar($this->ana, $this->tsNorte, 'Situación de violencia comunicada por la persona');

        $this->assertTrue($this->ana->fresh()->colectivo_extra_protegido);
        $this->assertTrue($this->historiaAna->fresh()->ciudadano_protegido);
        $registro = ProteccionCiudadano::where('ciudadano_id', $this->ana->id)->sole();
        $this->assertSame(['marcar', $this->tsNorte->id, 'Situación de violencia comunicada por la persona'], [$registro->accion, $registro->usuario_id, $registro->motivo]);
        $this->assertTrue(Audit::where('ciudadano_id', $this->ana->id)->where('auditable_type', ProteccionCiudadano::class)->exists(), 'El cambio queda auditado');

        // Su profesional de referencia sigue trabajando con ella
        app(AmbitoUsuario::class)->olvidar();
        $this->assertTrue($this->tsNorte->can('update', $this->ana->fresh()));

        // Desde la ficha: la acción con su ventana de motivo
        Livewire::actingAs($this->tsNorte)->test(ProteccionPersona::class, ['ciudadanoId' => $this->marta->id])
            ->assertDontSee('Marcar protección especial');
    }

    /**
     * TF-BLQ-26 bis — Marca también intervención adscrita al centro de un plan en curso de la persona,
     * aunque su historia sea de otro centro: una víctima puede llegar a un centro especializado antes
     * o al margen de su CSS (DS-2026-12-16-01). Con el plan cerrado, o sin intervención, no. [negativo]
     */
    #[Test]
    public function tf_blq_26_bis_marca_quien_trabaja_con_ella_desde_un_plan(): void
    {
        $this->assertFalse(Gate::forUser($this->psicologaVallecas)->allows('marcarProtegida', $this->ana), 'Sin plan en su centro, no');

        $this->planActivo($this->historiaAna, $this->planPsicologico, $this->ciamVallecas, $this->psicologaVallecas);
        app(AmbitoUsuario::class)->olvidar();

        $this->assertTrue(Gate::forUser($this->psicologaVallecas)->allows('marcarProtegida', $this->ana));
        $this->assertFalse($this->psicologaVallecas->can('update', $this->ana), 'Marcar no le da la edición de la ficha');
        // [negativo] Desde el centro del plan, sin intervención (la dirección es solo supervisión)
        $this->assertFalse(Gate::forUser($this->directoraVallecas)->allows('marcarProtegida', $this->ana));
        // [negativo] Quitarla sigue siendo de la dirección del centro de su historia
        $this->assertFalse(Gate::forUser($this->psicologaVallecas)->allows('desmarcarProtegida', $this->ana));

        Livewire::actingAs($this->psicologaVallecas)->test(ProteccionPersona::class, ['ciudadanoId' => $this->ana->id])
            ->assertSee('Marcar protección especial')
            ->call('abrir', 'marcar')
            ->set('motivo', 'Violencia de género comunicada en el CIAM')
            ->call('confirmar')
            ->assertHasNoErrors();

        $this->assertTrue($this->ana->fresh()->colectivo_extra_protegido);
        $this->assertSame($this->psicologaVallecas->id, ProteccionCiudadano::where('ciudadano_id', $this->ana->id)->sole()->usuario_id);
        // Sigue trabajando con ella: su centro es el de un plan en curso (RN-17)
        app(AmbitoUsuario::class)->olvidar();
        $this->assertTrue($this->psicologaVallecas->can('view', $this->ana->fresh()));

        // [negativo] Con el plan cerrado, ya no trabaja con ella
        $otra = $this->personaEnCentro($this->cssNorte);
        $planCerrado = $this->planActivo($otra[1], $this->planPsicologico, $this->ciamVallecas, $this->psicologaVallecas);
        $planCerrado->forceFill(['estado' => EstadoPlan::Cerrado])->saveQuietly();
        app(AmbitoUsuario::class)->olvidar();
        $this->assertFalse(Gate::forUser($this->psicologaVallecas)->allows('marcarProtegida', $otra[0]));
    }

    /** TF-BLQ-27 — La dirección del centro desmarca con motivo; un TS no ve la acción ni puede llamarla. [negativo] */
    #[Test]
    public function tf_blq_27_desmarcar_solo_la_direccion(): void
    {
        $this->assertFalse(Gate::forUser($this->tsNorte)->allows('desmarcarProtegida', $this->marta));
        Livewire::actingAs($this->tsNorte)->test(ProteccionPersona::class, ['ciudadanoId' => $this->marta->id])
            ->assertDontSee('Retirar protección especial')
            ->call('abrir', 'desmarcar')
            ->assertForbidden();
        try {
            app(ProteccionCiudadanoService::class)->desmarcar($this->marta, $this->tsNorte, 'Error de registro');
            $this->fail('Un TS no desmarca');
        } catch (AuthorizationException) {
        }

        Livewire::actingAs($this->directoraNorte)->test(ProteccionPersona::class, ['ciudadanoId' => $this->marta->id])
            ->assertSee('Retirar protección especial')
            ->call('abrir', 'desmarcar')
            ->call('confirmar')
            ->assertHasErrors(['motivo'])
            ->set('motivo', 'Se marcó por error en el alta')
            ->call('confirmar')
            ->assertHasNoErrors();

        $this->assertFalse($this->marta->fresh()->colectivo_extra_protegido);
        $this->assertFalse($this->historiaMarta->fresh()->ciudadano_protegido);
        $this->assertSame('desmarcar', ProteccionCiudadano::where('ciudadano_id', $this->marta->id)->sole()->accion);
    }

    /**
     * TF-BLQ-27 bis — La retira quien la marcó o la dirección del centro desde el que se marcó
     * (DS-2026-12-16-02), no la del centro de la historia. Sin centro en la marca (anterior a la
     * decisión o sin registro), la del centro de la historia, como TF-BLQ-27. [negativo]
     */
    #[Test]
    public function tf_blq_27_bis_retira_quien_la_marco_o_la_direccion_de_su_centro(): void
    {
        $this->planActivo($this->historiaAna, $this->planPsicologico, $this->ciamVallecas, $this->psicologaVallecas);
        app(AmbitoUsuario::class)->olvidar();
        $this->actingAs($this->psicologaVallecas);
        $marca = app(ProteccionCiudadanoService::class)->marcar($this->ana, $this->psicologaVallecas, 'Violencia de género comunicada en el CIAM');
        $this->assertSame($this->ciamVallecas->id, $marca->centro_id, 'La marca guarda el centro desde el que se hizo');
        app(AmbitoUsuario::class)->olvidar();
        $ana = $this->ana->fresh();

        $this->assertTrue(Gate::forUser($this->psicologaVallecas)->allows('desmarcarProtegida', $ana));
        $this->assertTrue(Gate::forUser($this->directoraVallecas)->allows('desmarcarProtegida', $ana));
        // [negativo] Ni la dirección del centro de la historia ni su referencia
        $this->assertFalse(Gate::forUser($this->directoraNorte)->allows('desmarcarProtegida', $ana));
        $this->assertFalse(Gate::forUser($this->tsNorte)->allows('desmarcarProtegida', $ana));

        Livewire::actingAs($this->psicologaVallecas)->test(ProteccionPersona::class, ['ciudadanoId' => $ana->id])
            ->assertSee('Retirar protección especial')
            ->call('abrir', 'desmarcar')
            ->set('motivo', 'La persona lo pide tras la valoración')
            ->call('confirmar')
            ->assertHasNoErrors();
        $this->assertFalse($this->ana->fresh()->colectivo_extra_protegido);

        // Quien marcó desde su propia historia también la retira
        $this->actingAs($this->tsNorte);
        app(ProteccionCiudadanoService::class)->marcar($this->ana->fresh(), $this->tsNorte, 'Nueva situación de riesgo');
        app(AmbitoUsuario::class)->olvidar();
        $this->assertTrue(Gate::forUser($this->tsNorte)->allows('desmarcarProtegida', $this->ana->fresh()));
        $this->assertTrue(Gate::forUser($this->directoraNorte)->allows('desmarcarProtegida', $this->ana->fresh()));
        $this->assertFalse(Gate::forUser($this->psicologaVallecas)->allows('desmarcarProtegida', $this->ana->fresh()), 'Solo la última marca cuenta');

        // Marca anterior a la decisión, sin centro: quien la marcó (si sigue actuando con ella en el
        // plan más reciente del centro de su historia, TF-BLQ-71) y la dirección de ese centro
        ProteccionCiudadano::create(['ciudadano_id' => $this->marta->id, 'accion' => ProteccionCiudadano::MARCAR, 'motivo' => 'Anterior', 'usuario_id' => $this->psicologoNorte->id]);
        $this->participante($this->pisoMarta, $this->psicologoNorte);
        $this->assertTrue(Gate::forUser($this->psicologoNorte)->allows('desmarcarProtegida', $this->marta));
        $this->assertTrue(Gate::forUser($this->directoraNorte)->allows('desmarcarProtegida', $this->marta));
        $this->assertFalse(Gate::forUser($this->directoraVallecas)->allows('desmarcarProtegida', $this->marta));
    }

    /** TF-BLQ-65 — Quien marcó la retira si sigue con intervención, adscrita al centro de la marca y en el plan más reciente, aunque esté cerrado. */
    #[Test]
    public function tf_blq_65_quien_marco_la_retira_con_el_plan_cerrado(): void
    {
        $plan = $this->marcaDesdeElCiam();
        $plan->forceFill(['estado' => EstadoPlan::Cerrado])->saveQuietly();
        app(AmbitoUsuario::class)->olvidar();

        $this->assertTrue(Gate::forUser($this->psicologaVallecas)->allows('desmarcarProtegida', $this->ana->fresh()));

        $this->actingAs($this->psicologaVallecas);
        app(ProteccionCiudadanoService::class)->desmarcar($this->ana->fresh(), $this->psicologaVallecas, 'Objetivos del plan cumplidos');
        $this->assertFalse($this->ana->fresh()->colectivo_extra_protegido);
    }

    /** TF-BLQ-66 — Quien marcó ya no tiene el rol de intervención: no la retira. [negativo] */
    #[Test]
    public function tf_blq_66_sin_intervencion_no_la_retira(): void
    {
        $this->marcaDesdeElCiam();
        $this->psicologaVallecas->syncRoles(['consulta_basica']);
        app(AmbitoUsuario::class)->olvidar();

        $this->assertFalse(Gate::forUser($this->psicologaVallecas)->allows('desmarcarProtegida', $this->ana->fresh()));
        try {
            $this->actingAs($this->psicologaVallecas);
            app(ProteccionCiudadanoService::class)->desmarcar($this->ana->fresh(), $this->psicologaVallecas, 'Intento');
            $this->fail('Sin intervención no la retira');
        } catch (AuthorizationException) {
        }
        $this->assertTrue($this->ana->fresh()->colectivo_extra_protegido);
    }

    /** TF-BLQ-67 — Quien marcó ya no está adscrita al centro de la marca: no la retira. [negativo] */
    #[Test]
    public function tf_blq_67_fuera_del_centro_de_la_marca_no_la_retira(): void
    {
        $this->marcaDesdeElCiam();
        UsuarioUo::where('usuario_id', $this->psicologaVallecas->id)
            ->where('unidad_organizativa_id', $this->ciamVallecas->unidad_organizativa_id)
            ->update(['fecha_fin' => now()->subDay()->toDateString()]);
        app(AmbitoUsuario::class)->olvidar();

        $this->assertFalse(Gate::forUser($this->psicologaVallecas->fresh())->allows('desmarcarProtegida', $this->ana->fresh()));
    }

    /** TF-BLQ-68 — Quien marcó ya no es responsable ni participante del plan más reciente: no la retira. [negativo] */
    #[Test]
    public function tf_blq_68_sin_actuar_en_el_plan_no_la_retira(): void
    {
        $plan = $this->marcaDesdeElCiam();
        $plan->forceFill(['profesional_responsable_id' => $this->otraDelCiam()->id])->saveQuietly();
        app(AmbitoUsuario::class)->olvidar();

        $this->assertFalse(Gate::forUser($this->psicologaVallecas)->allows('desmarcarProtegida', $this->ana->fresh()));
    }

    /**
     * TF-BLQ-69 — Solo cuenta el plan más reciente del centro de la marca: ni un plan anterior del
     * mismo centro, aunque el nuevo empiece antes en `fecha_inicio`, ni un plan de otro centro. [negativo]
     */
    #[Test]
    public function tf_blq_69_ni_plan_anterior_ni_de_otro_centro(): void
    {
        $this->marcaDesdeElCiam();
        $nuevo = $this->planActivo($this->historiaAna, $this->planSocioeducativo, $this->ciamVallecas, $this->otraDelCiam());
        $nuevo->forceFill(['fecha_inicio' => '2025-01-01'])->saveQuietly();
        app(AmbitoUsuario::class)->olvidar();

        $this->assertFalse(Gate::forUser($this->psicologaVallecas)->allows('desmarcarProtegida', $this->ana->fresh()), 'Plan anterior del mismo centro');

        // Marta: marca desde el CSS Norte de quien también trabaja allí, pero su plan es del CIAM
        $this->adscribir($this->psicologaVallecas, $this->cssNorte->unidadOrganizativa);
        $this->planActivo($this->historiaMarta, $this->planPsicologico, $this->ciamVallecas, $this->psicologaVallecas);
        $this->marcaDirecta($this->marta, $this->psicologaVallecas, $this->cssNorte->id);
        app(AmbitoUsuario::class)->olvidar();

        $this->assertFalse(Gate::forUser($this->psicologaVallecas->fresh())->allows('desmarcarProtegida', $this->marta), 'Plan de otro centro');
        $this->participante($this->pisoMarta, $this->psicologaVallecas);
        $this->assertTrue(Gate::forUser($this->psicologaVallecas->fresh())->allows('desmarcarProtegida', $this->marta), 'En el plan más reciente del centro de la marca, sí');
    }

    /** TF-BLQ-70 — Si quien marcó ya no cumple las condiciones, la retira la supervisión adscrita al centro de la marca. */
    #[Test]
    public function tf_blq_70_la_supervision_del_centro_de_la_marca_la_retira(): void
    {
        $this->marcaDesdeElCiam();
        $this->psicologaVallecas->syncRoles(['consulta_basica']);
        app(AmbitoUsuario::class)->olvidar();

        $this->assertFalse(Gate::forUser($this->psicologaVallecas)->allows('desmarcarProtegida', $this->ana->fresh()));
        $this->assertFalse(Gate::forUser($this->directoraNorte)->allows('desmarcarProtegida', $this->ana->fresh()), 'No la del centro de la historia');

        Livewire::actingAs($this->directoraVallecas)->test(ProteccionPersona::class, ['ciudadanoId' => $this->ana->id])
            ->assertSee('Retirar protección especial')
            ->call('abrir', 'desmarcar')
            ->set('motivo', 'La profesional que la marcó ya no está en el centro')
            ->call('confirmar')
            ->assertHasNoErrors();
        $this->assertFalse($this->ana->fresh()->colectivo_extra_protegido);
    }

    /**
     * TF-BLQ-71 — Marca antigua sin centro: quien la marcó la retira si sigue con intervención y en el
     * plan más reciente del centro de la historia; si no está en ese plan, no [negativo]; la dirección
     * del centro de la historia, sí.
     */
    #[Test]
    public function tf_blq_71_marca_sin_centro_con_el_centro_de_la_historia(): void
    {
        $this->marcaDirecta($this->marta, $this->psicologoNorte, null);
        $this->participante($this->pisoMarta, $this->psicologoNorte);
        $this->assertTrue(Gate::forUser($this->psicologoNorte)->allows('desmarcarProtegida', $this->marta));

        [$otra, $historiaOtra] = $this->personaEnCentro($this->cssNorte, protegida: true, referencia: $this->tsNorte);
        $this->planActivo($historiaOtra, $this->planPiso, $this->cssNorte, $this->tsNorte);
        $this->marcaDirecta($otra, $this->tsNorte2, null);
        app(AmbitoUsuario::class)->olvidar();

        $this->assertFalse(Gate::forUser($this->tsNorte2)->allows('desmarcarProtegida', $otra));
        $this->assertTrue(Gate::forUser($this->directoraNorte)->allows('desmarcarProtegida', $otra));
    }

    /** TF-BLQ-72 — Participante del plan más reciente con la participación cerrada: no la retira [negativo]; activa, sí. */
    #[Test]
    public function tf_blq_72_participacion_cerrada_no_cuenta(): void
    {
        $plan = $this->planActivo($this->historiaAna, $this->planPsicologico, $this->ciamVallecas, $this->otraDelCiam());
        $participacion = $this->participante($plan, $this->psicologaVallecas);
        $participacion->forceFill(['fecha_fin' => now()->subDay()->toDateString()])->saveQuietly();
        $this->marcaDirecta($this->ana, $this->psicologaVallecas, $this->ciamVallecas->id);
        app(AmbitoUsuario::class)->olvidar();

        $this->assertFalse(Gate::forUser($this->psicologaVallecas)->allows('desmarcarProtegida', $this->ana->fresh()));

        $participacion->forceFill(['fecha_fin' => null])->saveQuietly();
        $this->assertTrue(Gate::forUser($this->psicologaVallecas)->allows('desmarcarProtegida', $this->ana->fresh()));
    }

    /**
     * TF-BLQ-73 — Marca sin centro de una persona sin historia, o con historia sin centro: la retira la
     * supervisión adscrita al último centro activo de quien la marcó, no la de otro de sus centros
     * ni la de una adscripción cerrada (DS-2026-12-17-01). [negativo]
     */
    #[Test]
    public function tf_blq_73_sin_ningun_centro_la_retira_la_direccion_de_quien_marco(): void
    {
        $sinHistoria = Ciudadano::factory()->create();
        $this->marcaDirecta($sinHistoria, $this->tsNorte, null);
        $uoSinCentro = UnidadOrganizativa::create(['nombre' => 'Unidad sin centro', 'tipo' => 'departamento', 'parent_id' => null, 'activa' => true]);
        $historiaSinCentro = Ciudadano::factory()->create();
        HistoriaSocial::create(['ciudadano_id' => $historiaSinCentro->id, 'unidad_organizativa_id' => $uoSinCentro->id, 'ciudadano_protegido' => true, 'estado' => 'abierta']);
        $this->marcaDirecta($historiaSinCentro, $this->tsNorte, null);
        $retiran = function (Ciudadano $persona): array {
            app(AmbitoUsuario::class)->olvidar();

            return [
                Gate::forUser($this->directoraNorte->fresh())->allows('desmarcarProtegida', $persona),
                Gate::forUser($this->directoraVallecas->fresh())->allows('desmarcarProtegida', $persona),
            ];
        };

        UsuarioUo::where('usuario_id', $this->tsNorte->id)->update(['fecha_inicio' => '2026-01-01']);
        $adscripcionVallecas = UsuarioUo::create(['usuario_id' => $this->tsNorte->id, 'unidad_organizativa_id' => $this->ciamVallecas->unidad_organizativa_id, 'tipo_vinculo' => 'interno', 'fecha_inicio' => '2026-03-01']);

        foreach ([$sinHistoria, $historiaSinCentro] as $persona) {
            $fechar = fn (array $cambios) => UsuarioUo::whereKey($adscripcionVallecas->id)->update($cambios);

            $this->assertSame([false, true], $retiran($persona), 'La adscripción más reciente');
            $this->assertFalse(Gate::forUser($this->tsNorte->fresh())->allows('desmarcarProtegida', $persona), 'Quien marcó no gana una vía nueva');
            $fechar(['fecha_inicio' => '2026-01-01']);
            $this->assertSame([false, true], $retiran($persona), 'A igual fecha, la creada después');
            $fechar(['fecha_inicio' => '2025-06-01']);
            $this->assertSame([true, false], $retiran($persona), 'La otra es más antigua');
            $fechar(['fecha_inicio' => '2026-03-01', 'fecha_fin' => now()->subDay()->toDateString()]);
            $this->assertSame([true, false], $retiran($persona), 'Una adscripción cerrada no cuenta');
            $fechar(['fecha_fin' => null]);
        }

        UsuarioUo::where('usuario_id', $this->tsNorte->id)->update(['fecha_fin' => now()->subDay()->toDateString()]);
        $this->assertSame([false, false], $retiran($sinHistoria), 'Quien marcó ya no tiene centro');
    }

    /**
     * TF-BLQ-74 — Un plan antiguo sin centro cuenta como del centro de su historia para quien marcó;
     * si hay uno posterior en ese centro, manda el posterior (DS-2026-12-17-01).
     */
    #[Test]
    public function tf_blq_74_plan_antiguo_sin_centro(): void
    {
        $this->participante($this->pisoMarta, $this->psicologoNorte);
        $this->pisoMarta->forceFill(['centro_id' => null])->saveQuietly();
        $this->marcaDirecta($this->marta, $this->psicologoNorte, $this->cssNorte->id);
        app(AmbitoUsuario::class)->olvidar();
        $this->assertTrue(Gate::forUser($this->psicologoNorte)->allows('desmarcarProtegida', $this->marta));

        // [negativo] El mismo plan no es del centro de otra marca, aunque quien marcó trabaje también en él
        $this->adscribir($this->psicologoNorte, $this->ciamVallecas->unidadOrganizativa);
        $this->marcaDirecta($this->marta, $this->psicologoNorte, $this->ciamVallecas->id);
        app(AmbitoUsuario::class)->olvidar();
        $this->assertFalse(Gate::forUser($this->psicologoNorte->fresh())->allows('desmarcarProtegida', $this->marta));

        $this->marcaDirecta($this->marta, $this->psicologoNorte, $this->cssNorte->id);
        $this->planActivo($this->historiaMarta, $this->planPsicologico, $this->cssNorte, $this->tsNorte);
        $this->assertFalse(Gate::forUser($this->psicologoNorte->fresh())->allows('desmarcarProtegida', $this->marta), 'Manda el posterior');
    }

    /** TF-BLQ-75 — Sin adscripción vigente a un centro activo no se marca, por ninguna vía; con ella, sí (DS-2026-12-17-01). [negativo] */
    #[Test]
    public function tf_blq_75_sin_centro_no_se_marca(): void
    {
        $sinHistoria = Ciudadano::factory()->create();
        $this->assertTrue(Gate::forUser($this->tsNorte)->allows('marcarProtegida', $sinHistoria));

        UsuarioUo::where('usuario_id', $this->tsNorte->id)->update(['fecha_fin' => now()->subDay()->toDateString()]);
        app(AmbitoUsuario::class)->olvidar();
        $ts = $this->tsNorte->fresh();
        $this->assertTrue($ts->can('update', $sinHistoria), 'Cumple el resto de la regla');
        $this->assertFalse(Gate::forUser($ts)->allows('marcarProtegida', $sinHistoria));
        try {
            app(ProteccionCiudadanoService::class)->marcar($sinHistoria, $ts, 'Riesgo');
            $this->fail('Sin centro no se marca');
        } catch (AuthorizationException) {
        }
        $this->assertFalse($sinHistoria->fresh()->colectivo_extra_protegido);

        // Adscrita solo a una unidad sin centro: tampoco
        $uoSinCentro = UnidadOrganizativa::create(['nombre' => 'Unidad sin centro', 'tipo' => 'departamento', 'parent_id' => null, 'activa' => true]);
        $this->adscribir($ts, $uoSinCentro);
        app(AmbitoUsuario::class)->olvidar();
        $this->assertFalse(Gate::forUser($ts->fresh())->allows('marcarProtegida', $sinHistoria));
    }

    /** TF-BLQ-28 — Tras marcar, una coordinación de otra UO ve a la persona enmascarada en el buscador. [negativo] */
    #[Test]
    public function tf_blq_28_efecto_inmediato_en_el_buscador(): void
    {
        $antes = $this->buscarAna();
        $this->assertNotNull($antes['nombre'], 'Antes de marcar, se ve');

        $this->actingAs($this->tsNorte);
        app(ProteccionCiudadanoService::class)->marcar($this->ana, $this->tsNorte, 'Riesgo para la persona');
        app(AmbitoUsuario::class)->olvidar();

        $despues = $this->buscarAna();
        $this->assertNull($despues['nombre'], 'Enmascarada');
        $this->assertSame('solicitar_acceso', $despues['accion']);
    }

    /** La psicóloga del CIAM marca a Ana desde su plan en el CIAM; devuelve ese plan. */
    private function marcaDesdeElCiam(): PlanDeIntervencion
    {
        $plan = $this->planActivo($this->historiaAna, $this->planPsicologico, $this->ciamVallecas, $this->psicologaVallecas);
        app(AmbitoUsuario::class)->olvidar();
        $this->actingAs($this->psicologaVallecas);
        $marca = app(ProteccionCiudadanoService::class)->marcar($this->ana, $this->psicologaVallecas, 'Violencia de género comunicada en el CIAM');
        $this->assertSame($this->ciamVallecas->id, $marca->centro_id);
        app(AmbitoUsuario::class)->olvidar();

        return $plan;
    }

    private function otraDelCiam(): User
    {
        return $this->otraDelCiam ??= $this->profesionalCon('ts.vallecas', 'intervencion', $this->ciamVallecas, 'Trabajador/a social');
    }

    private function marcaDirecta(Ciudadano $persona, User $quien, ?int $centroId): void
    {
        $persona->forceFill(['colectivo_extra_protegido' => true])->saveQuietly();
        ProteccionCiudadano::create(['ciudadano_id' => $persona->id, 'accion' => ProteccionCiudadano::MARCAR, 'motivo' => 'Riesgo', 'usuario_id' => $quien->id, 'centro_id' => $centroId]);
    }

    private function participante(PlanDeIntervencion $plan, User $usuario): PlanParticipante
    {
        return PlanParticipante::create(['plan_id' => $plan->id, 'user_id' => $usuario->id, 'rol_en_plan' => 'Apoyo', 'fecha_inicio' => now()->subMonth()->toDateString()]);
    }

    /** @return array<string, mixed> */
    private function buscarAna(): array
    {
        $resultados = Livewire::actingAs($this->coordIgualdad)->test(BuscarCiudadanoPage::class)
            ->set('campoBusqueda', 'nombre')
            ->set('query', $this->ana->nombre.' '.$this->ana->apellido1)
            ->call('buscar')
            ->get('resultados');

        return collect($resultados)->firstWhere('ciudadano_id', $this->ana->id) ?? $this->fail('Ana no sale en el buscador');
    }
}
