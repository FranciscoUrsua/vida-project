<?php

namespace Modules\Ciudadania\Tests\Feature\Padron;

use App\Models\Ciudadano;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Modules\Ciudadania\Enums\EstadoConsultaPadron;
use Modules\Ciudadania\Services\Padron\Datos\HabitantePadron;
use Modules\Ciudadania\Services\Padron\Datos\ResultadoPadron;
use Modules\Ciudadania\Services\Padron\PadronService;
use Modules\Ciudadania\Tests\Concerns\ConectorPadronFalso;
use Modules\Organizacion\Models\Configuracion;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-PAD-01 a 05: servicio genérico del Padrón.
 *
 * @see docs/instrucciones-cli/2026-12-padron-conectores.md (grupo A)
 */
class PadronServiceTest extends TestCase
{
    use ConectorPadronFalso;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logPadronEnFichero();
    }

    protected function tearDown(): void
    {
        $this->borrarLogPadron();

        parent::tearDown();
    }

    // TF-PAD-01 [negativo]
    #[Test]
    public function a_una_persona_vvg_no_se_la_consulta_ni_queda_registro(): void
    {
        $conector = $this->conectorPadronFalso();
        $vvg = Ciudadano::factory()->create(['es_vvg' => true]);

        foreach ([$vvg, ['contexto_alta' => 'vvg'], ['es_vvg' => true]] as $persona) {
            try {
                app(PadronService::class)->consultar($persona, 'nif', '11111111H');
                $this->fail('La consulta de una persona VVG debía rechazarse.');
            } catch (LogicException) {
                // esperado
            }
        }

        $this->assertSame([], $conector->llamadas);
        $this->assertSame('', $this->contenidoLogPadron());
    }

    // TF-PAD-02
    #[Test]
    public function usa_el_conector_configurado_y_sin_conector_valido_no_hay_padron(): void
    {
        Configuracion::create(['clave' => 'padron.conector', 'valor' => 'mock', 'tipo' => 'texto']);
        $conector = $this->conectorPadronFalso();

        $resultado = app(PadronService::class)->consultar([], 'nif', '11111111H');

        $this->assertSame(EstadoConsultaPadron::NoEncontrado, $resultado->estado);
        $this->assertCount(1, $conector->llamadas);

        Configuracion::where('clave', 'padron.conector')->first()?->update(['valor' => 'municipio_inexistente']);

        $resultado = app(PadronService::class)->consultar([], 'nif', '11111111H');

        $this->assertSame(EstadoConsultaPadron::NoConfigurado, $resultado->estado);
        $this->assertCount(1, $conector->llamadas);
    }

    // TF-PAD-03 [negativo]
    #[Test]
    public function el_mock_no_se_usa_en_produccion(): void
    {
        Configuracion::create(['clave' => 'padron.conector', 'valor' => 'mock', 'tipo' => 'texto']);
        $conector = $this->conectorPadronFalso();
        $entorno = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $resultado = app(PadronService::class)->consultar([], 'nif', '11111111H');
        } finally {
            $this->app['env'] = $entorno;
        }

        $this->assertSame(EstadoConsultaPadron::NoConfigurado, $resultado->estado);
        $this->assertSame([], $conector->llamadas);
        $this->assertStringContainsString('WARNING', $this->contenidoLogPadron());
        $this->assertStringContainsString('mock no se usa en producción', $this->contenidoLogPadron());
    }

    // TF-PAD-04
    #[Test]
    public function el_documento_se_normaliza_antes_de_consultar(): void
    {
        $conector = $this->conectorPadronFalso();

        foreach (['11111111-h', ' 11111111 H ', '11111111H', '11.111.111-H'] as $escrito) {
            app(PadronService::class)->consultar([], 'nif', $escrito);
        }

        $this->assertCount(4, $conector->llamadas);
        $this->assertSame(['11111111H'], array_values(array_unique(array_column($conector->llamadas, 'valor'))));
    }

    // TF-PAD-05 [negativo]
    #[Test]
    public function el_registro_tecnico_no_lleva_datos_personales(): void
    {
        $titular = new HabitantePadron('NIA1', 'nif', '11111111H', 'Aurelia', 'Quintanar', 'Villaescusa', '1970-03-01', 'F', 'Calle Inventada 1');
        $conviviente = new HabitantePadron('NIA2', 'nif', '22222222J', 'Teodoro', 'Quintanar', 'Bermejo', '1968-05-02', 'M', 'Calle Inventada 1');
        $this->conectorPadronFalso(ResultadoPadron::encontrado($titular, [$conviviente]));

        app(PadronService::class)->consultar([], 'nif', '11111111h');

        $log = $this->contenidoLogPadron();
        $this->assertStringContainsString(hash('sha256', '11111111H'), $log);
        $this->assertStringContainsString('"convivientes":1', $log);
        foreach (['11111111H', '22222222J', 'Aurelia', 'Teodoro', 'Quintanar', 'Villaescusa', 'Bermejo', 'Inventada'] as $dato) {
            $this->assertStringNotContainsStringIgnoringCase($dato, $log);
        }
    }
}
