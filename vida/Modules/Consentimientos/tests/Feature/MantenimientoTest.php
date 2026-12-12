<?php

namespace Modules\Consentimientos\Tests\Feature;

use App\Models\HistoriaSocial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Tarea diaria de caducidades (TF-CON-41).
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class MantenimientoTest extends TestCase
{
    use ConsentimientosTestSetup;
    use RefreshDatabase;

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

    /** TF-CON-41 — Caduca pendientes vencidos, vigencias pasadas y cierres de HS; no el cambio de edad; idempotente. */
    #[Test]
    public function tf_con_41_mantenimiento(): void
    {
        // Pendientes de TF-CON-24, sin subir (pendiente_hasta = 2027-01-14)
        $pendientes = $this->generarHoja($this->tipoActividades, [$this->lucas, $this->sara], [0 => $this->ana->id])->consentimientos;
        // Uno pendiente que vence más tarde
        Carbon::setTestNow('2027-01-10 10:00:00');
        $reciente = $this->generarHoja($this->tipoImagen, $this->ana)->consentimientos->sole();
        Carbon::setTestNow('2026-12-15 10:00:00');

        // Otorgado con un mes de vigencia
        $this->tipoImagen->update(['vigencia_meses' => 1]);
        $conVigencia = $this->otorgado($this->tipoImagen, $this->marta, [$this->marta], '2026-12-01')->sole();
        $this->assertSame('2027-01-01', $conVigencia->vigente_hasta?->toDateString());

        // Hasta el cierre de la HS
        $this->tipoDatos->update(['vigencia_hasta_cierre_hs' => true]);
        $hastaCierre = $this->otorgado($this->tipoDatos, $this->elena, [$this->elena])->sole();
        $abierta = $this->otorgado($this->tipoDatos, $this->ana, [$this->ana])->sole();

        // Caso de edad de TF-CON-35: lo calcula la verificación, no el mantenimiento
        $edad = $this->otorgado($this->tipoPsico, $this->sara, [$this->ana, $this->pedro], '2026-12-01')->sole();

        HistoriaSocial::where('ciudadano_id', $this->elena->id)->sole()->cerrar();

        Carbon::setTestNow('2027-01-15 10:00:00');
        $this->artisan('consentimientos:mantenimiento')->assertSuccessful();

        foreach ($pendientes as $pendiente) {
            $this->assertSame(EstadoConsentimiento::Caducado, $pendiente->fresh()->estado);
        }
        $this->assertSame(EstadoConsentimiento::PendienteFirma, $reciente->fresh()->estado);
        $this->assertSame(EstadoConsentimiento::Caducado, $conVigencia->fresh()->estado);
        $this->assertSame(EstadoConsentimiento::Caducado, $hastaCierre->fresh()->estado);
        $this->assertSame('2027-01-15', $hastaCierre->fresh()->vigente_hasta?->toDateString());
        $this->assertSame(EstadoConsentimiento::Otorgado, $abierta->fresh()->estado);
        $this->assertSame(EstadoConsentimiento::Otorgado, $edad->fresh()->estado);

        $antes = Consentimiento::orderBy('id')->get(['id', 'estado', 'vigente_hasta', 'updated_at'])->toArray();
        Carbon::setTestNow('2027-01-15 18:00:00');
        $this->artisan('consentimientos:mantenimiento')->assertSuccessful();
        $this->assertSame($antes, Consentimiento::orderBy('id')->get(['id', 'estado', 'vigente_hasta', 'updated_at'])->toArray());
    }
}
