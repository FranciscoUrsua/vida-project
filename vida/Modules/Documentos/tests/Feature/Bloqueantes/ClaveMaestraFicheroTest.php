<?php

namespace Modules\Documentos\Tests\Feature\Bloqueantes;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Modules\Documentos\Contracts\ProveedorClavesMaestras;
use Modules\Documentos\Exceptions\ConfiguracionDocumentosException;
use Modules\Documentos\Models\DocumentoVersion;
use Modules\Documentos\Services\LecturaDocumentoService;
use Modules\Documentos\Tests\Concerns\DocumentosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Clave maestra de documentos en un fichero y rotación (B20). TF-BLQ-57 y 58.
 */
class ClaveMaestraFicheroTest extends TestCase
{
    use DocumentosTestSetup;
    use RefreshDatabase;

    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararDocumentos();
        $this->actingAs($this->profesional);

        $this->carpeta = $this->carpetaTemporalDeTest('claves');
        File::deleteDirectory($this->carpeta);
        File::ensureDirectoryExists($this->carpeta, 0700);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->carpeta);
        parent::tearDown();
    }

    #[Test]
    public function tf_blq_57_con_la_clave_en_un_fichero_se_cifra_y_se_descifra(): void
    {
        $this->usarFichero($this->ficheroDeClave('vigente'));

        $version = $this->alta([$this->ana])->versionVigente;

        $this->assertSame(app(ProveedorClavesMaestras::class)->idClaveActual(), $version->id_clave_maestra);
        $this->assertStringStartsWith('%PDF', app(LecturaDocumentoService::class)->contenido($version));
    }

    #[Test]
    public function tf_blq_57_el_fichero_manda_sobre_la_variable_de_entorno(): void
    {
        $idDeLaVariable = app(ProveedorClavesMaestras::class)->idClaveActual();

        config(['documentos.clave_maestra_fichero' => $this->ficheroDeClave('vigente')]);

        $this->assertNotSame($idDeLaVariable, app(ProveedorClavesMaestras::class)->idClaveActual());
    }

    #[Test]
    public function tf_blq_57_un_fichero_ilegible_da_un_error_claro_sin_la_ruta(): void
    {
        $log = $this->registrarLog();
        $ruta = $this->carpeta.'/no-existe';
        $this->usarFichero($ruta);

        try {
            app(ProveedorClavesMaestras::class);
            $this->fail('Sin poder leer el fichero, la custodia no funciona');
        } catch (ConfiguracionDocumentosException $e) {
            $this->assertStringContainsString('No se puede leer el fichero de la clave maestra de documentos', $e->getMessage());
            $this->assertStringNotContainsString($ruta, $e->getMessage());
            $this->assertStringNotContainsString($this->carpeta, $e->getMessage());
        }

        $this->assertCount(1, array_filter($log->mensajes, fn (MessageLogged $m): bool => $m->level === 'error' && ($m->context['ruta'] ?? null) === $ruta));
    }

    #[Test]
    public function tf_blq_57_un_fichero_con_otro_formato_se_rechaza(): void
    {
        $ruta = $this->carpeta.'/mala';
        File::put($ruta, 'no-es-una-clave');
        $this->usarFichero($ruta);

        $this->expectException(ConfiguracionDocumentosException::class);
        app(ProveedorClavesMaestras::class);
    }

    #[Test]
    public function la_variable_de_entorno_fuera_de_local_y_tests_deja_un_aviso(): void
    {
        $log = $this->registrarLog();
        $this->app['env'] = 'production';

        app(ProveedorClavesMaestras::class);

        $this->assertCount(1, array_filter($log->mensajes, fn (MessageLogged $m): bool => $m->level === 'warning' && str_contains($m->message, 'DOCUMENTOS_CLAVE_MAESTRA_FICHERO')));
    }

    #[Test]
    public function un_fichero_legible_por_otros_deja_un_aviso(): void
    {
        $log = $this->registrarLog();
        $ruta = $this->ficheroDeClave('abierta');
        chmod($ruta, 0644);
        $this->usarFichero($ruta);

        app(ProveedorClavesMaestras::class);

        $this->assertCount(1, array_filter($log->mensajes, fn (MessageLogged $m): bool => $m->level === 'warning' && str_contains($m->message, '0400')));
    }

    #[Test]
    public function tf_blq_58_tras_rotar_los_documentos_anteriores_se_abren_con_la_clave_nueva(): void
    {
        $anterior = $this->ficheroDeClave('anterior');
        $nueva = $this->ficheroDeClave('nueva');

        $this->usarFichero($anterior);
        $version = $this->alta([$this->ana])->versionVigente;
        $original = app(LecturaDocumentoService::class)->contenido($version);

        // Solo con la clave nueva, lo anterior no se abre.
        $this->usarFichero($nueva);
        try {
            app(LecturaDocumentoService::class)->contenido($version->fresh());
            $this->fail('Sin la clave anterior no debía abrirse');
        } catch (ConfiguracionDocumentosException) {
        }

        // Rotación: la nueva vigente y la anterior solo para descifrar.
        config(['documentos.claves_anteriores_ficheros' => $anterior]);
        $this->assertSame(0, Artisan::call('documentos:rotar-clave'));
        $this->assertStringContainsString('Versiones rotadas: 1. Con fallo: 0.', Artisan::output());

        // Se retira la anterior: el documento se abre con la nueva y no cambia.
        config(['documentos.claves_anteriores_ficheros' => null]);
        $rotada = DocumentoVersion::findOrFail($version->id);
        $this->assertSame(app(ProveedorClavesMaestras::class)->idClaveActual(), $rotada->id_clave_maestra);
        $this->assertSame($original, app(LecturaDocumentoService::class)->contenido($rotada));

        // Repetirla no tiene nada que hacer.
        Artisan::call('documentos:rotar-clave');
        $this->assertStringContainsString('Versiones por volver a envolver: 0.', Artisan::output());
    }

    #[Test]
    public function tf_blq_58_sin_la_clave_anterior_la_rotacion_falla_y_no_toca_la_version(): void
    {
        $this->usarFichero($this->ficheroDeClave('anterior'));
        $version = $this->alta([$this->ana])->versionVigente;

        $this->usarFichero($this->ficheroDeClave('nueva'));

        $this->assertSame(1, Artisan::call('documentos:rotar-clave'));
        $this->assertSame($version->clave_cifrada, DocumentoVersion::findOrFail($version->id)->clave_cifrada);
    }

    /**
     * Recoge los mensajes del log desde este momento.
     *
     * @return object{mensajes: list<MessageLogged>}
     */
    private function registrarLog(): object
    {
        $registro = new class
        {
            /** @var list<MessageLogged> */
            public array $mensajes = [];
        };
        Event::listen(MessageLogged::class, function (MessageLogged $m) use ($registro): void {
            $registro->mensajes[] = $m;
        });

        return $registro;
    }

    private function ficheroDeClave(string $nombre): string
    {
        $ruta = $this->carpeta.'/'.$nombre;
        File::put($ruta, 'base64:'.base64_encode(random_bytes(32))."\n");
        chmod($ruta, 0400);

        return $ruta;
    }

    private function usarFichero(string $ruta): void
    {
        config(['documentos.clave_maestra_fichero' => $ruta, 'documentos.clave_maestra' => '']);
    }
}
