<?php

namespace Tests\Feature\Municipios;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Models\VersionConsentimiento;
use Modules\Consentimientos\Services\HojaConsentimientoPdf;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use Modules\Consentimientos\Tests\Concerns\TextoPdf;
use Modules\Organizacion\Services\ConfiguracionService;
use Modules\Organizacion\Services\IdentidadMunicipio;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Finder\Finder;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * Identidad del municipio en la configuración y merge tags `{{municipio}}` y `{{entidad}}`
 * (separación del municipio de Madrid, tarea 2.6).
 */
class IdentidadMunicipioTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use ConsentimientosTestSetup;
    use RefreshDatabase;
    use TextoPdf;

    /** TF-MUN-13 — La hoja imprime el municipio configurado y, sin él, deja el hueco y no la etiqueta. [negativo] */
    #[Test]
    public function tf_mun_13_la_hoja_imprime_el_municipio_configurado(): void
    {
        // Dado un tipo de consentimiento cuyo texto termina con el municipio y la fecha
        $this->montarConsentimientos();
        $tipo = $this->tipoConsentimiento($this->cssNorte, 'prueba_municipio', 'Prueba del municipio', [
            [['tipo' => 'siempre'], RolOtorgante::Persona, false],
        ], texto: 'Texto de prueba de {{entidad}}. {{municipio}}, {{fecha}}.');
        $version = VersionConsentimiento::where('tipo_consentimiento_id', $tipo->id)->sole();
        $configuracion = app(ConfiguracionService::class);

        // Cuando el municipio es Getafe
        $configuracion->set('municipio', 'Getafe');
        $configuracion->set('nombre_organizacion', 'Ayuntamiento de Getafe');
        $texto = $this->paginasPdfSinEspacios(app(HojaConsentimientoPdf::class)->muestra($version))[0];

        // Entonces la hoja dice «Getafe, <fecha>.» y nombra la entidad
        $this->assertStringContainsString('Getafe,'.now()->format('d/m/Y').'.', $texto);
        $this->assertStringContainsString('AyuntamientodeGetafe.', $texto);

        // Y sin municipio configurado no imprime la etiqueta
        $configuracion->set('municipio', '');
        $texto = $this->paginasPdfSinEspacios(app(HojaConsentimientoPdf::class)->muestra($version))[0];
        $this->assertStringNotContainsString('{{municipio}}', $texto);
        $this->assertStringContainsString(','.now()->format('d/m/Y').'.', $texto);
    }

    /** TF-MUN-13 — Los textos del paquete de Madrid usan `{{municipio}}` y no «Madrid, {{fecha}}». */
    #[Test]
    public function tf_mun_13_los_textos_del_paquete_no_fijan_madrid(): void
    {
        $textos = Finder::create()->files()->in(database_path('municipios/madrid/consentimientos/textos'))->name('*.md');

        $this->assertCount(4, $textos);
        foreach ($textos as $texto) {
            $this->assertStringNotContainsString('Madrid, {{fecha}}', $texto->getContents(), $texto->getFilename());
            $this->assertStringContainsString('{{municipio}}, {{fecha}}', $texto->getContents(), $texto->getFilename());
        }
    }

    /** TF-MUN-13 — `IdentidadMunicipio` devuelve lo que el administrador haya puesto en la configuración. */
    #[Test]
    public function tf_mun_13_la_identidad_sale_de_la_configuracion(): void
    {
        $configuracion = app(ConfiguracionService::class);
        $configuracion->set('responsable_tratamiento', 'Dirección General de Prueba');
        $configuracion->set('delegado_proteccion_datos', 'DPD de prueba');
        $configuracion->set('codigo_ine', '28065');

        $identidad = app(IdentidadMunicipio::class);

        $this->assertSame('Dirección General de Prueba', $identidad->responsableTratamiento());
        $this->assertSame('DPD de prueba', $identidad->delegadoProteccionDatos());
        $this->assertSame('28065', $identidad->codigoIne());
        $this->assertSame('', $identidad->municipio());
    }

    /**
     * TF-MUN-13 — Cargar `madrid` deja los textos genéricos de D2 en el responsable y el delegado, y
     * lo que el administrador cambie después es lo que devuelve `IdentidadMunicipio`.
     */
    #[Test]
    public function tf_mun_13_el_paquete_trae_los_textos_de_d2(): void
    {
        $this->cargarPaqueteMadrid(['configuracion']);
        $identidad = app(IdentidadMunicipio::class);

        $this->assertSame('Dirección General responsable del tratamiento', $identidad->responsableTratamiento());
        $this->assertSame('Delegado de Protección de Datos', $identidad->delegadoProteccionDatos());
        $this->assertSame('Madrid', $identidad->municipio());
        $this->assertSame('28079', $identidad->codigoIne());

        app(ConfiguracionService::class)->set('responsable_tratamiento', 'Dirección General de Inclusión');
        $this->cargarPaqueteMadrid(['configuracion']);

        $this->assertSame('Dirección General de Inclusión', app(IdentidadMunicipio::class)->responsableTratamiento());
    }
}
