<?php

namespace Modules\Consentimientos\Tests\Feature;

use App\Models\HistoriaSocial;
use App\Services\AmbitoUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-CON-48 y 49 — Consentimientos elige la historia de la persona con las piezas de `HistoriaSocial`
 * (correcciones 11-14, tarea 2). La policy mira la vigente y `AccesoHistoriaPersona` cae a la última
 * cerrada: es a propósito (DS-2026-12-14-05).
 */
class HistoriaVigenteTest extends TestCase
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

    /** TF-CON-48 — Con una cerrada reciente y otra en seguimiento, las dos reglas eligen la vigente; sin vigente, solo la de los reservados cae a la última. [negativo] */
    #[Test]
    public function tf_con_48_la_misma_historia_con_una_vigente(): void
    {
        $vigente = HistoriaSocial::where('ciudadano_id', $this->elena->id)->sole();
        $vigente->update(['estado' => 'en_seguimiento']);
        $cerrada = HistoriaSocial::create([
            'ciudadano_id' => $this->elena->id, 'unidad_organizativa_id' => $this->uoCssNorte->id, 'estado' => 'cerrada',
        ]);
        $this->assertTrue($cerrada->created_at->greaterThanOrEqualTo($vigente->created_at));

        $this->assertSame($vigente->id, HistoriaSocial::masSignificativaDe($this->elena->id)?->id);
        $this->assertSame($vigente->id, app(AmbitoUsuario::class)->historiaPrincipalDe($this->elena->id)?->id);

        $vigente->cerrar();
        $this->assertSame($cerrada->id, HistoriaSocial::masSignificativaDe($this->elena->id)?->id, 'Sin vigente, la última.');
        $this->assertNull(app(AmbitoUsuario::class)->historiaPrincipalDe($this->elena->id), 'El ámbito solo cuenta la vigente (DS-2026-12-14-05).');
    }

    /** TF-CON-49 — `vigente()` deja fuera la cerrada, y el mantenimiento y la policy dan el mismo resultado para la misma historia. [negativo] */
    #[Test]
    public function tf_con_49_vigente_y_mantenimiento(): void
    {
        $historia = HistoriaSocial::where('ciudadano_id', $this->elena->id)->sole();
        $historia->update(['estado' => 'en_seguimiento']);
        $this->assertSame([$historia->id], HistoriaSocial::query()->deCiudadanoSinAmbito($this->elena->id)->vigente()->pluck('id')->all());

        Carbon::setTestNow('2026-12-15 10:00:00');
        $this->tipoDatos->update(['vigencia_hasta_cierre_hs' => true]);
        $consentimiento = $this->otorgado($this->tipoDatos, $this->elena, [$this->elena])->sole();

        $this->artisan('consentimientos:mantenimiento')->assertSuccessful();
        $this->assertSame(EstadoConsentimiento::Otorgado, $consentimiento->fresh()?->estado);
        $this->assertNotNull(app(AmbitoUsuario::class)->historiaPrincipalDe($this->elena->id));

        $historia->cerrar();
        $this->assertSame([], HistoriaSocial::query()->deCiudadanoSinAmbito($this->elena->id)->vigente()->pluck('id')->all());

        $this->artisan('consentimientos:mantenimiento')->assertSuccessful();
        $this->assertSame(EstadoConsentimiento::Caducado, $consentimiento->fresh()->estado);
        $this->assertNull(app(AmbitoUsuario::class)->historiaPrincipalDe($this->elena->id));
    }
}
