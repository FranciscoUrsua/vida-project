<?php

namespace Modules\Encuestas\Tests\Feature;

use App\Support\FolioGenerator;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Modules\Encuestas\Enums\EstadoFolio;
use Modules\Encuestas\Http\Livewire\ImprimirEncuestasPage;
use Modules\Encuestas\Models\EncuestaFolio;
use Modules\Encuestas\Models\ImpresionEncuesta;
use Modules\Encuestas\Services\ImpresionService;
use Modules\Encuestas\Tests\Concerns\EncuestasTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Encuestas de satisfacción, grupo C (impresión y folios).
 *
 * @see docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md grupo C (TF-ENC, aquí TF-ESA: DS-2026-12-10-01)
 */
class ImpresionTest extends TestCase
{
    use EncuestasTestSetup;
    use RefreshDatabase;

    private ImpresionService $servicio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEncuestas();
        $this->servicio = app(ImpresionService::class);
    }

    /** TF-ESA-09 — 10 hojas con un taller: 10 folios pendientes distintos, un registro de impresión y la hoja completa. */
    #[Test]
    public function tf_esa_09_imprimir(): void
    {
        $pdf = $this->servicio->imprimir($this->ciamVallecas, 10, null, $this->tallerAutoestima->id, $this->auxVallecas);

        $folios = EncuestaFolio::all();
        $this->assertCount(10, $folios);
        $this->assertCount(10, $folios->pluck('codigo')->unique());
        foreach ($folios as $folio) {
            $this->assertSame(EstadoFolio::Pendiente, $folio->estado);
            $this->assertSame($this->ciamVallecas->id, $folio->centro_id);
            $this->assertSame('2026-12-01', $folio->periodo_impresion->toDateString());
            $this->assertNotNull(FolioGenerator::normalizar($folio->codigo));
        }

        $impresion = ImpresionEncuesta::sole();
        $this->assertSame($this->auxVallecas->id, $impresion->usuario_id);
        $this->assertSame($this->ciamVallecas->id, $impresion->centro_id);
        $this->assertSame(10, $impresion->cantidad);
        $this->assertSame($this->tallerAutoestima->id, $impresion->actividad_id);
        $this->assertNull($impresion->prestacion_id);

        // El PDF: 10 páginas, una por folio, con centro, taller, las 8 preguntas, NS/NC y quién responde
        $ruta = tempnam(sys_get_temp_dir(), 'hoja');
        file_put_contents($ruta, $pdf);
        $this->assertMatchesRegularExpression('/^Pages:\s+10$/m', (string) shell_exec('pdfinfo '.escapeshellarg($ruta)));
        $texto = (string) shell_exec('pdftotext -enc UTF-8 -layout '.escapeshellarg($ruta).' -');
        unlink($ruta);

        $this->assertSame(10, substr_count($texto, 'CIAM Puente de Vallecas · Taller de autoestima'));
        foreach (['satisfecho o satisfecha', 'el trato', 'forma clara', 'escuchado', 'mejorar su situación', 'instalaciones', 'esperar', 'Recomendaría'] as $fragmento) {
            $this->assertSame(10, substr_count($texto, $fragmento), $fragmento);
        }
        $this->assertGreaterThanOrEqual(80, substr_count($texto, 'NS/NC'));
        $this->assertSame(10, substr_count($texto, 'La persona atendida'));
        $this->assertSame(10, substr_count($texto, 'Un familiar o persona cuidadora'));
        foreach ($folios as $folio) {
            $this->assertSame(1, substr_count($texto, FolioGenerator::formatear($folio->codigo)));
        }
        // Sin QR ni enlaces. Los folios salen del texto: son aleatorios y pueden contener «QR».
        $sinFolios = str_replace($folios->map(fn ($folio) => FolioGenerator::formatear($folio->codigo))->all(), '', $texto);
        $this->assertDoesNotMatchRegularExpression('/https?:|www\.|QR/i', $sinFolios);
        $this->assertStringNotContainsString('/URI', $pdf);
    }

    /** TF-ESA-10 [negativo] — 0 o 51 hojas: rechazado y sin folios. */
    #[Test]
    public function tf_esa_10_limites(): void
    {
        foreach ([0, 51, -3] as $cantidad) {
            try {
                $this->servicio->imprimir($this->ciamVallecas, $cantidad, null, null, $this->auxVallecas);
                $this->fail("Imprimir {$cantidad} hojas debe rechazarse.");
            } catch (DomainException) {
                // Esperado
            }
        }
        $this->assertSame(0, EncuestaFolio::count());
        $this->assertSame(0, ImpresionEncuesta::count());

        $this->servicio->imprimir($this->ciamVallecas, 50, null, null, $this->auxVallecas);
        $this->servicio->imprimir($this->ciamVallecas, 1, null, null, $this->auxVallecas);
        $this->assertSame(51, EncuestaFolio::count());
    }

    /** TF-ESA-11 [negativo] — Prestación de otro tipo, actividad de otro centro o las dos a la vez: rechazado. */
    #[Test]
    public function tf_esa_11_contexto_del_centro(): void
    {
        foreach ([
            'prestación de otro tipo' => [$this->prestacionCss->id, null],
            'actividad de otro centro' => [null, $this->tallerUsera->id],
            'las dos' => [$this->prestacionAsesoria->id, $this->tallerAutoestima->id],
        ] as $caso => [$prestacion, $actividad]) {
            try {
                $this->servicio->imprimir($this->ciamVallecas, 2, $prestacion, $actividad, $this->auxVallecas);
                $this->fail("Debe rechazarse: {$caso}.");
            } catch (DomainException) {
                // Esperado
            }
        }

        // Una actividad dada de baja tampoco
        $this->tallerAutoestima->update(['activa' => false]);
        try {
            $this->servicio->imprimir($this->ciamVallecas, 2, null, $this->tallerAutoestima->id, $this->auxVallecas);
            $this->fail('Una actividad que no está vigente debe rechazarse.');
        } catch (DomainException) {
            // Esperado
        }
        $this->assertSame(0, EncuestaFolio::count());

        // La prestación del catálogo del tipo, sí
        $this->servicio->imprimir($this->ciamVallecas, 2, $this->prestacionAsesoria->id, null, $this->auxVallecas);
        $this->assertSame($this->prestacionAsesoria->id, ImpresionEncuesta::sole()->prestacion_id);
    }

    /** Pantalla de imprimir (paso 6.1): 10 por defecto, descarga el PDF; 51 hojas, error y sin folios. */
    #[Test]
    public function pantalla_de_imprimir(): void
    {
        Livewire::actingAs($this->auxVallecas)->test(ImprimirEncuestasPage::class)
            ->assertSet('cantidad', 10)
            ->assertSee('Taller de autoestima')->assertSee($this->prestacionAsesoria->nombre)->assertDontSee($this->prestacionCss->nombre)
            ->set('cantidad', 51)->call('imprimir')->assertHasErrors('cantidad')
            ->set('cantidad', 2)->set('contexto', 'actividad:'.$this->tallerUsera->id)->call('imprimir')->assertHasErrors('imprimir')
            ->set('contexto', 'actividad:'.$this->tallerAutoestima->id)->call('imprimir')->assertHasNoErrors()
            ->assertFileDownloaded('encuestas-satisfaccion-2026-12-15.pdf');

        $this->assertSame(2, EncuestaFolio::count());
        $this->assertSame($this->tallerAutoestima->id, ImpresionEncuesta::sole()->actividad_id);
    }

    /** TF-ESA-12 — Código de 8 caracteres Crockford y control; normalización; el folio no guarda contexto ni usuario. */
    #[Test]
    public function tf_esa_12_codigo_de_folio(): void
    {
        $codigos = [];
        for ($i = 0; $i < 200; $i++) {
            $codigo = FolioGenerator::nuevo();
            $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{8}[0-9A-HJKMNP-TV-Z*~$=U]$/', $codigo);
            $this->assertSame($codigo, FolioGenerator::normalizar($codigo));
            $codigos[] = $codigo;
        }
        $this->assertCount(200, array_unique($codigos));

        // Formato impreso y vuelta
        $codigo = $codigos[0];
        $impreso = FolioGenerator::formatear($codigo);
        $this->assertMatchesRegularExpression('/^.{4}-.{4}-.$/', $impreso);
        $this->assertSame($codigo, FolioGenerator::normalizar($impreso));

        // Minúsculas, espacios, guiones y confusiones O→0, I/L→1
        $base = '0011ABCD';
        $valido = $base.FolioGenerator::caracterControl($base);
        $this->assertSame($valido, FolioGenerator::normalizar(' oOiL-abcd-'.strtolower(substr($valido, -1)).' '));
        $this->assertSame($valido, FolioGenerator::normalizar('OOIL ABCD '.substr($valido, -1)));

        // [negativo] Carácter de control equivocado, longitud mala o caracteres fuera del alfabeto
        $control = substr($valido, -1);
        $otro = $control === 'A' ? 'B' : 'A';
        $this->assertNull(FolioGenerator::normalizar($base.$otro));
        $this->assertNull(FolioGenerator::normalizar($base));
        $this->assertNull(FolioGenerator::normalizar('0011ABCU'.$control));
        $this->assertNull(FolioGenerator::normalizar(''));

        // Un cambio de un carácter siempre lo detecta el control
        $alterado = ($valido[0] === '0' ? '1' : '0').substr($valido, 1);
        $this->assertNull(FolioGenerator::normalizar($alterado));

        // El folio no guarda versión, contexto, usuario de impresión o grabación ni marcas de tiempo
        $this->assertEqualsCanonicalizing(
            ['id', 'codigo', 'centro_id', 'periodo_impresion', 'estado', 'periodo_grabacion', 'motivo_anulacion', 'anulado_por_id'],
            Schema::getColumnListing('encuesta_folios'),
        );
    }
}
