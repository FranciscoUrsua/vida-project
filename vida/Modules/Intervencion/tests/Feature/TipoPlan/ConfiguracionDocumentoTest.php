<?php

namespace Modules\Intervencion\Tests\Feature\TipoPlan;

use App\Filament\Resources\TipoPlanResource;
use App\Filament\Resources\TipoPlanResource\Pages\EditTipoPlan;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Intervencion\Enums\ContenidoEscalasDocumento;
use Modules\Intervencion\Enums\ContenidoValoracionesDocumento;
use Modules\Intervencion\Enums\PeriodicidadSeguimiento;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Documento y periodicidad configurables en el tipo de plan (TF-PFE-01 y 02, grupo A).
 */
class ConfiguracionDocumentoTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    private TipoPlan $tipoPlanMayores;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
        $this->tipoPlanMayores = TipoPlan::factory()->asp()->create(['nombre' => 'Plan de apoyo a la autonomía']);
    }

    /** TF-PFE-01 — Los tipos existentes y los nuevos nacen con `referencia`, `no`, `trimestral` y textos por defecto (D2). */
    #[Test]
    public function tf_pfe_01_valores_por_defecto_de_los_tipos(): void
    {
        $nuevo = TipoPlan::create(['slug' => 'plan-jovenes', 'nombre' => 'Plan de jóvenes', 'ambito' => 'asp']);

        foreach ([$this->planPiso->fresh(), $this->planPia->fresh(), $nuevo->fresh(), $nuevo] as $tipo) {
            $this->assertSame(ContenidoValoracionesDocumento::Referencia, $tipo->valoraciones_en_documento, $tipo->slug);
            $this->assertSame(ContenidoEscalasDocumento::No, $tipo->escalas_en_documento, $tipo->slug);
            $this->assertSame(PeriodicidadSeguimiento::Trimestral, $tipo->periodicidad_defecto, $tipo->slug);
            $this->assertNull($tipo->titulo_documento);
            $this->assertNull($tipo->rotulo_diagnostico);
            $this->assertSame('Plan de intervención social', $tipo->tituloDocumento());
            $this->assertSame('Diagnóstico social', $tipo->rotuloDiagnostico());
        }
    }

    /** TF-PFE-02 — `adm_sistema` edita los cinco campos en Filament y se guardan. */
    #[Test]
    public function tf_pfe_02_filament_guarda_los_cinco_campos(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditTipoPlan::class, ['record' => $this->tipoPlanMayores->getRouteKey()])
            ->fillForm([
                'titulo_documento' => 'Plan de apoyo a la autonomía',
                'rotulo_diagnostico' => 'Valoración',
                'valoraciones_en_documento' => 'completo',
                'escalas_en_documento' => 'resultado',
                'periodicidad_defecto' => 'semestral',
                'propone_proteccion' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $tipo = $this->tipoPlanMayores->fresh();
        $this->assertSame('Plan de apoyo a la autonomía', $tipo->tituloDocumento());
        $this->assertSame('Valoración', $tipo->rotuloDiagnostico());
        $this->assertSame(ContenidoValoracionesDocumento::Completo, $tipo->valoraciones_en_documento);
        $this->assertSame(ContenidoEscalasDocumento::Resultado, $tipo->escalas_en_documento);
        $this->assertSame(PeriodicidadSeguimiento::Semestral, $tipo->periodicidad_defecto);
        $this->assertTrue($tipo->propone_proteccion);
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string}>
     */
    public static function valoresInvalidos(): array
    {
        return [
            'valoraciones fuera del enum' => [['valoraciones_en_documento' => 'todo'], 'valoraciones_en_documento'],
            'escalas fuera del enum' => [['escalas_en_documento' => 'respuestas'], 'escalas_en_documento'],
            'periodicidad fuera del enum' => [['periodicidad_defecto' => 'quincenal'], 'periodicidad_defecto'],
            'título de más de 120' => [['titulo_documento' => str_repeat('a', 121)], 'titulo_documento'],
            'rótulo de más de 60' => [['rotulo_diagnostico' => str_repeat('a', 61)], 'rotulo_diagnostico'],
        ];
    }

    /**
     * TF-PFE-02 — Valores fuera del enum o textos demasiado largos se rechazan en el formulario. [negativo]
     *
     * @param array<string, string> $datos
     */
    #[Test]
    #[DataProvider('valoresInvalidos')]
    public function tf_pfe_02_filament_rechaza_valores_invalidos(array $datos, string $campo): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditTipoPlan::class, ['record' => $this->tipoPlanMayores->getRouteKey()])
            ->fillForm($datos)
            ->call('save')
            ->assertHasFormErrors([$campo]);

        $tipo = $this->tipoPlanMayores->fresh();
        $this->assertSame(ContenidoValoracionesDocumento::Referencia, $tipo->valoraciones_en_documento);
        $this->assertNull($tipo->titulo_documento);
    }

    /** TF-PFE-02 — La base de datos rechaza valores fuera del enum aunque no se pase por Filament. [negativo] */
    #[Test]
    public function tf_pfe_02_la_base_de_datos_rechaza_valores_fuera_del_enum(): void
    {
        $this->expectException(QueryException::class);
        DB::table('tipos_plan')->where('id', $this->tipoPlanMayores->id)->update(['valoraciones_en_documento' => 'todo']);
    }

    /** TF-PFE-02 — Sin `configuracion.acceder` no se accede a la edición del tipo de plan. [negativo] */
    #[Test]
    public function tf_pfe_02_sin_configuracion_no_accede(): void
    {
        $this->assertFalse($this->tsNorte->can('configuracion.acceder'));
        $this->actingAs($this->tsNorte);

        $this->assertFalse(TipoPlanResource::canEdit($this->tipoPlanMayores));
        // Sin acceso al panel, Filament redirige; con acceso y sin el permiso, 403
        $status = $this->get(TipoPlanResource::getUrl('edit', ['record' => $this->tipoPlanMayores]))->status();
        $this->assertContains($status, [302, 403]);
    }
}
