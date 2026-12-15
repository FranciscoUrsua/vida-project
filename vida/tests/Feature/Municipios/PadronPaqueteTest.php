<?php

namespace Tests\Feature\Municipios;

use App\Municipios\Madrid\Padron\EpobConectaPadronConector;
use App\Services\Municipios\PaqueteMunicipal;
use App\Services\Municipios\Validacion\ValidadorPaquete;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Modules\Ciudadania\Services\Padron\PadronService;
use Modules\Organizacion\Services\ConfiguracionService;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Yaml\Yaml;
use Tests\Support\FicheroCallejeroDePrueba as Fichero;
use Tests\TestCase;

/**
 * El conector del Padrón de un municipio lo aporta su paquete (separación del municipio, tarea 4.2,
 * TER-12): el núcleo solo conoce el simulador, y `padron.conector = epob_conecta` vale solo con el
 * paquete de Madrid cargado, con el mismo identificador de antes.
 */
class PadronPaqueteTest extends TestCase
{
    use RefreshDatabase;

    /** [negativo: con el conector ePob otra vez en CONECTORES, el primer caso falla] */
    #[Test]
    public function el_conector_epob_solo_existe_con_el_paquete_de_madrid_cargado(): void
    {
        app(ConfiguracionService::class)->set('padron.conector', 'epob_conecta');

        // Sin paquete cargado, el conector configurado no existe
        $this->assertNull(PadronService::conectorConfigurado());
        $this->assertArrayNotHasKey('epob_conecta', PadronService::conectores());

        // Con el paquete de Madrid cargado, es el conector ePob
        Fichero::declararPaqueteMadrid();

        $this->assertSame('epob_conecta', PadronService::conectorConfigurado());
        $this->assertSame(EpobConectaPadronConector::class, PadronService::conectores()['epob_conecta']);
    }

    #[Test]
    public function el_manifiesto_de_madrid_declara_el_padron_y_un_nombre_desconocido_es_un_error(): void
    {
        $this->assertSame('madrid', PaqueteMunicipal::porSlug('madrid')->manifiesto()['adaptadores']['padron']);
        $this->assertSame(EpobConectaPadronConector::class, PadronService::conectorDelAdaptador('madrid'));
        $this->assertNull(PadronService::conectorDelAdaptador('ninguno'));

        $copia = $this->carpetaTemporalDeTest('paquete_padron_desconocido');
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($copia));
        File::copyDirectory(base_path('tests/fixtures/municipios/un_distrito'), $copia);
        $manifiesto = Yaml::parseFile($copia.'/municipio.yaml');
        $manifiesto['adaptadores'] = ['padron' => 'villaunica'];
        File::put($copia.'/municipio.yaml', Yaml::dump($manifiesto, 4));

        $resultado = app(ValidadorPaquete::class)->validar(PaqueteMunicipal::desde($copia, 'un_distrito'));

        $this->assertContains(
            'municipio.yaml · adaptadores.padron: no hay ningún conector del Padrón con ese nombre (config/municipios/<nombre>.php, clave conector_padron)',
            array_map('strval', $resultado->errores),
        );
    }
}
