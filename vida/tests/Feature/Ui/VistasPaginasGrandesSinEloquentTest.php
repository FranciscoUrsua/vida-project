<?php

namespace Tests\Feature\Ui;

use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Las vistas de las páginas grandes (plan, Historia Social y ficha del ciudadano) no consultan la BD.
 *
 * Una consulta Eloquent en la vista se salta lo que el componente garantiza: la policy, el paso
 * de las personas por `PresentacionPersona` (colectivos protegidos) y la carga una sola vez por
 * petición; además, con `wire:model.live` se repite en cada repintado. Los datos llegan del
 * componente (computeds). La conducta (fechas de firma, persona elegida en el modal de UC) se
 * prueba en `PlanPageTest` (TF-PG-02) y `GestionUcTest` (TF-PG-03).
 *
 * @see docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase1-consultas-vistas.md
 */
class VistasPaginasGrandesSinEloquentTest extends TestCase
{
    private const VISTA_PLAN = 'Modules/Intervencion/resources/views/livewire/plan-page.blade.php';

    private const VISTA_HISTORIA = 'Modules/Intervencion/resources/views/livewire/ciudadano-page.blade.php';

    private const VISTA_FICHA = 'Modules/Ciudadania/resources/views/livewire/ficha-ciudadano-page.blade.php';

    /**
     * TF-PG-01 — La vista del plan no consulta `FirmaPlan`: las fechas de firma salen de `firmaVigente`.
     *
     * @return void
     */
    #[Test]
    public function la_vista_del_plan_lee_las_firmas_del_componente(): void
    {
        $vista = File::get(base_path(self::VISTA_PLAN));

        $this->assertStringNotContainsString('FirmaPlan::', $vista);
        $this->assertStringContainsString('$this->firmaVigente?->profesional_firmado_en', $vista);
        $this->assertStringContainsString('$this->firmaVigente?->ciudadano_firmado_en', $vista);
    }

    /**
     * TF-PG-03 — La vista de la Historia Social no usa `Ciudadano::`: la persona elegida en el
     * modal de UC sale de `ciudadanoSeleccionadoUc`.
     *
     * @return void
     */
    #[Test]
    public function la_vista_de_la_historia_no_consulta_ciudadanos(): void
    {
        $vista = File::get(base_path(self::VISTA_HISTORIA));

        $this->assertDoesNotMatchRegularExpression('/\bCiudadano::/', $vista);
        $this->assertStringContainsString('$this->ciudadanoSeleccionadoUc', $vista);
    }

    /**
     * TF-PG-01 y 03 (barrido) — Ninguna de las tres vistas llama a un modelo de forma estática.
     *
     * @return void
     */
    #[Test]
    public function ninguna_de_las_tres_vistas_consulta_modelos(): void
    {
        $infracciones = [];

        foreach ([self::VISTA_PLAN, self::VISTA_HISTORIA, self::VISTA_FICHA] as $vista) {
            foreach (explode("\n", File::get(base_path($vista))) as $n => $linea) {
                // `\Models\Algo::where(...)`, `FirmaPlan::find(...)`, `Ciudadano::query()`…
                if (preg_match('/\b[A-Z]\w*::(where\w*|find\w*|query|with\w*|first\w*|all|count|latest|oldest|pluck)\s*\(/', $linea)) {
                    $infracciones[] = $vista.':'.($n + 1).': '.trim($linea);
                }
            }
        }

        $this->assertSame([], $infracciones, "Consultas en la vista:\n".implode("\n", $infracciones));
    }
}
