<?php

namespace Modules\Centro\Tests\Feature\Comunitaria;

use App\Filament\Resources\CentroResource\Pages\EditCentro;
use App\Filament\Resources\TipoCentroResource\Pages\EditTipoCentro;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Centro\Services\TipoCentro\CentroService;
use Modules\Centro\Services\TipoCentro\TipoCentroService;
use Modules\Comunitaria\Tests\Concerns\ComunitariaTestSetup;
use Modules\Supervision\Http\Livewire\ConfiguracionCentroPage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Parámetros de la intervención comunitaria en el tipo de centro, sobrescribibles por centro
 * (DS-2026-12-02-01 a 07; informe de calidad del 2026-12-02, hallazgo 2).
 *
 * @see docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md tarea 4
 */
class ParametrosComunitariosTest extends TestCase
{
    use ComunitariaTestSetup;
    use RefreshDatabase;

    private const INICIALES = [
        'duracion_maxima_evento_min' => 240,
        'desplazamiento_maximo_min' => 60,
        'desplazamiento_ida_defecto_min' => 30,
        'desplazamiento_vuelta_defecto_min' => 30,
        'ventana_portada_dias' => 14,
        'duracion_reunion_defecto_min' => 60,
        'duracion_sesion_defecto_min' => 120,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarComunitaria();
    }

    /** TF-QC-08 — El centro hereda los siete del tipo, personaliza uno, vuelve al tipo; cambiar el tipo no toca al personalizado (RN-07). [negativo] */
    #[Test]
    public function tf_qc_08_herencia_personalizacion_y_propagacion(): void
    {
        $this->assertSame(self::INICIALES, $this->config()->parametrosComunitarios($this->ciamVallecas->fresh()));
        $this->assertSame('tipo', $this->config()->origen($this->ciamVallecas, 'ventana_portada_dias'));

        $this->centros()->actualizar($this->ciamVallecas, ['ventana_portada_dias' => 7], $this->directoraVallecas);
        $this->assertSame(7, $this->config()->ventanaPortada($this->ciamVallecas->fresh()));
        $this->assertSame('centro', $this->config()->origen($this->ciamVallecas->fresh(), 'ventana_portada_dias'));

        // [negativo] El tipo cambia: rige en el CSS, que hereda, y no en el CIAM personalizado
        $this->tipos()->actualizar($this->tipoCiam, ['ventana_portada_dias' => 21], $this->admin);
        $this->tipos()->actualizar($this->tipoCss, ['ventana_portada_dias' => 21], $this->admin);
        $this->assertSame(7, $this->config()->ventanaPortada($this->ciamVallecas->fresh()));
        $this->assertSame(21, $this->config()->ventanaPortada($this->cssNorte->fresh()));

        $this->centros()->actualizar($this->ciamVallecas, ['ventana_portada_dias' => null], $this->directoraVallecas);
        $this->assertSame(21, $this->config()->ventanaPortada($this->ciamVallecas->fresh()));
        $this->assertSame('tipo', $this->config()->origen($this->ciamVallecas->fresh(), 'ventana_portada_dias'));
    }

    /** TF-QC-09 — Rangos y coherencia, iguales en el tipo y en el centro. [negativo] */
    #[Test]
    public function tf_qc_09_rangos_y_coherencia(): void
    {
        $this->centros()->actualizar($this->ciamVallecas, ['desplazamiento_maximo_min' => 0, 'desplazamiento_ida_defecto_min' => 0, 'desplazamiento_vuelta_defecto_min' => 0], $this->directoraVallecas);
        $this->assertSame(0, $this->config()->desplazamientoMaximo($this->ciamVallecas->fresh()));

        $rechazos = [
            ['desplazamiento_maximo_min' => -1],
            ['ventana_portada_dias' => 0],
            ['duracion_reunion_defecto_min' => 0],
            ['duracion_maxima_evento_min' => 0],
            ['desplazamiento_ida_defecto_min' => 'diez'],
            // Coherencia con los valores efectivos: el máximo del tipo es 60 y el de la duración, 240
            ['desplazamiento_ida_defecto_min' => 61, 'desplazamiento_maximo_min' => 60],
            ['duracion_sesion_defecto_min' => 241],
            ['duracion_maxima_evento_min' => 90],
        ];

        foreach ($rechazos as $datos) {
            foreach ([
                'centro' => fn () => $this->centros()->actualizar($this->cssNorte, $datos, $this->admin),
                'tipo' => fn () => $this->tipos()->actualizar($this->tipoCss, $datos, $this->admin),
            ] as $donde => $guardar) {
                try {
                    $guardar();
                    $this->fail("{$donde}: debía rechazarse ".json_encode($datos));
                } catch (DomainException) {
                }
            }
        }

        $this->assertNull($this->cssNorte->fresh()->desplazamiento_maximo_min);
        $this->assertEquals(self::INICIALES, array_map('intval', array_intersect_key($this->tipoCss->fresh()->getAttributes(), self::INICIALES)));
    }

    /** TF-QC-10 — La migración del 30 + 30: un centro con 30 pasa a heredar, uno con 45 queda personalizado; el efectivo no cambia. */
    #[Test]
    public function tf_qc_10_migracion_del_desplazamiento_por_defecto(): void
    {
        $migracion = require base_path('database/migrations/2026_12_02_200001_parametros_comunitarios_en_tipo_y_centro.php');
        $migracion->down();

        DB::table('centros')->where('id', $this->ciamVallecas->id)->update(['desplazamiento_ida_defecto_min' => 30, 'desplazamiento_vuelta_defecto_min' => 30]);
        DB::table('centros')->where('id', $this->cssNorte->id)->update(['desplazamiento_ida_defecto_min' => 45, 'desplazamiento_vuelta_defecto_min' => 30]);

        $migracion->up();

        $ciam = $this->ciamVallecas->fresh();
        $css = $this->cssNorte->fresh();
        $this->assertNull($ciam->desplazamiento_ida_defecto_min);
        $this->assertNull($ciam->desplazamiento_vuelta_defecto_min);
        $this->assertSame(45, $css->desplazamiento_ida_defecto_min);
        $this->assertNull($css->desplazamiento_vuelta_defecto_min);
        $this->assertSame([30, 30], [$this->config()->desplazamientoIdaDefecto($ciam), $this->config()->desplazamientoVueltaDefecto($ciam)]);
        $this->assertSame([45, 30], [$this->config()->desplazamientoIdaDefecto($css), $this->config()->desplazamientoVueltaDefecto($css)]);

        // El down() devuelve a cada centro su valor efectivo
        $migracion->down();
        $this->assertSame(30, DB::table('centros')->where('id', $ciam->id)->value('desplazamiento_ida_defecto_min'));
        $this->assertSame(45, DB::table('centros')->where('id', $css->id)->value('desplazamiento_ida_defecto_min'));
        $migracion->up();
    }

    /** TF-QC-11 — La supervisión adscrita personaliza los siete y vuelve al tipo desde su configuración; la de otro centro no puede. [negativo] */
    #[Test]
    public function tf_qc_11_la_supervision_los_personaliza(): void
    {
        $personalizados = [
            'duracion_maxima_evento_min' => 180,
            'desplazamiento_maximo_min' => 45,
            'desplazamiento_ida_defecto_min' => 20,
            'desplazamiento_vuelta_defecto_min' => 25,
            'ventana_portada_dias' => 7,
            'duracion_reunion_defecto_min' => 90,
            'duracion_sesion_defecto_min' => 150,
        ];

        $pagina = Livewire::actingAs($this->directoraVallecas)->test(ConfiguracionCentroPage::class)
            ->assertSet('parametros', self::INICIALES)
            ->assertSee('Heredado del tipo')
            ->set('parametros', $personalizados)
            ->call('guardarComunitaria')
            ->assertHasNoErrors()
            ->assertSee('Personalizado (tipo: 14)');
        $this->assertSame($personalizados, $this->config()->parametrosComunitarios($this->ciamVallecas->fresh()));

        $pagina->call('volverParametroAlTipo', 'ventana_portada_dias');
        $this->assertNull($this->ciamVallecas->fresh()->ventana_portada_dias);
        $this->assertSame(14, $this->config()->ventanaPortada($this->ciamVallecas->fresh()));

        // Guardar sin tocar un heredado no lo personaliza
        Livewire::actingAs($this->directoraVallecas)->test(ConfiguracionCentroPage::class)->call('guardarComunitaria')->assertHasNoErrors();
        $this->assertNull($this->ciamVallecas->fresh()->ventana_portada_dias);

        // La incoherencia se enseña como error, sin guardar nada
        Livewire::actingAs($this->directoraVallecas)->test(ConfiguracionCentroPage::class)
            ->set('parametros.desplazamiento_ida_defecto_min', 50)
            ->call('guardarComunitaria')
            ->assertHasErrors('parametros');
        $this->assertSame(20, $this->ciamVallecas->fresh()->desplazamiento_ida_defecto_min);

        // [negativo] La supervisión de otra UO no configura el CIAM (CentroPolicy::update)
        $this->expectException(AuthorizationException::class);
        $this->centros()->actualizar($this->ciamVallecas, ['ventana_portada_dias' => 3], $this->supNorte);
    }

    /** TF-QC-11 — El servidor rechaza a la supervisión un campo fuera de CAMPOS_DEL_DIRECTOR. [negativo] */
    #[Test]
    public function tf_qc_11_campo_ajeno_a_la_supervision(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->centros()->actualizar($this->ciamVallecas, ['ventana_portada_dias' => 7, 'tipo_gestion' => 'indirecta'], $this->directoraVallecas);
    }

    /** TF-QC-16 — Filament: el tipo edita los siete; el centro muestra el origen, hereda con el campo vacío y vuelve al tipo. */
    #[Test]
    public function tf_qc_16_filament(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditTipoCentro::class, ['record' => $this->tipoCiam->getRouteKey()])
            ->assertFormSet(['ventana_portada_dias' => 14, 'desplazamiento_maximo_min' => 60])
            ->fillForm(['ventana_portada_dias' => 10, 'duracion_sesion_defecto_min' => 100])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame([10, 100], [$this->tipoCiam->fresh()->ventana_portada_dias, $this->tipoCiam->fresh()->duracion_sesion_defecto_min]);

        Livewire::test(EditCentro::class, ['record' => $this->ciamVallecas->getRouteKey()])
            ->assertSee('Heredado del tipo')
            ->assertSee('Valor del tipo: 10')
            ->assertActionHidden('volverParametrosComunitarios')
            ->fillForm(['ventana_portada_dias' => '5'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(5, $this->ciamVallecas->fresh()->ventana_portada_dias);
        // Guardar sin cambios no personaliza los heredados
        $this->assertNull($this->ciamVallecas->fresh()->duracion_sesion_defecto_min);

        Livewire::test(EditCentro::class, ['record' => $this->ciamVallecas->getRouteKey()])
            ->assertSee('Personalizado')
            ->callAction('volverParametrosComunitarios');
        $this->assertNull($this->ciamVallecas->fresh()->ventana_portada_dias);
    }

    private function config(): ConfiguracionEfectivaCentro
    {
        return app(ConfiguracionEfectivaCentro::class);
    }

    private function centros(): CentroService
    {
        return app(CentroService::class);
    }

    private function tipos(): TipoCentroService
    {
        return app(TipoCentroService::class);
    }
}
