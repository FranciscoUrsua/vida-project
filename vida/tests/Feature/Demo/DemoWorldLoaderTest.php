<?php

namespace Tests\Feature\Demo;

use Database\Seeders\Demo\DemoWorldLoader;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class DemoWorldLoaderTest extends TestCase
{
    #[Test]
    public function tf_demo_01_los_mundos_versionados_validan_el_contrato_incremental(): void
    {
        $loader = new DemoWorldLoader;
        $this->assertSame(['demo_ciam', 'prueba_atencion'], $loader->listWorlds());
        foreach ($loader->listWorlds() as $id) {
            $mundo = $loader->load($id);
            $this->assertSame($id, $mundo['id']);
            $this->assertSame('aditivo', $mundo['modo']);
            $this->assertNotEmpty($mundo['etiqueta']);
            $this->assertNotEmpty($mundo['profesionales']);
        }
    }

    #[Test]
    public function tf_demo_02_referencia_de_centro_inexistente_se_rechaza(): void
    {
        $mundo = $this->definicion();
        $mundo['profesionales'][0]['centro'] = 'inexistente';
        $this->rechazar($mundo, 'no está declarado');
    }

    #[Test]
    public function tf_demo_03_consulta_basica_no_genera_planes(): void
    {
        $mundo = $this->definicion();
        $mundo['escenarios'][0]['ciudadanos'][0]['escenario'] = 'ciam_pia_activa';
        $this->rechazar($mundo, "no tiene rol 'intervencion'");
    }

    #[Test]
    public function tf_demo_04_supervision_sin_atencion_no_genera_contactos(): void
    {
        $mundo = $this->definicion();
        $mundo['profesionales'][0]['roles'] = ['supervision'];
        $this->rechazar($mundo, 'necesita');
    }

    #[Test]
    public function tf_demo_05_reset_antiguo_sigue_desactivado_en_produccion(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->assertSame(1, Artisan::call('demo:reset', ['--world' => 'prueba_atencion']));
    }

    #[Test]
    public function tf_demo_06_validacion_del_mundo_actual(): void
    {
        $this->assertSame(0, Artisan::call('demo:validate', ['world' => 'prueba_atencion']));
    }

    #[Test]
    public function tf_demo_07_validacion_de_mundo_inexistente(): void
    {
        $this->assertSame(1, Artisan::call('demo:validate', ['world' => 'inexistente']));
    }

    #[Test]
    public function tf_mdo_02_rechaza_el_modo_destructivo(): void
    {
        $mundo = $this->definicion();
        $mundo['modo'] = 'reset';
        $this->rechazar($mundo, 'Solo se admite carga incremental');
    }

    #[Test]
    public function tf_mdo_02_rechaza_claves_de_escenario_duplicadas(): void
    {
        $mundo = $this->definicion();
        $mundo['escenarios'][0]['ciudadanos'][] = $mundo['escenarios'][0]['ciudadanos'][0];
        $this->rechazar($mundo, 'duplicada');
    }

    #[Test]
    public function tf_mdo_02_rechaza_etiquetas_compartidas(): void
    {
        $carpeta = $this->carpetaTemporalDeTest('etiquetas_mundos');
        File::ensureDirectoryExists($carpeta);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($carpeta));
        $definicion = Yaml::dump($this->definicion(), 8);
        File::put($carpeta.'/primero.yaml', $definicion);
        File::put($carpeta.'/segundo.yaml', $definicion);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('La etiqueta también está declarada');
        (new DemoWorldLoader($carpeta))->load('primero');
    }

    /** @return array<string, mixed> */
    private function definicion(): array
    {
        return Yaml::parseFile(database_path('seeders/worlds/prueba_atencion.yaml'));
    }

    /** @param array<string, mixed> $mundo */
    private function rechazar(array $mundo, string $mensaje): void
    {
        $carpeta = $this->carpetaTemporalDeTest('validar_mundos');
        File::ensureDirectoryExists($carpeta);
        file_put_contents($carpeta.'/mundo.yaml', Yaml::dump($mundo, 8));
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($carpeta));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($mensaje);
        (new DemoWorldLoader($carpeta))->load('mundo');
    }
}
