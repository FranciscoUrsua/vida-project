<?php

namespace Modules\Ciudadania\Tests\Feature\Bloqueantes;

use App\Models\Ciudadano;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Ciudadania\Models\ProteccionCiudadano;
use Modules\Ciudadania\Services\ProteccionCiudadanoService;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Confirmación única de las propuestas de protección especial (Consentimientos y plan). */
class MarcarSiPropuestaTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
    }

    private function candidata(): ?Ciudadano
    {
        $persona = Ciudadano::sinAmbito()->findOrFail($this->ana->id);

        return Gate::forUser($this->tsNorte)->allows('marcarProtegida', $persona) ? $persona : null;
    }

    /** TF-CPE-07 — Marca a la candidata una vez, con el motivo, y la comprueba después de bloquearla. */
    #[Test]
    public function tf_cpe_07_marca_a_la_candidata(): void
    {
        $bloqueada = $bloqueadaAlComprobar = false;
        DB::listen(function ($consulta) use (&$bloqueada): void {
            $bloqueada = $bloqueada || (str_contains($consulta->sql, 'for update') && in_array($this->ana->id, $consulta->bindings, true));
        });

        $persona = app(ProteccionCiudadanoService::class)->marcarSiPropuesta($this->ana->id, $this->tsNorte, 'Riesgo', function () use (&$bloqueada, &$bloqueadaAlComprobar): ?Ciudadano {
            $bloqueadaAlComprobar = $bloqueada;

            return $this->candidata();
        });

        $this->assertTrue($bloqueadaAlComprobar);
        $this->assertSame($this->ana->id, $persona?->id);
        $this->assertTrue($this->ana->fresh()->colectivo_extra_protegido);
        $this->assertSame('Riesgo', ProteccionCiudadano::sole()->motivo);
    }

    /** TF-CPE-08 — Si no es candidata, es otra persona o ya estaba protegida, no marca nada. [negativo] */
    #[Test]
    public function tf_cpe_08_sin_candidata_no_marca(): void
    {
        $servicio = app(ProteccionCiudadanoService::class);

        $this->assertNull($servicio->marcarSiPropuesta($this->ana->id, $this->tsNorte, 'Riesgo', fn (): ?Ciudadano => null));
        $this->assertNull($servicio->marcarSiPropuesta($this->ana->id + 1000, $this->tsNorte, 'Riesgo', $this->candidata(...)));
        $this->assertFalse($this->ana->fresh()->colectivo_extra_protegido);

        $servicio->marcar($this->candidata(), $this->tsNorte, 'Marcada antes');
        $this->assertNull($servicio->marcarSiPropuesta($this->ana->id, $this->tsNorte, 'Riesgo', $this->candidata(...)));
        $this->assertSame('Marcada antes', ProteccionCiudadano::sole()->motivo);
    }
}
