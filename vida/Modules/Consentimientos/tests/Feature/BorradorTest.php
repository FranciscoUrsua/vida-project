<?php

namespace Modules\Consentimientos\Tests\Feature;

use App\Filament\Resources\TipoConsentimientoResource\Pages\EditTipoConsentimiento;
use App\Filament\Resources\TipoConsentimientoResource\RelationManagers\VersionesRelationManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use LogicException;
use Modules\Consentimientos\Enums\EstadoVersion;
use Modules\Consentimientos\Models\VersionConsentimiento;
use Modules\Consentimientos\Services\CatalogoConsentimientosService;
use Modules\Consentimientos\Services\HojaConsentimientoPdf;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use Modules\Consentimientos\Tests\Concerns\TextoPdf;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Textos en borrador (RN-18), en la previsualización de Filament y en la publicación (paso 4).
 * La generación para una persona y la verificación (resto de TF-CON-43 y 44) llegan con el paso 5.
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class BorradorTest extends TestCase
{
    use ConsentimientosTestSetup;
    use RefreshDatabase;
    use TextoPdf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarConsentimientos();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** TF-CON-43 (previsualización) — Sin validar: banda y marca de agua en todas las páginas; validada: ninguna. [negativo] */
    #[Test]
    public function tf_con_43_marca_borrador_en_la_previsualizacion(): void
    {
        $hoja = app(HojaConsentimientoPdf::class);

        // Un texto largo para que la hoja ocupe varias páginas
        $catalogo = app(CatalogoConsentimientosService::class);
        $largo = $catalogo->crearBorrador($this->tipoImagenCss, $this->admin, texto: str_repeat("Párrafo del texto de uso de imagen que ocupa espacio en la hoja.\n\n", 70));
        $catalogo->publicar($largo, $this->admin);

        $pdf = $hoja->muestra($largo->fresh());
        $paginas = $this->paginasPdfSinEspacios($pdf);
        $this->assertGreaterThanOrEqual(2, count($paginas));
        foreach ($paginas as $numero => $pagina) {
            // En la primera, la banda y la marca; en las demás, la marca
            $this->assertGreaterThanOrEqual($numero === 0 ? 2 : 1, substr_count($pagina, HojaConsentimientoPdf::MARCA_AGUA), 'Página '.($numero + 1));
        }
        $this->assertStringContainsString(HojaConsentimientoPdf::BANDA_BORRADOR, $this->paginasPdf($pdf)[0]);

        $pdfValidada = $hoja->muestra($this->tipoImagen->versionPublicada);
        $validada = implode("\n", $this->paginasPdf($pdfValidada));
        $this->assertStringNotContainsString('BORRADOR', implode('', $this->paginasPdfSinEspacios($pdfValidada)));
        $this->assertStringContainsString('Uso interno del centro', $validada);
        $this->assertStringContainsString('Sí, otorgo', $validada);
        $this->assertStringContainsString(HojaConsentimientoPdf::CODIGO_MUESTRA, $validada);
        $this->assertDoesNotMatchRegularExpression('/https?:|www\.|QR/i', $validada);

        // Un borrador sin publicar tampoco sale sin la marca
        $borrador = $catalogo->crearBorrador($this->tipoImagen, $this->admin, $this->tipoImagen->versionPublicada);
        $this->assertStringContainsString(HojaConsentimientoPdf::BANDA_BORRADOR, implode("\n", $this->paginasPdf($hoja->muestra($borrador))));

        // Y la acción de Filament descarga la hoja de muestra
        $this->actingAs($this->admin);
        Livewire::test(VersionesRelationManager::class, ['ownerRecord' => $this->tipoImagenCss, 'pageClass' => EditTipoConsentimiento::class])
            ->callTableAction('previsualizar', $largo)
            ->assertFileDownloaded("consentimiento-uso_imagen-v{$largo->numero}-muestra.pdf");
    }

    /** TF-CON-44 (catálogo) — Validar es publicar una versión nueva. [negativo] */
    #[Test]
    public function tf_con_44_validar_es_publicar_una_version_nueva(): void
    {
        $v1 = $this->tipoImagenCss->versionPublicada;
        $this->assertTrue($v1->esBorradorVisible());
        $this->assertThrows(fn () => $v1->update(['validada' => true]), LogicException::class);

        $this->actingAs($this->admin);
        $versiones = Livewire::test(VersionesRelationManager::class, ['ownerRecord' => $this->tipoImagenCss, 'pageClass' => EditTipoConsentimiento::class]);
        $versiones->assertTableActionHidden('publicar', $v1)->assertTableActionHidden('editar', $v1);

        $versiones->callTableAction('nuevoBorrador', data: ['copiar' => true]);
        $v2 = VersionConsentimiento::where('tipo_consentimiento_id', $this->tipoImagenCss->id)->where('numero', 2)->sole();
        $this->assertSame($v1->texto, $v2->texto);

        $versiones->callTableAction('publicar', $v2, data: ['validada' => true, 'exige_renovar' => true]);

        $v2 = $v2->fresh();
        $this->assertSame(EstadoVersion::Publicada, $v2->estado);
        $this->assertTrue($v2->validada);
        $this->assertTrue($v2->exige_renovar);
        $this->assertFalse($v2->esBorradorVisible());
        $this->assertSame(EstadoVersion::Retirada, $v1->fresh()->estado);
    }

    /** Publicar por defecto: sin validar y sin exigir renovación. */
    #[Test]
    public function publicar_por_defecto_no_valida(): void
    {
        $this->actingAs($this->admin);
        $versiones = Livewire::test(VersionesRelationManager::class, ['ownerRecord' => $this->tipoImagen, 'pageClass' => EditTipoConsentimiento::class]);
        $versiones->callTableAction('nuevoBorrador', data: ['copiar' => false]);
        $borrador = VersionConsentimiento::where('tipo_consentimiento_id', $this->tipoImagen->id)->where('estado', 'borrador')->sole();

        $versiones->callTableAction('editar', $borrador, data: [
            'texto' => 'Texto nuevo para {{titular_nombre}}.',
            'apartados' => [['codigo' => 'web', 'texto' => 'Publicación en la web']],
        ]);
        $this->assertSame(['web'], $borrador->fresh()->apartados->pluck('codigo')->all());

        $versiones->callTableAction('publicar', $borrador);
        $this->assertFalse($borrador->fresh()->validada);
        $this->assertFalse($borrador->fresh()->exige_renovar);
        $this->assertTrue($borrador->fresh()->esBorradorVisible());
    }
}
