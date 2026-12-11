<?php

namespace Modules\Consentimientos\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Lo que el modelo de consentimiento impide a cualquiera (paso 3.3): ciclo de vida, inmutabilidad
 * tras la revisión, reservados y vigencia en una fecha.
 */
class ModeloConsentimientoTest extends TestCase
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

    /** Nace pendiente y sigue las transiciones del ciclo de vida (RN-05). [negativo] */
    #[Test]
    public function ciclo_de_vida(): void
    {
        $this->assertThrows(fn () => Consentimiento::create([
            'tipo_consentimiento_id' => $this->tipoImagen->id, 'titular_id' => $this->lucas->id,
            'estado' => EstadoConsentimiento::Otorgado, 'creado_por' => $this->admin->id,
        ]), LogicException::class);

        $consentimiento = $this->consentimientoPendiente($this->tipoImagen, $this->lucas);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $consentimiento->uuid);
        $this->assertThrows(fn () => $consentimiento->update(['estado' => EstadoConsentimiento::Otorgado]), LogicException::class);

        $this->revisar($consentimiento);
        $this->assertSame(EstadoConsentimiento::Otorgado, $consentimiento->fresh()->estado);
        $this->assertThrows(fn () => $consentimiento->fresh()->update(['estado' => EstadoConsentimiento::PendienteRevision]), LogicException::class);

        $consentimiento->fresh()->update(['estado' => EstadoConsentimiento::Anulado, 'anulado_at' => now(), 'anulado_por' => $this->admin->id, 'motivo_anulacion' => 'Registrado en la persona equivocada']);
        $this->assertThrows(fn () => $consentimiento->fresh()->update(['estado' => EstadoConsentimiento::Otorgado]), LogicException::class);
        $this->assertThrows(fn () => $consentimiento->fresh()->delete(), LogicException::class);
    }

    /** Revisado, no se edita ni lo registrado de su hoja: se revoca o se anula (principio 4.2). [negativo] */
    #[Test]
    public function revisado_no_se_edita(): void
    {
        $consentimiento = $this->consentimientoPendiente($this->tipoImagen, $this->lucas);
        $otorgante = $consentimiento->otorgantes()->create(['rol_otorgante' => RolOtorgante::TitularPatriaPotestad, 'ciudadano_id' => $this->ana->id]);
        $this->revisar($consentimiento);
        $consentimiento = $consentimiento->fresh();

        $this->assertThrows(fn () => $consentimiento->fresh()->update(['fecha_firma' => '2026-12-01']), LogicException::class);
        $this->assertThrows(fn () => $consentimiento->fresh()->update(['titular_id' => $this->sara->id]), LogicException::class);
        $this->assertThrows(fn () => $otorgante->fresh()->update(['firmo' => false]), LogicException::class);
        $this->assertThrows(fn () => $consentimiento->otorgantes()->create(['rol_otorgante' => RolOtorgante::Persona, 'ciudadano_id' => $this->lucas->id]), LogicException::class);
        $this->assertThrows(fn () => $consentimiento->resultados()->create(['otorgado' => false]), LogicException::class);
        $this->assertThrows(fn () => $otorgante->fresh()->delete(), LogicException::class);

        $consentimiento->fresh()->update(['estado' => EstadoConsentimiento::Revocado, 'revocado_at' => now(), 'revocado_por' => $this->admin->id, 'motivo_revocacion' => 'Lo pide la madre']);
        $this->assertSame('Lo pide la madre', $consentimiento->fresh()->motivo_revocacion);
        $this->assertNotSame('Lo pide la madre', DB::table('consentimientos')->where('id', $consentimiento->id)->value('motivo_revocacion'));
    }

    /** Reservado si lo es el tipo o si va por la vía del art. 156, y no deja de serlo (RN-13). [negativo] */
    #[Test]
    public function reservados(): void
    {
        $this->assertFalse($this->consentimientoPendiente($this->tipoPsico, $this->lucas)->reservado);
        $art156 = $this->consentimientoPendiente($this->tipoPsico, $this->hugo, ViaAlternativa::Art156);
        $this->assertTrue($art156->reservado);
        $this->assertFalse($this->consentimientoPendiente($this->tipoActividades, $this->lucas, ViaAlternativa::ImposibilidadComunicacion)->reservado);

        $this->tipoDatos->update(['reservado' => true]);
        $this->assertTrue($this->consentimientoPendiente($this->tipoDatos->fresh(), $this->lucas)->reservado);

        $this->assertThrows(fn () => $art156->update(['reservado' => false]), LogicException::class);
    }

    /** Vigentes en una fecha: la revocación vale desde su día, nunca hacia atrás (RN-08). */
    #[Test]
    public function vigentes_en_una_fecha(): void
    {
        $consentimiento = $this->consentimientoPendiente($this->tipoImagen, $this->lucas);
        $this->revisar($consentimiento, '2026-12-01');
        $vigente = fn (string $dia) => Consentimiento::deTipo($this->tipoImagen)->vigentesEn(Carbon::parse($dia))->whereKey($consentimiento->id)->exists();

        $this->assertFalse($vigente('2026-11-30'));
        $this->assertTrue($vigente('2026-12-01'));
        $this->assertTrue($vigente('2026-12-15'));

        $consentimiento->fresh()->update(['estado' => EstadoConsentimiento::Revocado, 'revocado_at' => '2026-12-10 12:00', 'revocado_por' => $this->admin->id]);
        $this->assertTrue($vigente('2026-12-09'));
        $this->assertFalse($vigente('2026-12-10'));
        $this->assertFalse($vigente('2026-12-15'));

        $anulado = $this->consentimientoPendiente($this->tipoImagen, $this->sara);
        $this->revisar($anulado, '2026-12-01');
        $anulado->fresh()->update(['estado' => EstadoConsentimiento::Anulado, 'anulado_at' => now(), 'anulado_por' => $this->admin->id]);
        $this->assertFalse(Consentimiento::vigentesEn(Carbon::parse('2026-12-05'))->whereKey($anulado->id)->exists());
    }

    /** Lo que hará RegistroFirmaService::revisar(): pasar por la revisión a otorgado. */
    private function revisar(Consentimiento $consentimiento, string $desde = '2026-12-15'): void
    {
        $consentimiento->update(['estado' => EstadoConsentimiento::PendienteRevision, 'fecha_firma' => $desde]);
        $consentimiento->update(['estado' => EstadoConsentimiento::Otorgado, 'vigente_desde' => $desde, 'revisado_por' => $this->admin->id, 'revisado_at' => now()]);
    }
}
