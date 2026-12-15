<?php

namespace Modules\Centro\Tests\Feature\TipoCentro;

use App\Enums\OrigenDireccion;
use App\Filament\Resources\CentroResource\Pages\EditCentro;
use App\Models\Callejero\CallejeroPortal;
use App\Services\Geocodificacion\Callejero\ImportadorCallejero;
use App\Services\Geocodificacion\GeocodificadorInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Organizacion\Models\Configuracion;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FicheroCallejeroDePrueba as Fichero;
use Tests\TestCase;

/**
 * Autocompletado del callejero en el formulario de centros (TF-LHF-37; fase 4 de low hanging
 * fruit, punto 7): con el proveedor `callejero` activo, la dirección elegida se guarda
 * normalizada con los códigos del callejero, igual que el domicilio de la persona.
 */
class CentroCallejeroTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    private int $albufera120;

    /**
     * Escenario de Tipo de Centro y un callejero con la avenida de la Albufera 120.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        // El importador del callejero es el del paquete cargado (tarea 3.3)
        Fichero::declararPaqueteMadrid();
        Http::preventStrayRequests();
        $this->montarTipoCentro();

        $albufera = [
            'Codigo de via' => '120300', 'Clase de la via' => 'AVENIDA', 'Partícula de la vía' => 'DE LA', 'Nombre de la vía' => 'ALBUFERA',
            'Codigo de distrito' => '13', 'Codigo de barrio' => '02', 'Seccion censal' => '045', 'Codigo postal' => '28038',
        ];
        $ruta = Fichero::escribir([
            Fichero::fila($albufera + ['Codigo de numero' => '13012001', 'Literal de numeracion' => 'NUM000120', 'Direccion completa para el numero' => 'AVDA ALBUFERA, 000120']),
            Fichero::fila(),
        ], $this->carpetaTemporalDeTest('callejero').'/callejero.csv');
        app(ImportadorCallejero::class)->importar($ruta, 'local', $ruta);

        $this->albufera120 = CallejeroPortal::where('cod_ndp', '13012001')->value('id');
        Configuracion::updateOrCreate(['clave' => 'geocoder.proveedor'], ['valor' => 'callejero', 'tipo' => 'texto']);
    }

    /** TF-LHF-37 — El formulario de centros normaliza una dirección elegida en el autocompletado con los códigos del callejero. */
    #[Test]
    public function tf_lhf_37_autocompletado_en_centros(): void
    {
        // Elegida en el callejero, no pasa por el geocodificador de texto
        $geocodificador = $this->createMock(GeocodificadorInterface::class);
        $geocodificador->expects($this->never())->method('normalizar');
        $this->app->instance(GeocodificadorInterface::class, $geocodificador);

        Livewire::actingAs($this->admin)
            ->test(EditCentro::class, ['record' => $this->cssNorte->getRouteKey()])
            ->assertFormFieldExists('domicilio.cod_via')
            ->fillForm(['domicilio' => ['manual' => false, 'cod_via' => '120300', 'portal_id' => $this->albufera120]])
            ->call('save')
            ->assertHasNoFormErrors();

        $centro = $this->cssNorte->fresh();
        $this->assertSame(OrigenDireccion::Callejero, $centro->origen_direccion);
        $this->assertTrue($centro->direccion_normalizada);
        $this->assertSame(['13012001', '13', '28038'], [$centro->codigo_ndp, $centro->distrito_codigo, $centro->codigo_postal]);
        $this->assertNotNull($centro->barrio_codigo);
        $this->assertNotNull($centro->seccion_censal_codigo);
        $this->assertStringContainsString('120', (string) $centro->direccion_texto);

        // Al volver a abrir el formulario, el número sigue elegido con su vía
        $formulario = Livewire::actingAs($this->admin)
            ->test(EditCentro::class, ['record' => $this->cssNorte->getRouteKey()]);
        $this->assertEquals($this->albufera120, $formulario->get('data.domicilio.portal_id'));
        $this->assertSame('120300', $formulario->get('data.domicilio.cod_via'));
        $this->assertFalse($formulario->get('data.domicilio.manual'));
    }

    /** A mano: el texto se guarda con origen profesional y sin los códigos del número anterior. */
    #[Test]
    public function direccion_escrita_a_mano(): void
    {
        Livewire::actingAs($this->admin)
            ->test(EditCentro::class, ['record' => $this->cssNorte->getRouteKey()])
            ->fillForm(['domicilio' => ['manual' => true, 'texto' => 'Calle Inventada 1, Getafe']])
            ->call('save')
            ->assertHasNoFormErrors();

        $centro = $this->cssNorte->fresh();
        $this->assertSame('Calle Inventada 1, Getafe', $centro->direccion_texto);
        $this->assertNotSame(OrigenDireccion::Callejero, $centro->origen_direccion);
        $this->assertNull($centro->codigo_ndp);
    }

    /** La dirección del centro no la cambia quien no administra: el campo está deshabilitado. [negativo] */
    #[Test]
    public function la_direccion_no_la_cambia_la_directora(): void
    {
        $antes = $this->cssNorte->fresh()->direccion_texto;

        Livewire::actingAs($this->directoraNorte)
            ->test(EditCentro::class, ['record' => $this->cssNorte->getRouteKey()])
            ->assertFormFieldDisabled('domicilio.cod_via')
            ->fillForm(['domicilio' => ['manual' => false, 'cod_via' => '120300', 'portal_id' => $this->albufera120]])
            ->call('save');

        $this->assertSame($antes, $this->cssNorte->fresh()->direccion_texto);
        $this->assertNull($this->cssNorte->fresh()->codigo_ndp);
    }
}
