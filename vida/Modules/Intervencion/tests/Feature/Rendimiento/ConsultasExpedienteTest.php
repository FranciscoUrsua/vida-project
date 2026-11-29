<?php

namespace Modules\Intervencion\Tests\Feature\Rendimiento;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Número de consultas de la Historia Social y de un plan (paso 6.5 de la fase 6 de low hanging
 * fruit): mide la carga completa de cada página con `DB::listen` y fija un techo para que una
 * regresión (una consulta dentro de un bucle) se note. Con `VIDA_INFORME_CONSULTAS=1` imprime el
 * recuento y las consultas repetidas.
 */
class ConsultasExpedienteTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    /** Techo de consultas de la Historia Social (48 medidas el 29 nov 2026, con margen). */
    private const TECHO_HISTORIA = 60;

    /** Techo de consultas de un plan (75 medidas el 29 nov 2026, con margen). */
    private const TECHO_PLAN = 90;

    /**
     * Escenario del circuito: Ana con historia y PISO en el CSS Norte, con dos objetivos.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
    }

    /** La Historia Social de Ana carga sin pasar del techo de consultas. */
    #[Test]
    public function historia_social_dentro_del_techo(): void
    {
        $total = $this->medir(route('intervencion.ciudadano.show', $this->historiaAna), 'Historia Social');

        $this->assertLessThanOrEqual(self::TECHO_HISTORIA, $total);
    }

    /** El PISO de Ana carga sin pasar del techo de consultas. */
    #[Test]
    public function plan_dentro_del_techo(): void
    {
        $total = $this->medir(route('intervencion.plan.show', $this->pisoAna), 'Plan');

        $this->assertLessThanOrEqual(self::TECHO_PLAN, $total);
    }

    /**
     * Carga la página como la TS de referencia y cuenta sus consultas.
     *
     * @param string $url
     * @param string $etiqueta Nombre de la página en el informe.
     *
     * @return int Consultas ejecutadas.
     */
    private function medir(string $url, string $etiqueta): int
    {
        $this->actingAs($this->tsNorte);
        // Una primera carga calienta cachés de permisos y configuración, como en uso real
        $this->get($url)->assertOk();

        /** @var list<string> $consultas */
        $consultas = [];
        DB::listen(function (QueryExecuted $consulta) use (&$consultas): void {
            $consultas[] = $consulta->sql;
        });

        $this->get($url)->assertOk();

        if (getenv('VIDA_INFORME_CONSULTAS')) {
            $repetidas = array_filter(array_count_values($consultas), fn (int $veces): bool => $veces > 1);
            arsort($repetidas);
            fwrite(STDERR, "\n{$etiqueta}: ".count($consultas)." consultas\n");
            foreach (array_slice($repetidas, 0, 15, true) as $sql => $veces) {
                fwrite(STDERR, "  {$veces}× ".substr($sql, 0, 220)."\n");
            }
        }

        return count($consultas);
    }
}
