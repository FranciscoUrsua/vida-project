<?php

namespace Modules\Consentimientos\Tests\Feature;

use App\Filament\Resources\TipoConsentimientoResource\Pages\ListTiposConsentimiento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Services\HojaConsentimientoPdf;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use Modules\Consentimientos\Tests\Concerns\TextoPdf;
use Modules\Documentos\Models\EstiloInforme;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Propietario del tipo (RN-16, RN-17) en lo que toca al catálogo (paso 4): cabecera de la hoja y
 * listado agrupado por clave común. La disponibilidad por propietario y la verificación (resto de
 * TF-CON-46 y 47) llegan con el paso 5.
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class PropietarioTest extends TestCase
{
    use ConsentimientosTestSetup;
    use RefreshDatabase;
    use TextoPdf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarConsentimientos();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** TF-CON-45 — Cabecera con el propietario y el estilo de su UO. */
    #[Test]
    public function tf_con_45_cabecera_con_el_propietario(): void
    {
        EstiloInforme::create([
            'unidad_organizativa_id' => $this->uoCiamVallecas->id,
            'nombre_unidad_cabecera' => 'Dirección General de Igualdad',
            'direccion_cabecera' => 'Calle de prueba, 1',
            'creado_por' => $this->admin->id,
        ]);
        $hoja = app(HojaConsentimientoPdf::class);

        $imagen = $this->paginasPdf($hoja->muestra($this->tipoImagen->versionPublicada))[0];
        $cabecera = implode("\n", array_slice(explode("\n", trim($imagen)), 0, 4));
        $this->assertStringContainsString('CIAM Puente de Vallecas', $cabecera);
        $this->assertStringContainsString('Dirección General de Igualdad', $cabecera);

        $rmi = $this->paginasPdf($hoja->muestra($this->tipoRmi->versionPublicada))[0];
        $this->assertStringContainsString($this->servicioRmi->nombre, implode("\n", array_slice(explode("\n", trim($rmi)), 0, 4)));
        $this->assertStringNotContainsString('CIAM Puente de Vallecas', $rmi);
        $this->assertStringNotContainsString('Dirección General de Igualdad', $rmi);
    }

    /** TF-CON-47 (catálogo) — El listado agrupa por clave común los tipos equivalentes de distintos propietarios. */
    #[Test]
    public function tf_con_47_listado_agrupado_por_clave_comun(): void
    {
        $tipoUsera = $this->tipoConsentimiento($this->ciamUsera, 'imagen_usera', 'Imagen en el CIAM de Usera', [
            [['tipo' => 'siempre'], RolOtorgante::Persona, false],
        ], ['clave_comun' => 'uso_imagen'], texto: 'Texto propio del CIAM de Usera.');

        $this->actingAs($this->admin);
        $listado = Livewire::test(ListTiposConsentimiento::class)
            ->assertCanSeeTableRecords([$this->tipoImagen, $this->tipoImagenCss, $tipoUsera]);

        $pagina = $listado->instance();
        $this->assertInstanceOf(ListTiposConsentimiento::class, $pagina);
        $grupo = $pagina->getTableRecords()->filter(fn ($tipo) => $tipo->clave_comun === 'uso_imagen');
        $this->assertEqualsCanonicalizing([$this->tipoImagen->id, $this->tipoImagenCss->id, $tipoUsera->id], $grupo->pluck('id')->all());

        // Los del mismo grupo salen seguidos
        $orden = $pagina->getTableRecords()->pluck('clave_comun')->values()->all();
        $posiciones = array_keys($orden, 'uso_imagen', true);
        $this->assertSame(range($posiciones[0], $posiciones[0] + 2), $posiciones);

        // Etiqueta «Borrador» para el tipo con la versión publicada sin validar
        $listado->assertTableColumnStateSet('texto', 'Borrador', $this->tipoImagenCss)
            ->assertTableColumnStateSet('texto', 'Validado', $this->tipoImagen);

        // Filtro por propietario
        $listado->filterTable('propietario', "centro:{$this->cssNorte->id}")
            ->assertCanSeeTableRecords([$this->tipoImagenCss])
            ->assertCanNotSeeTableRecords([$this->tipoImagen, $tipoUsera, $this->tipoRmi]);
    }
}
