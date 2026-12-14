<?php

namespace Modules\Consentimientos\Tests\Feature;

use App\Models\Ciudadano;
use Database\Seeders\Ciam\TiposPlanCiam;
use Database\Seeders\Demo\ConsentimientosPruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Modules\Centro\Models\Centro;
use Modules\Ciudadania\Models\ProteccionCiudadano;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Requisitos\Tests\Concerns\RequisitosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * Datos iniciales de consentimientos (paso 9): los tipos del CIAM Puente de Vallecas, que desde la
 * tarea 2.4 trae el paquete del municipio, y los datos de prueba de staging.
 */
class DatosInicialesTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;
    use RequisitosTestSetup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarRequisitos();

        Storage::fake('documentos');
        $temporal = $this->carpetaTemporalDeTest('ingesta-consentimientos-datos');
        File::deleteDirectory($temporal);
        config(['documentos.ingesta.directorio_temporal' => $temporal]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Cuatro tipos, versión 1 sin validar, sin requisitos de acción; una segunda vez no cambia nada. */
    #[Test]
    public function tipos_del_ciam(): void
    {
        $this->cargarConsentimientosMadrid();
        $segunda = $this->cargarConsentimientosMadrid();
        $this->assertSame([], $segunda->modulos()['consentimientos']['creados']);

        $tipos = TipoConsentimiento::where('propietario_id', $this->ciamVallecas->id)->with(['versionPublicada', 'reglas', 'vias'])->get()->keyBy('codigo');
        $this->assertEqualsCanonicalizing(['tratamiento_datos', 'autorizacion_actividades_menores', 'atencion_psicologica_menores', 'uso_imagen'], $tipos->keys()->all());
        foreach ($tipos as $tipo) {
            $this->assertSame($tipo->codigo, $tipo->clave_comun);
            $this->assertFalse($tipo->versionPublicada->validada, $tipo->codigo);
            $this->assertSame(1, $tipo->versiones()->count());
        }

        $this->assertSame([ViaAlternativa::ImposibilidadComunicacion], $tipos['autorizacion_actividades_menores']->vias->pluck('via')->all());
        $this->assertEqualsCanonicalizing([ViaAlternativa::Art156, ViaAlternativa::ResolucionJudicial], $tipos['atencion_psicologica_menores']->vias->pluck('via')->all());
        // El mayor de 16 firma en la misma hoja (DS-2026-12-12-02)
        $regla16 = $tipos['atencion_psicologica_menores']->reglas->firstWhere('orden', 1);
        $this->assertSame(RolOtorgante::TodosTitularesPatriaPotestad, $regla16->otorgante);
        $this->assertTrue($regla16->firma_persona);
        $this->assertSame(['uso_interno', 'publicacion'], $tipos['uso_imagen']->versionPublicada->apartados->pluck('codigo')->all());

        $this->assertSame(0, RequisitoAccion::count());
    }

    /** Sin el CIAM, el paquete no crea sus tipos y lo dice (D1). [negativo] */
    #[Test]
    public function sin_el_centro_no_hace_nada(): void
    {
        $this->ciamVallecas->update(['nombre' => 'Otro CIAM']);

        $informe = $this->cargarConsentimientosMadrid();

        $this->assertSame(0, TipoConsentimiento::count());
        $this->assertCount(4, $informe->modulos()['consentimientos']['omitidos']);
    }

    /** Los datos de prueba no crean los tipos del CIAM: sin ellos, fallan diciéndolo. [negativo] */
    #[Test]
    public function los_datos_de_prueba_exigen_los_tipos_del_paquete(): void
    {
        $this->expectExceptionMessage('no tiene sus tipos de consentimiento');

        $this->seed(ConsentimientosPruebaSeeder::class);
    }

    /** Los datos de staging: tipos, otro uso de imagen, dos requisitos y los consentimientos de prueba; dos veces, lo mismo. */
    #[Test]
    public function datos_de_prueba(): void
    {
        Carbon::setTestNow();
        Centro::whereKey($this->cssNorte->id)->update(['nombre' => 'Centro de Servicios Sociales Entrevías']);
        $this->psicologaVallecas->update(['email' => 'psicologa.ciam@vida.local']);
        TipoPlan::create(['slug' => TiposPlanCiam::PIA_INFANTIL, 'nombre' => 'PIA · Área psicológica infantil', 'ambito' => 'especializado', 'activo' => true]);

        $this->cargarConsentimientosMadrid();
        $this->seed(ConsentimientosPruebaSeeder::class);
        $this->seed(ConsentimientosPruebaSeeder::class);

        $this->assertSame(2, TipoConsentimiento::where('codigo', 'uso_imagen')->count());
        $this->assertSame(1, TipoConsentimiento::where('codigo', 'uso_imagen')->where('propietario_id', $this->cssNorte->id)->count());
        $this->assertEqualsCanonicalizing([NivelRequisito::Salvable, NivelRequisito::Bloqueante], RequisitoAccion::pluck('nivel')->all());

        $otorgados = Consentimiento::where('estado', EstadoConsentimiento::Otorgado)->get();
        $this->assertCount(2, $otorgados);
        $art156 = $otorgados->firstWhere('via', ViaAlternativa::Art156);
        $this->assertNotNull($art156);
        $this->assertTrue($art156->reservado);
        $this->assertSame(2, $art156->documentos()->count());
        // La madre y el hijo del art. 156, protegidos con su registro de protección
        $diego = Ciudadano::withoutGlobalScopes()->findOrFail($art156->titular_id);
        $this->assertTrue($diego->colectivo_extra_protegido);
        $this->assertSame(2, ProteccionCiudadano::where('accion', ProteccionCiudadano::MARCAR)->count());
    }
}
