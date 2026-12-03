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
