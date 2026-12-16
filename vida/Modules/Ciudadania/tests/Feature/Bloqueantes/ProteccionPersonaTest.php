<?php

namespace Modules\Ciudadania\Tests\Feature\Bloqueantes;

use App\Models\Audit;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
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
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Marcar y desmarcar la protección especial de una persona (B11 de los bloqueantes de la 1.0):
 * el alta VVG la pone sola; la marcan intervención con acceso y la dirección del centro, con
 * motivo; la quita solo la dirección del centro. Cada cambio queda como registro inmutable y
 * auditado, y tiene efecto al instante.
 *
 * @see docs/instrucciones-cli/2026-12-bloqueantes-1-0.md (fase 3, TF-BLQ-25 a 28)
 */
class ProteccionPersonaTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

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

        // Marca anterior a la decisión, sin centro: quien la marcó y la dirección del centro de la historia
        ProteccionCiudadano::create(['ciudadano_id' => $this->marta->id, 'accion' => ProteccionCiudadano::MARCAR, 'motivo' => 'Anterior', 'usuario_id' => $this->psicologoNorte->id]);
        $this->assertTrue(Gate::forUser($this->psicologoNorte)->allows('desmarcarProtegida', $this->marta));
        $this->assertTrue(Gate::forUser($this->directoraNorte)->allows('desmarcarProtegida', $this->marta));
        $this->assertFalse(Gate::forUser($this->directoraVallecas)->allows('desmarcarProtegida', $this->marta));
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
