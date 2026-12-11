<?php

namespace Modules\Encuestas\Tests\Feature;

use App\Models\Audit;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Encuestas\Enums\CanalEncuesta;
use Modules\Encuestas\Enums\EstadoFolio;
use Modules\Encuestas\Enums\QuienResponde;
use Modules\Encuestas\Models\EncuestaFolio;
use Modules\Encuestas\Services\FolioService;
use Modules\Encuestas\Services\GestionRecogidaService;
use Modules\Encuestas\Services\GrabacionService;
use Modules\Encuestas\Services\ImpresionService;
use Modules\Encuestas\Support\DatosGrabacion;
use Modules\Encuestas\Tests\Concerns\EncuestasTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Encuestas de satisfacción, grupo E (gestión de la recogida), en los servicios.
 *
 * @see docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md grupo E (TF-ENC, aquí TF-ESA: DS-2026-12-10-01)
 */
class GestionRecogidaTest extends TestCase
{
    use EncuestasTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEncuestas();
    }

    /** TF-ESA-22 — Resumen por mes y detalle por profesional, sin leer las respuestas. */
    #[Test]
    public function tf_esa_22_resumen(): void
    {
        $grabacion = app(GrabacionService::class);

        // Noviembre: 20 hojas impresas, 12 grabadas y 2 anuladas
        Carbon::setTestNow('2026-11-10 10:00');
        app(ImpresionService::class)->imprimir($this->ciamVallecas, 20, null, null, $this->auxVallecas);
        $folios = EncuestaFolio::orderBy('id')->pluck('codigo');
        foreach ($folios->slice(0, 12) as $codigo) {
            $grabacion->grabar($this->ciamVallecas, $this->papel($codigo), $this->auxVallecas);
        }
        foreach ($folios->slice(12, 2) as $codigo) {
            app(FolioService::class)->anular(EncuestaFolio::where('codigo', $codigo)->sole(), 'Hoja estropeada', $this->directoraVallecas);
        }

        // Diciembre: 3 hojas de noviembre grabadas y 5 entrevistas
        Carbon::setTestNow('2026-12-15 10:42');
        foreach ($folios->slice(14, 3) as $codigo) {
            $grabacion->grabar($this->ciamVallecas, $this->papel($codigo), $this->psicologaVallecas);
        }
        for ($i = 0; $i < 5; $i++) {
            $grabacion->grabar($this->ciamVallecas, new DatosGrabacion(CanalEncuesta::Entrevista, QuienResponde::PersonaAtendida, respuestas: $this->respuestasCompletas(['global' => 7])), $this->psicologaVallecas);
        }

        $servicio = app(GestionRecogidaService::class);
        DB::enableQueryLog();
        $resumen = $servicio->resumenMensual($this->ciamVallecas, CarbonImmutable::parse('2026-11-01'), CarbonImmutable::parse('2026-12-31'), $this->directoraVallecas);
        $diciembre = $servicio->porProfesional($this->ciamVallecas, CarbonImmutable::parse('2026-12-01'), $this->directoraVallecas);
        $noviembre = $servicio->porProfesional($this->ciamVallecas, CarbonImmutable::parse('2026-11-01'), $this->directoraVallecas);
        $consultas = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        $this->assertSame([
            ['periodo' => '2026-11-01', 'impresos' => 20, 'grabados' => 12, 'pendientes' => 3, 'anulados' => 2, 'por_canal' => ['autorrelleno' => 0, 'papel' => 12, 'entrevista' => 0]],
            ['periodo' => '2026-12-01', 'impresos' => 0, 'grabados' => 3, 'pendientes' => 0, 'anulados' => 0, 'por_canal' => ['autorrelleno' => 0, 'papel' => 3, 'entrevista' => 5]],
        ], $resumen->all());

        // Diciembre: solo la psicóloga, que grabó y no imprimió
        $this->assertCount(1, $diciembre);
        $this->assertTrue($diciembre[0]['usuario']->is($this->psicologaVallecas));
        $this->assertSame(0, $diciembre[0]['hojas_impresas']);
        $this->assertSame(['autorrelleno' => 0, 'papel' => 3, 'entrevista' => 5], $diciembre[0]['por_canal']);
        // Noviembre: la auxiliar imprimió 20 y grabó 12
        $this->assertCount(1, $noviembre);
        $this->assertTrue($noviembre[0]['usuario']->is($this->auxVallecas));
        $this->assertSame(20, $noviembre[0]['hojas_impresas']);
        $this->assertSame(['autorrelleno' => 0, 'papel' => 12, 'entrevista' => 0], $noviembre[0]['por_canal']);

        // Los recuentos no leen las respuestas
        $this->assertNotEmpty($consultas);
        $this->assertFalse($consultas->contains(fn (string $sql) => str_contains($sql, 'encuesta_respuesta')), $consultas->implode("\n"));

        // La UO superior lo ve en lectura; otro centro, no [negativo]
        $this->assertCount(2, $servicio->resumenMensual($this->ciamVallecas, CarbonImmutable::parse('2026-11-01'), CarbonImmutable::parse('2026-12-31'), $this->coordIgualdad));
        $this->expectException(AuthorizationException::class);
        $servicio->resumenMensual($this->ciamVallecas, CarbonImmutable::parse('2026-11-01'), CarbonImmutable::parse('2026-12-31'), $this->directoraUsera);
    }

    /** TF-ESA-23 — Anular un folio pendiente con motivo; sin motivo, grabado o por quien no supervisa: rechazado [negativo]. */
    #[Test]
    public function tf_esa_23_anular_folio(): void
    {
        app(ImpresionService::class)->imprimir($this->ciamVallecas, 3, null, null, $this->auxVallecas);
        [$folio, $grabado, $otro] = EncuestaFolio::orderBy('id')->get()->all();
        app(GrabacionService::class)->grabar($this->ciamVallecas, $this->papel($grabado->codigo), $this->auxVallecas);
        $servicio = app(FolioService::class);

        $servicio->anular($folio, '  Hoja perdida en la sala de espera ', $this->directoraVallecas);

        $folio->refresh();
        $this->assertSame(EstadoFolio::Anulado, $folio->estado);
        $this->assertSame('Hoja perdida en la sala de espera', $folio->motivo_anulacion);
        $this->assertSame($this->directoraVallecas->id, $folio->anulado_por_id);
        $registro = Audit::query()->where('auditable_type', EncuestaFolio::class)->where('auditable_id', $folio->id)->sole();
        $this->assertSame($this->directoraVallecas->id, $registro->user_id);
        $this->assertSame('anular_folio_encuesta', $registro->contexto['evento']);
        $this->assertSame('Hoja perdida en la sala de espera', $registro->contexto['motivo']);

        // [negativo] Sin motivo, ya anulado o grabado
        foreach ([[$otro, '   '], [$folio, 'Otra vez'], [$grabado->fresh(), 'Grabado']] as [$objetivo, $motivo]) {
            try {
                $servicio->anular($objetivo, $motivo, $this->directoraVallecas);
                $this->fail('La anulación debe rechazarse.');
            } catch (DomainException) {
                // Esperado
            }
        }
        $this->assertSame(EstadoFolio::Pendiente, $otro->fresh()->estado);
        $this->assertSame(EstadoFolio::Grabado, $grabado->fresh()->estado);

        // [negativo] Quien graba, la UO superior y la directora de otro centro no anulan
        foreach ([$this->auxVallecas, $this->coordIgualdad, $this->directoraUsera] as $usuario) {
            try {
                $servicio->anular($otro, 'Motivo', $usuario);
                $this->fail("{$usuario->email} no debe poder anular.");
            } catch (AuthorizationException) {
                // Esperado
            }
        }
        $this->assertSame(EstadoFolio::Pendiente, $otro->fresh()->estado);

        // adm_sistema, sí
        $servicio->anular($otro, 'Lote mal impreso', $this->admin);
        $this->assertSame(EstadoFolio::Anulado, $otro->fresh()->estado);
    }

    private function papel(string $folio): DatosGrabacion
    {
        return new DatosGrabacion(CanalEncuesta::Papel, QuienResponde::PersonaAtendida, $folio, respuestas: $this->respuestasCompletas());
    }
}
