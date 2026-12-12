<?php

namespace Modules\Consentimientos\Tests\Feature;

use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\OtorganteConsentimiento;
use Modules\Consentimientos\Services\GeneracionConsentimientoService;
use Modules\Consentimientos\Services\HojaConsentimientoPdf;
use Modules\Consentimientos\Support\PropietariosDeUsuario;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use Modules\Consentimientos\Tests\Concerns\TextoPdf;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Generar la hoja (TF-CON-24, 25), tipo desactivado (resto de TF-CON-16), tipos disponibles por
 * propietario (TF-CON-46) y marca BORRADOR al generar (TF-CON-43).
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class GeneracionTest extends TestCase
{
    use ConsentimientosTestSetup;
    use RefreshDatabase;
    use TextoPdf;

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

    /** TF-CON-24 — Una hoja para dos hermanos con la misma madre. */
    #[Test]
    public function tf_con_24_generar_con_hermanos(): void
    {
        $hoja = $this->generarHoja($this->tipoActividades, [$this->lucas, $this->sara], [0 => $this->ana->id]);

        $registros = Consentimiento::deTipo($this->tipoActividades)->orderBy('id')->get();
        $this->assertSame([$this->lucas->id, $this->sara->id], $registros->pluck('titular_id')->all());
        $this->assertCount(1, $registros->pluck('codigo_hoja')->unique());
        foreach ($registros as $registro) {
            $this->assertSame(EstadoConsentimiento::PendienteFirma, $registro->estado);
            $this->assertSame('2027-01-14', $registro->pendiente_hasta?->toDateString());
            $this->assertSame([$this->ana->id], $registro->otorgantes->pluck('ciudadano_id')->all());
            $this->assertNull($registro->otorgantes->first()?->firmo);
        }

        $texto = (string) preg_replace('/\s+/u', ' ', implode("\n", $this->paginasPdf($hoja->contenido, '-raw')));
        $this->assertStringContainsString($this->lucas->nombre_completo, $texto);
        $this->assertStringContainsString($this->sara->nombre_completo, $texto);
        $this->assertStringContainsString("Yo, {$this->ana->nombre_completo}, en relación con {$this->lucas->nombre_completo}, {$this->sara->nombre_completo}", $texto);
        $this->assertStringContainsString('12345678Z', $texto);
        $this->assertStringContainsString('Sí, otorgo', $texto);
        $this->assertStringContainsString($hoja->codigoHoja, $texto);
        $this->assertDoesNotMatchRegularExpression('/https?:|www\.|QR/i', $texto);
        $this->assertStringNotContainsString('BORRADOR', implode('', $this->paginasPdfSinEspacios($hoja->contenido)));
    }

    /** TF-CON-25 — Hermanos con otorgantes distintos no van en la misma hoja. [negativo] */
    #[Test]
    public function tf_con_25_hermanos_con_otorgantes_distintos(): void
    {
        $this->assertThrows(
            fn () => $this->generarHoja($this->tipoImagen, [$this->lucas, $this->sara], [0 => $this->ana->id, 1 => $this->sara->id]),
            DomainException::class,
            'Las personas de una misma hoja deben tener los mismos otorgantes.',
        );
        $this->assertSame(0, Consentimiento::count());

        // Ni con quien no es otorgante, ni sin elegir entre varios
        $this->assertThrows(fn () => $this->generarHoja($this->tipoImagen, $this->lucas, [0 => $this->marta->id]), DomainException::class);
        $this->assertThrows(fn () => $this->generarHoja($this->tipoImagen, $this->lucas), DomainException::class);
        $this->assertSame(0, Consentimiento::count());
    }

    /** TF-CON-16 (resto) — Desactivado, no se puede generar. [negativo] */
    #[Test]
    public function tf_con_16_desactivado_no_se_genera(): void
    {
        $this->tipoImagen->update(['activo' => false]);

        $this->assertNotContains($this->tipoImagen->id, app(GeneracionConsentimientoService::class)->tiposDisponibles($this->psicologaVallecas, $this->lucas)->pluck('id'));
        $this->assertThrows(fn () => $this->generarHoja($this->tipoImagen, $this->lucas, [0 => $this->ana->id]), AuthorizationException::class);
        $this->assertSame(0, Consentimiento::count());
    }

    /** TF-CON-46 — Tipos disponibles por propietario; ver no depende del propietario. [negativo] */
    #[Test]
    public function tf_con_46_tipos_disponibles_por_propietario(): void
    {
        $servicio = app(GeneracionConsentimientoService::class);
        $tipoUsera = $this->tipoConsentimiento($this->ciamUsera, 'imagen_usera', 'Imagen en el CIAM de Usera', [
            [['tipo' => 'siempre'], RolOtorgante::Persona, false],
        ], ['clave_comun' => 'uso_imagen']);

        $psicologa = $servicio->tiposDisponibles($this->psicologaVallecas, $this->lucas)->pluck('id')->all();
        $this->assertEqualsCanonicalizing([
            $this->tipoImagen->id, $this->tipoActividades->id, $this->tipoPsico->id, $this->tipoDatos->id,
        ], $psicologa);
        $this->assertThrows(fn () => $this->generarHoja($this->tipoImagenCss, $this->lucas, [0 => $this->ana->id]), AuthorizationException::class);
        $this->assertThrows(fn () => $this->generarHoja($tipoUsera, $this->ana), AuthorizationException::class);
        $this->assertThrows(fn () => $this->generarHoja($this->tipoRmi, $this->ana), AuthorizationException::class);

        $this->assertSame([$this->tipoRmi->id], $servicio->tiposDisponibles($this->tramitadoraRmi, $this->ana)->pluck('id')->all());
        $this->assertThrows(fn () => $this->generarHoja($this->tipoImagen, $this->ana, usuario: $this->tramitadoraRmi), AuthorizationException::class);

        // La UO superior incluye los dos CIAM como propietarios; supervisión no genera (§8)
        $propietarios = app(PropietariosDeUsuario::class);
        $this->assertTrue($propietarios->incluye($this->coordIgualdad, $this->tipoImagen));
        $this->assertTrue($propietarios->incluye($this->coordIgualdad, $tipoUsera));
        $this->assertFalse($propietarios->incluye($this->coordIgualdad, $this->tipoImagenCss));
        $this->assertTrue($servicio->tiposDisponibles($this->coordIgualdad, $this->ana)->isEmpty());

        // Ver no depende del propietario: la psicóloga de Usera, con Paula en su ámbito, ve lo que
        // firmó en el CIAM de Vallecas; lo de una persona de fuera de su ámbito, no
        $paula = $this->personaConHistoria('Paula', '1985-05-05', $this->ciamUsera);
        $dePaula = $this->otorgado($this->tipoImagen, $paula, [$paula])->sole();
        $this->assertTrue(Gate::forUser($this->psicologaUsera)->allows('view', $dePaula));
        $deAna = $this->otorgado($this->tipoImagen, $this->ana, [$this->ana])->sole();
        $this->assertFalse(Gate::forUser($this->psicologaUsera)->allows('view', $deAna));
        $this->assertTrue(Gate::forUser($this->psicologaVallecas)->allows('view', $dePaula));
    }

    /** TF-CON-43 (generación) — La hoja de un texto sin validar lleva la marca en todas las páginas. [negativo] */
    #[Test]
    public function tf_con_43_generar_un_texto_sin_validar(): void
    {
        $olga = $this->personaConHistoria('Olga', '1980-01-01', $this->cssNorte);

        $hoja = $this->generarHoja($this->tipoImagenCss, $olga, usuario: $this->tsNorte);

        foreach ($this->paginasPdfSinEspacios($hoja->contenido) as $pagina) {
            $this->assertStringContainsString(HojaConsentimientoPdf::MARCA_AGUA, $pagina);
        }
        $texto = $this->paginasPdf($hoja->contenido)[0];
        $this->assertStringContainsString(HojaConsentimientoPdf::BANDA_BORRADOR, $texto);
        $this->assertStringContainsString('Olga', $texto);
        $this->assertSame([$olga->id], OtorganteConsentimiento::pluck('ciudadano_id')->all());
    }
}
