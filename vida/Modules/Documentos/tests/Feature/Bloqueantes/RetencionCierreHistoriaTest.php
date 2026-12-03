<?php

namespace Modules\Documentos\Tests\Feature\Bloqueantes;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Modules\Documentos\Data\DatosIngesta;
use Modules\Documentos\Enums\CanalCaptura;
use Modules\Documentos\Enums\FamiliaDocumental;
use Modules\Documentos\Enums\MotivoRetencion;
use Modules\Documentos\Enums\OrigenEni;
use Modules\Documentos\Enums\PoliticaVersiones;
use Modules\Documentos\Models\Documento;
use Modules\Documentos\Models\DocumentoRetencion;
use Modules\Documentos\Models\PropuestaEliminacion;
use Modules\Documentos\Models\TipoDocumental;
use Modules\Documentos\Services\CicloVidaDocumentoService;
use Modules\Documentos\Tests\Concerns\InformesTestSetup;
use Modules\Intervencion\Http\Livewire\CiudadanoPage;
use Modules\Intervencion\Services\CierreHistoriaService;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Cierre y reapertura de la Historia Social con la retención de sus documentos (B19,
 * DS-2026-12-03-05 y DS-2026-12-03-13). TF-BLQ-56.
 */
class RetencionCierreHistoriaTest extends TestCase
{
    use InformesTestSetup;
    use RefreshDatabase;

    private TipoDocumental $tipoConPlazo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarInformes();

        $this->tipoConPlazo = TipoDocumental::create([
            'codigo' => 'con_plazo',
            'nombre' => 'Con plazo',
            'familia' => FamiliaDocumental::AportadoCiudadano,
            'origen_eni' => OrigenEni::Ciudadano,
            'caduca' => false,
            'politica_versiones' => PoliticaVersiones::Conservar,
            'conservacion_anyos' => 5,
            'vinculables' => ['ciudadano', 'intervencion'],
            'activo' => true,
        ]);
    }

    #[Test]
    public function tf_blq_56_al_cerrar_la_historia_sus_documentos_quedan_retenidos_y_al_reabrirla_se_levanta(): void
    {
        $vencido = $this->documentoCapturadoHace([$this->ana], 6);
        $delPlan = $this->documentoCapturadoHace([$this->pisoAna], 6);
        $deOtraPersona = $this->documentoCapturadoHace([$this->marta], 6);

        app(CierreHistoriaService::class)->cerrar($this->historiaAna, $this->tsNorte);

        $this->assertSame('cerrada', $this->historiaAna->fresh()->estado);
        $retencion = DocumentoRetencion::where('documento_id', $vencido->id)->sole();
        $this->assertSame(MotivoRetencion::IntervencionCerrada, $retencion->motivo);
        $this->assertSame(now()->addYears(5)->toDateString(), $retencion->hasta->toDateString());
        $this->assertTrue($delPlan->fresh()->estaRetenido());
        $this->assertFalse($deOtraPersona->fresh()->estaRetenido());

        Artisan::call('documentos:proponer-destruccion');
        $propuestas = PropuestaEliminacion::sole()->versiones;
        $this->assertNotContains($vencido->versionVigente->id, $propuestas);
        $this->assertNotContains($delPlan->versionVigente->id, $propuestas);
        $this->assertContains($deOtraPersona->versionVigente->id, $propuestas);

        app(CierreHistoriaService::class)->reabrir($this->historiaAna->fresh(), $this->tsNorte);

        $this->assertSame('abierta', $this->historiaAna->fresh()->estado);
        $this->assertFalse($vencido->fresh()->estaRetenido());
        $this->assertNotNull(DocumentoRetencion::find($retencion->id), 'La retención no se borra: queda con su fin');

        PropuestaEliminacion::query()->delete();
        Artisan::call('documentos:proponer-destruccion');
        $this->assertContains($vencido->versionVigente->id, PropuestaEliminacion::sole()->versiones);
    }

    #[Test]
    public function con_un_tipo_sin_plazo_la_retencion_es_indefinida_y_cerrar_dos_veces_no_duplica(): void
    {
        $this->tipoConPlazo->update(['conservacion_anyos' => null]);
        $documento = $this->documentoCapturadoHace([$this->ana], 1);

        app(CierreHistoriaService::class)->cerrar($this->historiaAna, $this->tsNorte);
        app(CierreHistoriaService::class)->reabrir($this->historiaAna->fresh(), $this->tsNorte);
        app(CierreHistoriaService::class)->cerrar($this->historiaAna->fresh(), $this->tsNorte);

        $activas = DocumentoRetencion::where('documento_id', $documento->id)->activas()->get();
        $this->assertCount(1, $activas);
        $this->assertNull($activas->sole()->hasta);
    }

    #[Test]
    public function no_cierra_con_prescripciones_en_curso_y_no_retiene_nada(): void
    {
        $documento = $this->documentoCapturadoHace([$this->ana], 1);
        $this->historiaAna->prescripciones()->create($this->prescripcionEnCurso());

        Livewire::actingAs($this->tsNorte)
            ->test(CiudadanoPage::class, ['historia' => $this->historiaAna])
            ->call('cerrarHistoria')
            ->assertSet('errorEstadoHistoria', true)
            ->assertSee('No se puede cerrar la historia social con prescripciones activas.');

        $this->assertNotSame('cerrada', $this->historiaAna->fresh()->estado);
        $this->assertFalse($documento->fresh()->estaRetenido());
    }

    #[Test]
    public function desde_la_historia_intervencion_cierra_y_reabre(): void
    {
        $pagina = Livewire::actingAs($this->tsNorte)
            ->test(CiudadanoPage::class, ['historia' => $this->historiaAna])
            ->assertSee('Cerrar historia')
            ->assertDontSee('Reabrir historia')
            ->call('cerrarHistoria')
            ->assertSee('Historia Social cerrada. Sus documentos quedan retenidos.')
            ->assertSee('Reabrir historia');

        $this->assertSame('cerrada', $this->historiaAna->fresh()->estado);

        $pagina->call('reabrirHistoria')->assertSee('Historia Social reabierta.');
        $this->assertSame('abierta', $this->historiaAna->fresh()->estado);
    }

    #[Test]
    public function sin_historia_reabrir_no_se_reabre(): void
    {
        app(CierreHistoriaService::class)->cerrar($this->historiaAna, $this->tsNorte);
        Role::findByName('intervencion')->revokePermissionTo('historia.reabrir');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->expectException(AuthorizationException::class);
        app(CierreHistoriaService::class)->reabrir($this->historiaAna->fresh(), $this->tsNorte->fresh());
    }

    #[Test]
    public function la_supervision_sola_no_cierra(): void
    {
        $this->assertFalse($this->supNorte->can('cerrar', $this->historiaAna));

        $this->expectException(AuthorizationException::class);
        app(CierreHistoriaService::class)->cerrar($this->historiaAna, $this->supNorte);
    }

    #[Test]
    public function intervencion_de_otro_centro_no_cierra_la_historia(): void
    {
        $this->assertFalse($this->psicologaVallecas->can('cerrar', $this->historiaAna));
    }

    /**
     * Documento del tipo con plazo, con la captura desplazada al pasado.
     *
     * @param list<Model> $vinculos
     */
    private function documentoCapturadoHace(array $vinculos, int $anyos): Documento
    {
        $documento = app(CicloVidaDocumentoService::class)->altaDocumento(
            dirname(__DIR__, 2).'/fixtures/valido.pdf',
            new DatosIngesta(tipo: $this->tipoConPlazo, usuario: $this->tsNorte, canal: CanalCaptura::Presencial, vinculos: $vinculos),
        );
        $documento->versionVigente->update(['fecha_captura' => now()->subYears($anyos)]);

        return $documento->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function prescripcionEnCurso(): array
    {
        return [
            'profesional_id' => $this->tsNorte->profesional_id,
            'tipo_destino' => 'servicio',
            'destino_id' => 1,
            'estado' => 'pendiente',
            'fecha_prescripcion' => today()->toDateString(),
        ];
    }
}
