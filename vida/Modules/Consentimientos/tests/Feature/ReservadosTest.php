<?php

namespace Modules\Consentimientos\Tests\Feature;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Services\GeneracionConsentimientoService;
use Modules\Consentimientos\Services\RegistroFirmaService;
use Modules\Consentimientos\Services\VerificadorConsentimiento;
use Modules\Consentimientos\Support\DatosFirma;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Consentimientos reservados en los servicios y la policy (TF-CON-38 a 40). La tarjeta, los pendientes
 * y el documento por URL llegan con la interfaz (paso 7).
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class ReservadosTest extends TestCase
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

    /** TF-CON-38 (policy) — El de la vía del art. 156 lo ve intervención; ni consulta_basica ni la dirección. [negativo] */
    #[Test]
    public function tf_con_38_quien_ve_un_reservado(): void
    {
        $hoja = $this->generarHoja($this->tipoPsico, $this->hugo, [0 => $this->marta->id], ViaAlternativa::Art156);
        $consentimiento = $this->subirHoja($hoja, [$this->marta], soporte: $this->escaneo(), informado: ['fecha' => '2026-12-10', 'medio' => 'Burofax'])->sole();

        $this->assertTrue($consentimiento->reservado);
        $this->assertTrue(Gate::forUser($this->psicologaVallecas)->allows('view', $consentimiento));
        $this->assertFalse(Gate::forUser($this->auxVallecas)->allows('view', $consentimiento));
        $this->assertFalse(Gate::forUser($this->directoraVallecas)->allows('view', $consentimiento));
        $this->assertFalse(Gate::forUser($this->directoraVallecas)->allows('anular', $consentimiento));
    }

    /** TF-CON-39 (descripción) — Quien no ve la HS lee un aviso que no nombra el tipo. [negativo] */
    #[Test]
    public function tf_con_39_descripcion_de_un_reservado(): void
    {
        $tipo = $this->tipoReservado();
        $verificador = app(VerificadorConsentimiento::class);

        $paraAux = $verificador->descripcion(['tipo_id' => $tipo->id], $this->auxVallecas, $this->nina);
        $this->assertSame(VerificadorConsentimiento::DESCRIPCION_RESERVADA, $paraAux);
        $this->assertStringNotContainsString($tipo->nombre, $paraAux);

        $this->assertStringContainsString($tipo->nombre, $verificador->descripcion(['tipo_id' => $tipo->id], $this->psicologaVallecas, $this->nina));
    }

    /** TF-CON-40 (servicio) — consulta_basica no ve tipos reservados ni los genera o registra. [negativo] */
    #[Test]
    public function tf_con_40_generar_reservados(): void
    {
        $tipo = $this->tipoReservado();
        $servicio = app(GeneracionConsentimientoService::class);

        $this->assertNotContains($tipo->id, $servicio->tiposDisponibles($this->auxVallecas, $this->ana)->pluck('id'));
        $this->assertContains($tipo->id, $servicio->tiposDisponibles($this->psicologaVallecas, $this->ana)->pluck('id'));

        $this->assertThrows(fn () => $this->generarHoja($tipo, $this->ana, usuario: $this->auxVallecas), AuthorizationException::class);
        $this->assertThrows(fn () => app(RegistroFirmaService::class)->registrarExistente($tipo, [$this->ana], $this->escaneo(), new DatosFirma(
            Carbon::parse('2026-12-01'), [DatosFirma::SIN_APARTADOS => true], [$this->ana->id],
        ), null, $this->auxVallecas), AuthorizationException::class);

        // Ni subir la hoja que generó otra persona
        $hoja = $this->generarHoja($tipo, $this->ana);
        $this->assertThrows(fn () => $this->subirHoja($hoja, [$this->ana], usuario: $this->auxVallecas), AuthorizationException::class);
    }

    private function tipoReservado(): TipoConsentimiento
    {
        return $this->tipoConsentimiento($this->ciamVallecas, 'atencion_vvg', 'Atención por violencia de género', [
            [['tipo' => 'siempre'], RolOtorgante::Persona, false],
        ], ['reservado' => true]);
    }
}
