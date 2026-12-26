<?php

namespace Modules\Intervencion\Tests\Feature\Pdf;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Escalas\Tests\Concerns\EscalaSeccionesSetup;
use Modules\Intervencion\Enums\ContenidoEscalasDocumento;
use Modules\Intervencion\Http\Livewire\Plan\ObjetivosPlan;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\ObjetivoCatalogo;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\PlanFichaDiagnostico;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Models\TipoPlanEscalaRecomendada;
use Modules\Intervencion\Models\Valoracion;
use Modules\Intervencion\Services\Actuaciones\ContextoActuacion;
use Modules\Intervencion\Services\Actuaciones\PaseEscalaService;
use Modules\Intervencion\Services\PlanPdfService;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Documento del plan configurable por tipo de plan (TF-PFE-04 a 08, grupo B; D1, D2, RN-PFE-01 a 03).
 *
 * Se comprueba el texto del PDF generado (pdftotext), no el HTML intermedio.
 */
class DocumentoPlanTest extends TestCase
{
    use CircuitoTestSetup;
    use EscalaSeccionesSetup;
    use RefreshDatabase;

    private TipoPlan $tipoPlanMayores;

    private TipoFicha $fichaAutonomia;

    private PlanDeIntervencion $planRosa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();

        $this->tipoPlanMayores = TipoPlan::factory()->asp()->create(['nombre' => 'Plan de mayores']);
        $this->fichaAutonomia = TipoFicha::factory()->create([
            'nombre' => 'Valoración de autonomía',
            'schema' => ['campos' => [
                ['id' => 'situacion', 'tipo' => 'texto', 'etiqueta' => 'Situación', 'obligatorio' => false, 'orden' => 1],
            ]],
        ]);

        $this->planRosa = $this->planActivo($this->historiaAna, $this->tipoPlanMayores, $this->cssNorte, $this->tsNorte);
        $this->fichaEnDiagnostico($this->planRosa);
        $this->actingAs($this->tsNorte);
    }

    /** TF-PFE-04 — PISO en `completo`: el mismo contenido que antes salvo las notas; por defecto, solo la referencia. */
    #[Test]
    public function tf_pfe_04_cambios_aprobados_y_nada_mas(): void
    {
        $this->fichaEnDiagnostico($this->pisoAna);

        $porDefecto = $this->textoPdf($this->pisoAna);
        $this->assertStringContainsString('valoración de autonomía · 10/12/2026', $porDefecto);
        $this->assertStringNotContainsString('valor-ficha-abc', $porDefecto);

        $this->planPiso->update(['valoraciones_en_documento' => 'completo']);
        $completo = $this->textoPdf($this->pisoAna->fresh());
        $this->assertStringContainsString('plan de intervención social', $completo);
        $this->assertStringContainsString('diagnóstico social', $completo);
        $this->assertStringContainsString('situación: valor-ficha-abc', $completo);
        $this->assertStringNotContainsString('nota-interna-xyz', $completo);
    }

    /** TF-PFE-05 — Título, rótulo y pie del tipo; sin título, los textos por defecto. [negativo] */
    #[Test]
    public function tf_pfe_05_titulo_rotulo_y_pie(): void
    {
        $this->tipoPlanMayores->update(['titulo_documento' => 'Plan de apoyo a la autonomía', 'rotulo_diagnostico' => 'Valoración']);

        $texto = $this->textoPdf($this->planRosa->fresh());
        $this->assertStringContainsString('plan de apoyo a la autonomía', $texto);
        $this->assertStringContainsString('plan de apoyo a la autonomía — vida360', $texto);
        $this->assertStringContainsString('valoración sin diagnóstico registrado', $texto);
        $this->assertStringNotContainsString('plan de intervención social', $texto);
        $this->assertStringNotContainsString('diagnóstico social', $texto);

        $this->tipoPlanMayores->update(['titulo_documento' => null, 'rotulo_diagnostico' => null]);
        $texto = $this->textoPdf($this->planRosa->fresh());
        $this->assertStringContainsString('plan de intervención social — vida360', $texto);
        $this->assertStringContainsString('diagnóstico social', $texto);
    }

    /** TF-PFE-06 — `referencia` imprime nombre y fecha sin valores; `ninguno`, nada; `completo`, los valores. [negativo] */
    #[Test]
    public function tf_pfe_06_valoraciones_referencia_ninguno_y_completo(): void
    {
        $texto = $this->textoPdf($this->planRosa);
        $this->assertStringContainsString('valoración de autonomía · 10/12/2026', $texto);
        $this->assertStringNotContainsString('valor-ficha-abc', $texto);

        $this->tipoPlanMayores->update(['valoraciones_en_documento' => 'ninguno']);
        $texto = $this->textoPdf($this->planRosa->fresh());
        $this->assertStringNotContainsString('valoración de autonomía', $texto);
        $this->assertStringNotContainsString('valor-ficha-abc', $texto);

        $this->tipoPlanMayores->update(['valoraciones_en_documento' => 'completo']);
        $texto = $this->textoPdf($this->planRosa->fresh());
        $this->assertStringContainsString('valoración de autonomía', $texto);
        $this->assertStringContainsString('situación: valor-ficha-abc', $texto);
    }

    /** TF-PFE-07 — Las notas de las fichas no se imprimen nunca, en ningún tipo. [negativo] */
    #[Test]
    public function tf_pfe_07_las_notas_nunca(): void
    {
        $this->fichaEnDiagnostico($this->pisoAna);
        $this->tipoPlanMayores->update(['valoraciones_en_documento' => 'completo']);
        $this->planPiso->update(['valoraciones_en_documento' => 'completo']);

        foreach ([$this->planRosa->fresh(), $this->pisoAna->fresh()] as $plan) {
            $texto = $this->textoPdf($plan);
            $this->assertStringContainsString('valor-ficha-abc', $texto, 'La ficha se imprime completa');
            $this->assertStringNotContainsString('nota-interna-xyz', $texto);
        }
    }

    /** TF-PFE-08 — Con `ninguno`, el diagnóstico propone objetivos específicos aunque el catálogo no tenga generales. */
    #[Test]
    public function tf_pfe_08_diagnostico_desacoplado_del_documento(): void
    {
        $this->tipoPlanMayores->update(['valoraciones_en_documento' => 'ninguno']);
        $especifico = ObjetivoCatalogo::create([
            'tipo_plan_id' => $this->tipoPlanMayores->id,
            'nivel' => 'especifico',
            'tipo_ficha_id' => $this->fichaAutonomia->id,
            'texto' => 'Mantener la autonomía en las actividades básicas',
            'orden' => 1,
            'activo' => true,
        ]);

        $this->assertSame(1, $this->planRosa->fichasDiagnostico()->count());
        $this->assertStringNotContainsString('valoración de autonomía', $this->textoPdf($this->planRosa->fresh()));

        $componente = Livewire::test(ObjetivosPlan::class, ['planId' => $this->planRosa->id, 'plan' => $this->planRosa->fresh(), 'editable' => true])
            ->assertDontSee($especifico->texto)
            ->call('abrirModalObjetivo')
            ->assertSee($especifico->texto)
            ->assertDontSee('Objetivos generales')
            ->set('objetivosCatalogoSeleccionados', [$especifico->id])
            ->call('guardarObjetivosDesdeCatalogo');

        $this->assertSame(1, $this->planRosa->objetivos()->where('objetivo_catalogo_id', $especifico->id)->count());

        $general = ObjetivoCatalogo::create([
            'tipo_plan_id' => $this->tipoPlanMayores->id,
            'nivel' => 'general',
            'texto' => 'Favorecer la permanencia en el domicilio',
            'orden' => 1,
            'activo' => true,
        ]);
        $componente->call('abrirModalObjetivo')
            ->assertSee('Objetivos generales')
            ->assertSee($general->texto)
            ->assertSee('Objetivos específicos')
            ->assertSee($especifico->texto);
    }

    /** Ficha de autonomía con valor y notas, valorada el 10/12/2026, en el diagnóstico del plan. */
    /** TF-PFE-09 — Escalas en el documento: solo el resultado del último pase; nada de respuestas, notas ni valoración. */
    #[Test]
    public function tf_pfe_09_escalas_en_el_documento(): void
    {
        $escala = $this->crearEscalaSecciones();
        TipoPlanEscalaRecomendada::create(['tipo_plan_id' => $this->tipoPlanMayores->id, 'tipo_escala_id' => $escala->id, 'orden' => 0]);
        $this->tipoPlanMayores->update(['escalas_en_documento' => ContenidoEscalasDocumento::Resultado]);
        $contexto = ContextoActuacion::desdeHistoria($this->historiaAna, $this->tsNorte);

        Carbon::setTestNow('2026-11-02 10:00');
        app(PaseEscalaService::class)->registrar($contexto, $escala, $this->respuestasQueSuman(['s1' => 4, 's2' => 0]), 'Pase anterior con su valoración.');
        Carbon::setTestNow('2026-12-10 10:00');
        $ultimo = app(PaseEscalaService::class)->registrar($contexto, $escala, $this->respuestasQueSuman(['s1' => 11, 's2' => 10]), 'VALORACION-PROF-XYZ del último pase.');
        $ultimo->update(['notas' => 'NOTA-PASE-ABC']);
        Carbon::setTestNow('2026-12-15 10:00');

        $texto = $this->textoPdf($this->planRosa->fresh());

        $this->assertStringContainsString('escala por secciones (test) · 10/12/2026', $texto);
        $this->assertStringContainsString('55 % · atención', $texto);
        $this->assertStringContainsString('s2: 10/12 · malestar alto', $texto);
        $this->assertStringNotContainsString('02/11/2026', $texto, 'Solo el último pase.');
        // [negativo] Nunca ítems, respuestas, notas ni la valoración profesional
        $this->assertStringNotContainsString('ítem 1 de s1', $texto);
        $this->assertStringNotContainsString('opción', $texto);
        $this->assertStringNotContainsString('nota-pase-abc', $texto);
        $this->assertStringNotContainsString('valoracion-prof-xyz', $texto);

        $this->tipoPlanMayores->update(['escalas_en_documento' => ContenidoEscalasDocumento::No]);
        $this->assertStringNotContainsString('escala por secciones', $this->textoPdf($this->planRosa->fresh()));
    }

    private function fichaEnDiagnostico(PlanDeIntervencion $plan): Ficha
    {
        $valoracion = Valoracion::factory()->create([
            'historia_id' => $plan->historia_id,
            'profesional_id' => $this->tsNorte->id,
            'fecha' => '2026-12-10',
        ]);
        $ficha = Ficha::factory()->create([
            'valoracion_id' => $valoracion->id,
            'historia_id' => $plan->historia_id,
            'tipo_ficha_id' => $this->fichaAutonomia->id,
            'schema_snapshot' => $this->fichaAutonomia->schema,
            'datos' => ['situacion' => 'VALOR-FICHA-ABC'],
            'notas' => 'NOTA-INTERNA-XYZ',
            'completada' => true,
        ]);
        PlanFichaDiagnostico::create(['plan_id' => $plan->id, 'ficha_id' => $ficha->id, 'orden' => 1]);

        return $ficha;
    }

    private function textoPdf(PlanDeIntervencion $plan): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'plan');
        file_put_contents($ruta, app(PlanPdfService::class)->generar($plan));
        $texto = (string) shell_exec('pdftotext -enc UTF-8 '.escapeshellarg($ruta).' -');
        unlink($ruta);

        // Los títulos de sección salen en mayúsculas (CSS): se compara en minúsculas
        return mb_strtolower((string) preg_replace('/\s+/u', ' ', $texto));
    }
}
