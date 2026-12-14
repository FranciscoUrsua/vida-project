<?php

namespace Modules\Ciudadania\Tests\Feature\Representacion;

use App\Models\Audit;
use App\Models\Ciudadano;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Ciudadania\Http\Livewire\RelacionesPersona;
use Modules\Ciudadania\Http\Livewire\TutelaEntidadPublicaForm;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\TutelaEntidadPublica;
use Modules\Ciudadania\Tests\Concerns\RepresentacionTestSetup;
use Modules\Documentos\Enums\EstadoDocumento;
use Modules\Documentos\Enums\FamiliaDocumental;
use Modules\Documentos\Enums\OrigenEni;
use Modules\Documentos\Enums\PoliticaVersiones;
use Modules\Documentos\Models\Documento;
use Modules\Documentos\Models\DocumentoVinculo;
use Modules\Documentos\Models\TipoDocumental;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Panel de Relaciones con la representación legal (TF-CON-05): alcance, documento de soporte,
 * patria potestad limitada y tutela de entidad pública, con `editarRelaciones` (DS-2026-12-11-02).
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class PanelRelacionesTest extends TestCase
{
    use RefreshDatabase;
    use RepresentacionTestSetup;

    private User $tsVallecas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarRepresentacion();
        $this->tsVallecas = $this->usuario('ts.vallecas', 'intervencion', $this->uoCiamVallecas);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** TF-CON-05 — Alcance y documento de soporte en la fila del representado, auditados. */
    #[Test]
    public function tf_con_05_alcance_y_documento_de_soporte(): void
    {
        $documento = $this->documentoDe($this->elena, 'Sentencia de curatela');
        $relacion = $this->relacionDe($this->elena, $this->tomas);

        Livewire::actingAs($this->tsVallecas)
            ->test(RelacionesPersona::class, ['ciudadanoId' => $this->elena->id])
            ->call('abrirModalEditarRelacion', $relacion->id)
            ->assertSee('Alcance de la representación')
            ->set('relacionAlcance', ['imagen', 'datos', 'atencion_psicologica'])
            ->set('relacionDocumentoSoporte', $documento->id)
            ->call('guardarRelacion')
            ->assertHasNoErrors();

        $relacion->refresh();
        $this->assertEqualsCanonicalizing(['imagen', 'datos', 'atencion_psicologica'], $relacion->alcance_representacion);
        $this->assertSame($documento->id, $relacion->documento_soporte_id);

        $reciproca = $this->relacionDe($this->tomas, $this->elena);
        $this->assertNull($reciproca->alcance_representacion);
        $this->assertNull($reciproca->documento_soporte_id);

        $this->assertTrue(Audit::where('auditable_type', CiudadanoRelacion::class)->where('auditable_id', $relacion->id)->where('accion', 'editar')->exists());
    }

    /** TF-CON-05 — Patria potestad limitada: motivo obligatorio, solo en la fila del representado. */
    #[Test]
    public function tf_con_05_patria_potestad_limitada(): void
    {
        $relacion = $this->relacionDe($this->lucas, $this->pedro);

        $panel = Livewire::actingAs($this->tsVallecas)
            ->test(RelacionesPersona::class, ['ciudadanoId' => $this->lucas->id])
            ->call('abrirModalEditarRelacion', $relacion->id)
            ->assertSee('Patria potestad limitada')
            ->set('relacionLimitada', true)
            ->call('guardarRelacion')
            ->assertHasErrors('relacionMotivoLimitacion');

        $this->assertFalse($relacion->refresh()->patria_potestad_limitada);

        $panel->set('relacionMotivoLimitacion', 'Privación de la patria potestad por sentencia')
            ->call('guardarRelacion')
            ->assertHasNoErrors();

        $relacion->refresh();
        $this->assertTrue($relacion->patria_potestad_limitada);
        $this->assertSame('Privación de la patria potestad por sentencia', $relacion->motivo_limitacion);
        $this->assertNotSame('Privación de la patria potestad por sentencia', CiudadanoRelacion::whereKey($relacion->id)->toBase()->value('motivo_limitacion'), 'El motivo va cifrado.');
        $this->assertFalse($this->relacionDe($this->pedro, $this->lucas)->patria_potestad_limitada);
        $this->assertTrue(Audit::where('auditable_type', CiudadanoRelacion::class)->where('auditable_id', $relacion->id)->where('accion', 'editar')->exists());
    }

    /** TF-CON-05 — Tutela de entidad pública desde el panel, auditada. */
    #[Test]
    public function tf_con_05_tutela_desde_el_panel(): void
    {
        // La tutela es un componente propio desde la tarea 14 de las correcciones 11-14
        Livewire::actingAs($this->tsVallecas)
            ->test(TutelaEntidadPublicaForm::class, ['ciudadanoId' => $this->nina->id])
            ->call('abrirModalTutela')
            ->set('tutelaOrgano', 'Comisión de Tutela del Menor')
            ->call('guardarTutela')
            ->assertHasNoErrors()
            ->assertSee('Comisión de Tutela del Menor');

        $tutela = TutelaEntidadPublica::where('ciudadano_id', $this->nina->id)->sole();
        $this->assertTrue(Audit::where('auditable_type', TutelaEntidadPublica::class)->where('auditable_id', $tutela->id)->exists());
    }

    /** TF-CON-05 — Sin `editarRelaciones` no se cambia nada, aunque se llame a la acción directamente. [negativo] */
    #[Test]
    public function tf_con_05_sin_permiso_rechazado(): void
    {
        $directora = $this->directora('directora.vallecas', $this->ciamVallecas);
        $relacion = $this->relacionDe($this->lucas, $this->pedro);

        Livewire::actingAs($directora)
            ->test(RelacionesPersona::class, ['ciudadanoId' => $this->lucas->id])
            ->set('relacionId', $relacion->id)
            ->set('relacionLimitada', true)
            ->set('relacionMotivoLimitacion', 'Sin permiso')
            ->call('guardarRelacion')
            ->assertForbidden();

        Livewire::actingAs($directora)
            ->test(TutelaEntidadPublicaForm::class, ['ciudadanoId' => $this->nina->id])
            ->set('tutelaOrgano', 'Comisión')
            ->call('guardarTutela')
            ->assertForbidden();

        $this->assertFalse($relacion->refresh()->patria_potestad_limitada);
        $this->assertSame(0, TutelaEntidadPublica::where('ciudadano_id', $this->nina->id)->count());
    }

    /** TF-CON-60 — El formulario de tutela solo guarda y cierra con `editarRelaciones`, aunque se llame directo, y avisa a la tarjeta. [negativo] */
    #[Test]
    public function tf_con_60_formulario_de_tutela(): void
    {
        $directora = $this->directora('directora.vallecas', $this->ciamVallecas);
        Livewire::actingAs($directora)
            ->test(TutelaEntidadPublicaForm::class, ['ciudadanoId' => $this->nina->id])
            ->assertDontSee('Registrar tutela')
            ->set('tutelaOrgano', 'Comisión')
            ->set('tutelaFechaInicio', today()->toDateString())
            ->call('guardarTutela')
            ->assertForbidden();
        $this->assertSame(0, TutelaEntidadPublica::where('ciudadano_id', $this->nina->id)->count());

        Livewire::actingAs($this->tsVallecas)
            ->test(TutelaEntidadPublicaForm::class, ['ciudadanoId' => $this->nina->id])
            ->call('abrirModalTutela')
            ->set('tutelaOrgano', 'Comisión de Tutela del Menor')
            ->call('guardarTutela')
            ->assertHasNoErrors()
            ->assertDispatched('tutela-cambiada', ciudadanoId: $this->nina->id, mensaje: 'Tutela de entidad pública registrada.');
        $tutela = TutelaEntidadPublica::where('ciudadano_id', $this->nina->id)->sole();

        Livewire::actingAs($directora)
            ->test(TutelaEntidadPublicaForm::class, ['ciudadanoId' => $this->nina->id])
            ->assertSee('Comisión de Tutela del Menor')
            ->assertDontSee('Cerrar tutela')
            ->call('cerrarTutela')
            ->assertForbidden();
        $this->assertNull($tutela->refresh()->fecha_fin, 'Sin permiso no se cierra.');

        Livewire::actingAs($this->tsVallecas)
            ->test(RelacionesPersona::class, ['ciudadanoId' => $this->nina->id])
            ->dispatch('tutela-cambiada', ciudadanoId: $this->nina->id, mensaje: 'Tutela de entidad pública registrada.')
            ->assertSee('Tutela de entidad pública registrada.');
    }

    private function relacionDe(Ciudadano $titular, Ciudadano $relacionado): CiudadanoRelacion
    {
        return CiudadanoRelacion::where('ciudadano_id', $titular->id)->where('ciudadano_relacionado_id', $relacionado->id)->firstOrFail();
    }

    private function documentoDe(Ciudadano $persona, string $titulo): Documento
    {
        $tipo = TipoDocumental::firstOrCreate(['codigo' => 'resolucion_administrativa'], [
            'nombre' => 'Resolución administrativa',
            'familia' => FamiliaDocumental::AportadoCiudadano,
            'origen_eni' => OrigenEni::Ciudadano,
            'caduca' => false,
            'politica_versiones' => PoliticaVersiones::Conservar,
            'vinculables' => ['ciudadano'],
            'activo' => true,
        ]);

        $documento = Documento::create([
            'tipo_documental_id' => $tipo->id,
            'titulo' => $titulo,
            'estado' => EstadoDocumento::Vigente,
            'metadatos' => [],
            'created_by' => $this->tsVallecas->id,
        ]);

        DocumentoVinculo::create([
            'documento_id' => $documento->id,
            'vinculable_type' => $persona->getMorphClass(),
            'vinculable_id' => $persona->id,
            'activo' => true,
            'fecha_alta' => now(),
            'creado_por' => $this->tsVallecas->id,
        ]);

        return $documento;
    }
}
