<?php

namespace Modules\Consentimientos\Tests\Feature;

use App\Models\Ciudadano;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\ReglaOtorgamiento;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Services\ResolutorOtorgantes;
use Modules\Consentimientos\Support\HuecoFirma;
use Modules\Consentimientos\Support\Indeterminado;
use Modules\Consentimientos\Support\OtorgantesEsperados;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Quién debe consentir (grupo D y TF-CON-06).
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class ResolutorOtorgantesTest extends TestCase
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

    /**
     * TF-CON-06 — Un dato de discapacidad no cambia quién consiente: sin curador, la persona. VIDA no
     * guarda el grado de discapacidad; el dato más cercano es el colectivo principal. [negativo]
     */
    #[Test]
    public function tf_con_06_sin_deduccion_de_capacidad(): void
    {
        $rosa = $this->personaConHistoria('Rosa', '1975-02-02');
        $rosa->update(['colectivo_principal' => 'discapacidad']);

        $regla = $this->resolutor()->reglaAplicable($this->tipoImagen, $rosa, Carbon::today());
        $this->assertInstanceOf(ReglaOtorgamiento::class, $regla);
        $this->assertSame(RolOtorgante::Persona, $regla->otorgante);
        $this->assertHuecos([[RolOtorgante::Persona, [$rosa->id]]], $this->esperados($this->tipoImagen, $rosa));
    }

    /** TF-CON-19 — Por edad. */
    #[Test]
    public function tf_con_19_por_edad(): void
    {
        $this->assertHuecos([[RolOtorgante::TitularPatriaPotestad, [$this->ana->id, $this->pedro->id]]], $this->esperados($this->tipoImagen, $this->lucas));
        $this->assertHuecos([
            [RolOtorgante::TitularPatriaPotestad, [$this->ana->id, $this->pedro->id]],
            [RolOtorgante::Persona, [$this->sara->id]],
        ], $this->esperados($this->tipoImagen, $this->sara));
        $this->assertHuecos([[RolOtorgante::Persona, [$this->ana->id]]], $this->esperados($this->tipoImagen, $this->ana));
    }

    /** TF-CON-20 — Todos los titulares; con la patria potestad limitada, solo quien la tiene. [negativo] */
    #[Test]
    public function tf_con_20_todos_los_titulares(): void
    {
        $this->assertHuecos([
            [RolOtorgante::TodosTitularesPatriaPotestad, [$this->ana->id]],
            [RolOtorgante::TodosTitularesPatriaPotestad, [$this->pedro->id]],
        ], $this->esperados($this->tipoPsico, $this->lucas));

        CiudadanoRelacion::where('ciudadano_id', $this->lucas->id)->where('ciudadano_relacionado_id', $this->pedro->id)->sole()
            ->update(['patria_potestad_limitada' => true, 'motivo_limitacion' => 'Privación por sentencia']);

        $this->assertHuecos([[RolOtorgante::TodosTitularesPatriaPotestad, [$this->ana->id]]], $this->esperados($this->tipoPsico, $this->lucas));
    }

    /** TF-CON-21 — Medida de apoyo; un tipo sin regla para adultos no se genera. [negativo] */
    #[Test]
    public function tf_con_21_medida_de_apoyo(): void
    {
        $this->assertHuecos([[RolOtorgante::RepresentanteAmbito, [$this->tomas->id]]], $this->esperados($this->tipoImagen, $this->elena));

        $this->assertNull($this->resolutor()->reglaAplicable($this->tipoPsico, $this->elena, Carbon::today()));
        $this->assertInstanceOf(Indeterminado::class, $this->esperados($this->tipoPsico, $this->elena));
        $this->assertThrows(fn () => $this->generarHoja($this->tipoPsico, $this->elena, [0 => $this->tomas->id]), DomainException::class);
    }

    /** TF-CON-22 — Indeterminados, con el dato que falta. [negativo] */
    #[Test]
    public function tf_con_22_indeterminados(): void
    {
        $this->assertIndeterminado(ResolutorOtorgantes::SIN_TITULARES, $this->esperados($this->tipoActividades, $this->nina));
        $this->assertIndeterminado('Falta la fecha de nacimiento', $this->esperados($this->tipoImagen, $this->sinFecha));

        CiudadanoRelacion::where('ciudadano_id', $this->elena->id)->where('ciudadano_relacionado_id', $this->tomas->id)->sole()
            ->update(['alcance_representacion' => []]);
        $this->assertIndeterminado('Medida de apoyo sin alcance registrado', $this->esperados($this->tipoImagen, $this->elena));
    }

    /** TF-CON-23 — Entidad pública y vía del art. 156. */
    #[Test]
    public function tf_con_23_entidad_publica_y_vias(): void
    {
        $iker = $this->esperados($this->tipoImagen, $this->iker);
        $this->assertInstanceOf(OtorgantesEsperados::class, $iker);
        $this->assertCount(1, $iker->huecos);
        $this->assertSame(RolOtorgante::EntidadPublica, $iker->huecos[0]->rol);
        $this->assertSame('Comisión de Tutela del Menor', $iker->huecos[0]->entidad);

        $hugo = $this->esperados($this->tipoPsico, $this->hugo, ViaAlternativa::Art156);
        $this->assertInstanceOf(OtorgantesEsperados::class, $hugo);
        $this->assertCount(1, $hugo->huecos);
        $this->assertTrue($hugo->huecos[0]->admite($this->marta->id));
        $this->assertTrue($hugo->cubiertosPor([$this->marta->id]));

        // Sin la vía, hacen falta los dos
        $general = $this->esperados($this->tipoPsico, $this->hugo);
        $this->assertInstanceOf(OtorgantesEsperados::class, $general);
        $this->assertFalse($general->cubiertosPor([$this->marta->id]));
        // Una vía que el tipo no admite
        $this->assertInstanceOf(Indeterminado::class, $this->esperados($this->tipoImagen, $this->hugo, ViaAlternativa::Art156));
    }

    private function resolutor(): ResolutorOtorgantes
    {
        return app(ResolutorOtorgantes::class);
    }

    private function esperados(TipoConsentimiento $tipo, Ciudadano $persona, ?ViaAlternativa $via = null): OtorgantesEsperados|Indeterminado
    {
        return $this->resolutor()->otorgantesEsperados($tipo->fresh(), $persona, Carbon::today(), $via);
    }

    /** @param list<array{0: RolOtorgante, 1: list<int>}> $esperados */
    private function assertHuecos(array $esperados, OtorgantesEsperados|Indeterminado $resultado): void
    {
        $this->assertInstanceOf(OtorgantesEsperados::class, $resultado);
        $this->assertEqualsCanonicalizing(
            array_map(fn (array $h) => [$h[0]->value, $this->ordenados($h[1])], $esperados),
            array_map(fn (HuecoFirma $h) => [$h->rol->value, $this->ordenados(array_map(fn ($c) => $c->persona->id, $h->candidatos))], $resultado->huecos),
        );
    }

    private function assertIndeterminado(string $motivo, OtorgantesEsperados|Indeterminado $resultado): void
    {
        $this->assertInstanceOf(Indeterminado::class, $resultado);
        $this->assertSame($motivo, $resultado->motivo);
    }

    /**
     * @param list<int> $ids
     *
     * @return list<int>
     */
    private function ordenados(array $ids): array
    {
        sort($ids);

        return $ids;
    }
}
