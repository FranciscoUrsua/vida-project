<?php

namespace Tests\Feature\Demo;

use Database\Seeders\Demo\CredencialesDemo;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * TF-AUT-21 (servicio) — Las contraseñas de los usuarios de los mundos salen del fichero local de
 * credenciales; a quien no la tiene se le genera una, se guarda con permisos 0600 y se muestra
 * una vez. La carga del mundo con el fichero está en `ContrasenasMundosDemoTest`.
 */
class CredencialesDemoTest extends TestCase
{
    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->carpeta = $this->carpetaTemporalDeTest('credenciales_demo');
        File::deleteDirectory($this->carpeta);
        File::ensureDirectoryExists($this->carpeta);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->carpeta);
        parent::tearDown();
    }

    #[Test]
    public function tf_aut_21_genera_guarda_con_0600_y_reutiliza(): void
    {
        $ruta = $this->carpeta.'/credenciales.json';

        $primera = new CredencialesDemo($ruta);
        $contrasena = $primera->para('ts1.prueba@demo.es');
        $otra = $primera->para('ts2.prueba@demo.es');
        $primera->guardar();

        $this->assertGreaterThanOrEqual(14, strlen($contrasena));
        $this->assertNotSame($contrasena, $otra, 'Dos usuarios sin contraseña reciben contraseñas distintas');
        $this->assertSame(['ts1.prueba@demo.es', 'ts2.prueba@demo.es'], array_keys($primera->nuevas()));
        $this->assertStringContainsString($contrasena, implode("\n", $primera->lineasNuevas()));
        $this->assertSame(0600, fileperms($ruta) & 0777);
        $this->assertSame($contrasena, json_decode((string) file_get_contents($ruta), true)['ts1.prueba@demo.es']);

        $segunda = new CredencialesDemo($ruta);
        $this->assertSame($contrasena, $segunda->para('ts1.prueba@demo.es'));
        $this->assertSame([], $segunda->nuevas(), 'La guardada no se vuelve a mostrar');
        $this->assertSame([], $segunda->lineasNuevas());
    }

    #[Test]
    public function tf_aut_21_sin_guardar_no_escribe_y_un_valor_vacio_se_genera(): void
    {
        $ruta = $this->carpeta.'/credenciales.json';
        file_put_contents($ruta, json_encode(['aux.prueba@demo.es' => '']));

        $credenciales = new CredencialesDemo($ruta);
        $generada = $credenciales->para('aux.prueba@demo.es');

        $this->assertNotSame('', $generada);
        $this->assertSame(['aux.prueba@demo.es' => ''], json_decode((string) file_get_contents($ruta), true), 'Sin guardar() no se toca el fichero');
    }

    #[Test]
    public function tf_aut_21_un_fichero_ilegible_no_se_sobrescribe(): void
    {
        $ruta = $this->carpeta.'/credenciales.json';
        file_put_contents($ruta, 'no es json');

        try {
            (new CredencialesDemo($ruta))->para('ts1.prueba@demo.es');
            $this->fail('Ha leído un fichero de credenciales que no es JSON');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('no es un objeto JSON', $e->getMessage());
        }

        $this->assertSame('no es json', file_get_contents($ruta));
    }

    #[Test]
    public function tf_aut_21_la_plantilla_solo_tiene_claves_sin_valores(): void
    {
        $plantilla = json_decode((string) file_get_contents(database_path(CredencialesDemo::PLANTILLA)), true);

        $this->assertIsArray($plantilla);
        $this->assertNotEmpty($plantilla);
        $this->assertSame([''], array_values(array_unique($plantilla)));
    }
}
