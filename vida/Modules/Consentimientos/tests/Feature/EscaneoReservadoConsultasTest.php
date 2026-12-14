<?php

namespace Modules\Consentimientos\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Modules\Consentimientos\Enums\RolDocumentoConsentimiento;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use Modules\Documentos\Enums\EstadoDocumento;
use Modules\Documentos\Models\Documento;
use Modules\Documentos\Models\TipoDocumental;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-CON-57 — La restricción de los escaneos reservados no cuesta una consulta de consentimientos
 * por documento de la custodia, y sigue impidiendo lo que impedía (correcciones 11-14, tarea 9.1).
 */
class EscaneoReservadoConsultasTest extends TestCase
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

    /** TF-CON-57 — Veinte documentos sin consentimientos: consultas de consentimientos acotadas; el reservado, impedido. [negativo] */
    #[Test]
    public function tf_con_57_consultas_acotadas_y_reservado_impedido(): void
    {
        $tipo = TipoDocumental::query()->firstOrFail();
        $documentos = collect(range(1, 20))->map(fn () => Documento::create([
            'uuid' => (string) Str::uuid(),
            'tipo_documental_id' => $tipo->id,
            'estado' => EstadoDocumento::Vigente,
            'created_by' => $this->admin->id,
        ]));

        DB::flushQueryLog();
        DB::enableQueryLog();
        foreach ($documentos as $documento) {
            Gate::forUser($this->psicologaVallecas)->allows('view', $documento);
        }
        DB::disableQueryLog();

        $deConsentimientos = array_filter(DB::getQueryLog(), fn (array $q) => str_contains($q['query'], 'consentimiento'));
        $this->assertLessThanOrEqual(2, count($deConsentimientos), 'Una consulta de consentimientos por documento.');

        // Lo que impedía, impide: el escaneo de un reservado, a quien no ve la Historia Social
        $hoja = $this->generarHoja($this->tipoPsico, $this->hugo, [0 => $this->marta->id], ViaAlternativa::Art156);
        $consentimiento = $this->subirHoja($hoja, [$this->marta], soporte: $this->escaneo(), informado: ['fecha' => '2026-12-10', 'medio' => 'Burofax'])->sole();
        $escaneo = $consentimiento->documentos()->where('rol', RolDocumentoConsentimiento::Firmado)->sole()->documento;

        $this->assertTrue($consentimiento->reservado);
        $this->assertFalse(Gate::forUser($this->auxVallecas)->allows('view', $escaneo));
        $this->assertFalse(Gate::forUser($this->directoraVallecas)->allows('view', $escaneo));
        $this->assertTrue(Gate::forUser($this->psicologaVallecas)->allows('view', $escaneo));
    }
}
