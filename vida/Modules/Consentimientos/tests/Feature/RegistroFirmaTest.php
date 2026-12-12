<?php

namespace Modules\Consentimientos\Tests\Feature;

use App\Models\Ciudadano;
use App\Support\FolioGenerator;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\RolDocumentoConsentimiento;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\ResultadoApartado;
use Modules\Consentimientos\Services\RegistroFirmaService;
use Modules\Consentimientos\Services\VerificadorConsentimiento;
use Modules\Consentimientos\Support\DatosFirma;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use Modules\Documentos\Models\Documento;
use Modules\Requisitos\Enums\EstadoVerificacion;
use Modules\Requisitos\Support\ResultadoRequisito;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * Subir el firmado, revisar y registrar uno existente (TF-CON-26 a 29).
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class RegistroFirmaTest extends TestCase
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

    /** TF-CON-26 — Subir firmado: custodia, resultados por apartado, pendiente de revisión. */
    #[Test]
    public function tf_con_26_subir_firmado(): void
    {
        $hoja = $this->generarHoja($this->tipoImagen, $this->lucas, [0 => $this->ana->id]);
        $tecleado = strtolower($hoja->codigoHoja);

        [$registro] = $this->subirHoja($tecleado, [$this->ana], ['uso_interno' => true, 'publicacion' => false])->all();

        $registro = $registro->fresh();
        $this->assertSame(EstadoConsentimiento::PendienteRevision, $registro->estado);
        $this->assertSame('2026-12-15', $registro->fecha_firma?->toDateString());
        $this->assertTrue($registro->otorgantes->first()?->firmo);
        $this->assertSame(
            ['publicacion' => false, 'uso_interno' => true],
            $registro->resultados->load('apartado')->mapWithKeys(fn ($r) => [$r->apartado?->codigo => $r->otorgado])->sortKeys()->all(),
        );

        $documento = Documento::findOrFail($registro->documentos->sole()->documento_id);
        $this->assertSame(RolDocumentoConsentimiento::Firmado, $registro->documentos->sole()->rol);
        $this->assertSame($this->tipoImagen->tipo_documental_id, $documento->tipo_documental_id);
        $this->assertSame([$this->lucas->id], $documento->vinculos()->pluck('vinculable_id')->all());

        $this->assertSame(EstadoVerificacion::NoCumple, $this->verificar($this->lucas)->estado);

        // Hermanos: un documento vinculado a los dos
        $hermanos = $this->generarHoja($this->tipoActividades, [$this->lucas, $this->sara], [0 => $this->pedro->id]);
        $registros = $this->subirHoja($hermanos, [$this->pedro]);
        $this->assertCount(1, $registros->map(fn (Consentimiento $c) => $c->documentos()->sole()->documento_id)->unique());
        $this->assertEqualsCanonicalizing(
            [$this->lucas->id, $this->sara->id],
            Documento::findOrFail($registros->first()?->documentos()->sole()->documento_id)->vinculos()->pluck('vinculable_id')->all(),
        );
    }

    /** TF-CON-27 — Revisar la hoja: otorgado o denegado; consulta_basica no revisa. [negativo] */
    #[Test]
    public function tf_con_27_revisar(): void
    {
        $hoja = $this->generarHoja($this->tipoActividades, [$this->lucas, $this->sara], [0 => $this->ana->id], usuario: $this->auxVallecas);
        $registros = $this->subirHoja($hoja, [$this->ana], fecha: '2026-12-15', usuario: $this->auxVallecas);

        $this->assertThrows(fn () => app(RegistroFirmaService::class)->revisar($registros->first(), $this->auxVallecas), AuthorizationException::class);

        app(RegistroFirmaService::class)->revisar($registros->first(), $this->psicologaVallecas);
        foreach ($registros as $registro) {
            $registro = $registro->fresh();
            $this->assertSame(EstadoConsentimiento::Otorgado, $registro->estado);
            $this->assertSame('2026-12-15', $registro->vigente_desde?->toDateString());
            $this->assertSame($this->psicologaVallecas->id, $registro->revisado_por);
        }

        $no = $this->generarHoja($this->tipoImagen, $this->ana);
        $denegado = $this->subirHoja($no, [$this->ana], $this->todoOtorgado($this->tipoImagen, false))->sole();
        app(RegistroFirmaService::class)->revisar($denegado, $this->psicologaVallecas);
        $this->assertSame(EstadoConsentimiento::Denegado, $denegado->fresh()->estado);
        $this->assertNull($denegado->fresh()->vigente_desde);
    }

    /** TF-CON-28 — Validaciones de la subida. [negativo] */
    #[Test]
    public function tf_con_28_validaciones_de_la_subida(): void
    {
        $hoja = $this->generarHoja($this->tipoImagen, $this->lucas, [0 => $this->ana->id]);
        $todo = $this->todoOtorgado($this->tipoImagen);

        $this->assertThrows(fn () => $this->subirHoja($hoja, [$this->ana], fecha: '2026-12-16'), DomainException::class, 'La fecha de firma no puede ser futura.');
        $this->assertThrows(fn () => $this->subirHoja($hoja, [$this->ana], fecha: '2026-12-14'), DomainException::class, 'La fecha de firma no puede ser anterior a la generación de la hoja.');
        $this->assertThrows(fn () => $this->subirHoja($hoja, [$this->pedro]), DomainException::class, 'Ha firmado alguien que no es ninguno de los otorgantes previstos en la hoja.');
        $this->assertThrows(fn () => $this->subirHoja($hoja, [$this->ana], ['uso_interno' => true]), DomainException::class);
        $this->assertThrows(fn () => $this->subir(FolioGenerator::nuevo(), [$this->ana], $todo), DomainException::class, 'No hay ninguna hoja con ese código.');
        $this->assertThrows(fn () => $this->subir('ABCD-EFGH', [$this->ana], $todo), DomainException::class, 'El código de hoja no es válido.');

        $registro = Consentimiento::sole();
        $this->assertSame(EstadoConsentimiento::PendienteFirma, $registro->estado);
        $this->assertTrue($registro->documentos()->doesntExist());
        $this->assertSame([], Storage::disk('documentos')->allFiles());

        $this->subirHoja($hoja, [$this->ana]);
        $this->assertThrows(fn () => $this->subirHoja($hoja, [$this->ana]), DomainException::class);
        $this->assertSame(1, $registro->documentos()->count());
    }

    /** Si el registro falla después de la ingesta, no quedan ni el fichero ni el documento (D8). [negativo] */
    #[Test]
    public function fallo_tras_la_ingesta_no_deja_ficheros(): void
    {
        $hoja = $this->generarHoja($this->tipoImagen, $this->lucas, [0 => $this->ana->id]);
        ResultadoApartado::creating(fn () => throw new RuntimeException('Fallo simulado al registrar'));

        $this->assertThrows(fn () => $this->subirHoja($hoja, [$this->ana]), RuntimeException::class);

        $this->assertSame([], Storage::disk('documentos')->allFiles());
        $this->assertSame(0, Documento::count());
        $this->assertSame(EstadoConsentimiento::PendienteFirma, Consentimiento::sole()->estado);
    }

    /** TF-CON-29 — Registrar uno firmado fuera de VIDA: modelo externo; revisado, cumple igual. */
    #[Test]
    public function tf_con_29_registrar_existente(): void
    {
        $registros = app(RegistroFirmaService::class)->registrarExistente(
            $this->tipoImagen,
            [$this->lucas],
            $this->escaneo(),
            new DatosFirma(Carbon::parse('2026-11-02'), $this->todoOtorgado($this->tipoImagen), [$this->pedro->id]),
            null,
            $this->psicologaVallecas,
        );

        $registro = $registros->sole()->fresh();
        $this->assertNull($registro->version_id);
        $this->assertTrue($registro->esModeloExterno());
        $this->assertSame(EstadoConsentimiento::PendienteRevision, $registro->estado);
        $this->assertSame([$this->pedro->id], $registro->otorgantes->where('firmo', true)->pluck('ciudadano_id')->values()->all());

        app(RegistroFirmaService::class)->revisar($registro, $this->psicologaVallecas);
        $this->assertSame(EstadoVerificacion::Cumple, $this->verificar($this->lucas)->estado);

        // Firmado por quien no es otorgante en la fecha de la firma
        $this->assertThrows(fn () => app(RegistroFirmaService::class)->registrarExistente(
            $this->tipoImagen,
            [$this->lucas],
            $this->escaneo(),
            new DatosFirma(Carbon::parse('2026-11-02'), $this->todoOtorgado($this->tipoImagen), [$this->marta->id]),
            null,
            $this->psicologaVallecas,
        ), DomainException::class);
    }

    /**
     * @param list<Ciudadano> $firmantes
     * @param array<string, bool> $resultados
     */
    private function subir(string $codigo, array $firmantes, array $resultados): void
    {
        app(RegistroFirmaService::class)->subirFirmado($codigo, $this->escaneo(), new DatosFirma(
            Carbon::today(), $resultados, array_map(fn (Ciudadano $c) => $c->id, $firmantes),
        ), $this->psicologaVallecas);
    }

    private function verificar(Ciudadano $persona): ResultadoRequisito
    {
        return app(VerificadorConsentimiento::class)->evaluar($persona, ['tipo_id' => $this->tipoImagen->id], $this->contextoCita());
    }
}
