<?php

namespace Modules\Centro\Tests\Feature\TipoCentro;

use App\Enums\AccionAuditEnum;
use App\Filament\Resources\CentroResource\Pages\EditCentro;
use App\Filament\Resources\TipoCentroResource\Pages\EditTipoCentro;
use App\Models\Audit;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Centro\Models\CierreCalendario;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Centro\Services\TipoCentro\CierreCalendarioService;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Anular un cierre de calendario futuro (TF-LHF-34; fase 4 de low hanging fruit,
 * decisión 0.8 bis): no se borra, queda con fecha y autor, se audita y deja de aplicarse.
 * Los de hoy o pasados no se anulan.
 */
class AnularCierreTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    /**
     * Escenario de Tipo de Centro (hoy, lunes 2 de noviembre de 2026).
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
    }

    /**
     * Cierre de un día del CSS Norte, registrado por su directora.
     *
     * @param string $fecha
     * @param string $motivo
     *
     * @return CierreCalendario
     */
    private function cierreDelNorte(string $fecha, string $motivo): CierreCalendario
    {
        return app(CierreCalendarioService::class)->crear($this->cssNorte, [
            'fecha_desde' => $fecha, 'fecha_hasta' => $fecha, 'tipo' => 'cierre', 'motivo' => $motivo,
        ], $this->directoraNorte)['cierre'];
    }

    /** TF-LHF-34 — Se anula un cierre de mañana y queda auditado; uno de hoy o pasado no ofrece la acción. [negativo] */
    #[Test]
    public function tf_lhf_34_anular_cierre_futuro(): void
    {
        $config = app(ConfiguracionEfectivaCentro::class);
        $manana = $this->cierreDelNorte('2026-11-03', 'Formación del equipo');
        $this->assertFalse($config->dia($this->cssNorte, Carbon::parse('2026-11-03'))->abierto);

        Livewire::actingAs($this->directoraNorte)
            ->test(EditCentro::class, ['record' => $this->cssNorte->getRouteKey()])
            ->assertActionVisible('anularCierre')
            ->callAction('anularCierre', data: ['cierre_id' => $manana->id])
            ->assertHasNoActionErrors();

        $manana->refresh();
        $this->assertNotNull($manana->anulado_en);
        $this->assertSame($this->directoraNorte->id, $manana->anulado_por_id);
        // No se borra y deja de aplicarse: el centro abre mañana con su horario
        $this->assertTrue(CierreCalendario::whereKey($manana->id)->exists());
        $this->assertTrue($config->dia($this->cssNorte, Carbon::parse('2026-11-03'))->abierto);

        $auditoria = Audit::where('auditable_type', CierreCalendario::class)->where('auditable_id', $manana->id)
            ->where('accion', AccionAuditEnum::Editar->value)->sole();
        $this->assertSame($this->directoraNorte->id, $auditoria->user_id);
        $this->assertSame('Anuló el cierre de calendario del 03/11/2026', $auditoria->contexto['resumen'] ?? null);

        // Un cierre de hoy y otro pasado: no hay nada que anular y la acción no aparece
        $hoy = $this->cierreDelNorte('2026-11-02', 'Avería');
        $pasado = $this->cierreDelNorte('2026-10-30', 'Puente');

        Livewire::actingAs($this->directoraNorte)
            ->test(EditCentro::class, ['record' => $this->cssNorte->getRouteKey()])
            ->assertActionHidden('anularCierre');

        foreach ([$hoy, $pasado, $manana] as $cierre) {
            try {
                app(CierreCalendarioService::class)->anular($cierre, $this->directoraNorte);
                $this->fail("El cierre {$cierre->motivo} no debería poder anularse");
            } catch (DomainException) {
                // esperado: de hoy, pasado o ya anulado
            }
        }
        $this->assertNull($hoy->fresh()->anulado_en);
        $this->assertNull($pasado->fresh()->anulado_en);

        // Quien no gestiona el calendario del centro no lo anula
        $otro = $this->cierreDelNorte('2026-12-24', 'Nochebuena');
        $this->expectException(AuthorizationException::class);
        app(CierreCalendarioService::class)->anular($otro, $this->directoraSur);
    }

    /** Los cierres comunes del tipo se anulan desde el tipo, por el administrador. */
    #[Test]
    public function anular_cierre_del_tipo(): void
    {
        $cierre = app(CierreCalendarioService::class)->crear($this->tipoCss, [
            'fecha_desde' => '2026-12-24', 'fecha_hasta' => '2026-12-24', 'tipo' => 'cierre', 'motivo' => 'Nochebuena',
        ], $this->admin)['cierre'];

        Livewire::actingAs($this->admin)
            ->test(EditTipoCentro::class, ['record' => $this->tipoCss->getRouteKey()])
            ->callAction('anularCierre', data: ['cierre_id' => $cierre->id])
            ->assertHasNoActionErrors();

        $this->assertNotNull($cierre->fresh()->anulado_en);
        $this->assertTrue(app(ConfiguracionEfectivaCentro::class)->dia($this->cssNorte, Carbon::parse('2026-12-24'))->abierto);
    }
}
