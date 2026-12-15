<?php

namespace Tests\Feature\Municipios;

use App\Models\Callejero\CallejeroImportacion;
use App\Models\MunicipioPaquete;
use App\Services\Municipios\PaqueteMunicipal;
use App\Services\Municipios\Validacion\ValidadorPaquete;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

/**
 * `callejero:importar` usa el importador que declara el paquete municipal cargado (separación del
 * municipio de Madrid, tarea 3.3); sin él, no descarga el callejero de Madrid ni de nadie.
 */
class ImportadorCallejeroPaqueteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
    }

    /**
     * TF-MUN-19 — Sin paquete cargado, `callejero:importar` termina con error, sin ninguna petición
     * HTTP ni importación registrada. [negativo: con el importador de Madrid por defecto en el
     * comando, sale la petición al portal y el test falla]
     */
    #[Test]
    public function tf_mun_19_sin_paquete_cargado_no_importa(): void
    {
        $this->artisan('callejero:importar')
            ->expectsOutputToContain('no declara un importador del callejero')
            ->assertExitCode(1);

        Http::assertNothingSent();
        $this->assertSame(0, CallejeroImportacion::count());
    }

    /** TF-MUN-19 — Con un paquete cargado cuyo importador no existe, tampoco. */
    #[Test]
    public function tf_mun_19_sin_importador_declarado_no_importa(): void
    {
        MunicipioPaquete::create(['slug' => 'madrid', 'version' => 1, 'usuario' => 'test', 'modulos' => [], 'resumen' => []]);
        config(['municipios.madrid.importador_callejero' => null]);

        $this->artisan('callejero:importar')->assertExitCode(1);

        Http::assertNothingSent();
        $this->assertSame(0, CallejeroImportacion::count());
    }

    /** TF-MUN-19 — Un manifiesto que declara un importador que no existe no valida. */
    #[Test]
    public function tf_mun_19_un_importador_desconocido_no_valida(): void
    {
        $copia = $this->carpetaTemporalDeTest('paquete_importador_desconocido');
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($copia));
        File::copyDirectory(base_path('tests/fixtures/municipios/un_distrito'), $copia);
        $manifiesto = Yaml::parseFile($copia.'/municipio.yaml');
        $manifiesto['adaptadores'] = ['importador_callejero' => 'villaunica'];
        File::put($copia.'/municipio.yaml', Yaml::dump($manifiesto, 4));

        $resultado = app(ValidadorPaquete::class)->validar(PaqueteMunicipal::desde($copia, 'un_distrito'));

        $this->assertContains(
            'municipio.yaml · adaptadores.importador_callejero: no hay ningún importador del callejero con ese nombre (config/municipios/<nombre>.php, clave importador_callejero)',
            array_map('strval', $resultado->errores),
        );
    }
}
