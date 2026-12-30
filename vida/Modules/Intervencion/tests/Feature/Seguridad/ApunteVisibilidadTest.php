<?php

namespace Modules\Intervencion\Tests\Feature\Seguridad;

use App\Models\HistoriaSocial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Modules\Intervencion\Enums\TipoApunte;
use Modules\Intervencion\Enums\VisibilidadApunte;
use Modules\Intervencion\Models\Apunte;
use Modules\Intervencion\Tests\Concerns\EncargoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-LHF-04 a 08 — Quién ve un apunte por `ApuntePolicy::view` (L1 de
 * docs/instrucciones-cli/2026-11-low-hanging-fruit.md): el autor, quien ve la Historia
 * Social o quien lo ve por su encargo; el privado, solo su autor.
 */
class ApunteVisibilidadTest extends TestCase
{
    use EncargoTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEncargo();
    }

    /** TF-LHF-04 — Un TS con acceso a la historia ve un apunte no privado de otro profesional. */
    #[Test]
    public function tf_lhf_04_apunte_de_la_propia_historia(): void
    {
        $apunte = $this->apunte($this->historiaAna, $this->tsNorte, VisibilidadApunte::Profesionales);

        $this->assertTrue(Gate::forUser($this->tsNorte2)->allows('view', $apunte));
    }

    /** TF-LHF-05 — Cargado sin scope, el apunte de una historia ajena no se ve. [negativo] */
    #[Test]
    public function tf_lhf_05_apunte_sin_scope_de_historia_ajena(): void
    {
        // Marta está protegida: la psicóloga del CIAM no pasa HistoriaSocialPolicy::view
        $creado = $this->apunte($this->historiaMarta, $this->tsNorte, VisibilidadApunte::Profesionales);
        $apunte = Apunte::withoutGlobalScopes()->findOrFail($creado->id);

        $this->assertFalse($this->psicologaVallecas->can('view', HistoriaSocial::withoutGlobalScopes()->findOrFail($this->historiaMarta->id)));
        $this->assertFalse(Gate::forUser($this->psicologaVallecas)->allows('view', $apunte));
    }

    /** TF-LHF-06 — El profesional de encargo ve lo suyo del encargo y no otros apuntes de la historia. */
    #[Test]
    public function tf_lhf_06_profesional_de_encargo(): void
    {
        $encargo = $this->encargoAceptado($this->historiaAna, $this->abogadaVallecas);
        $suyo = $this->apunte($this->historiaAna, $this->abogadaVallecas, VisibilidadApunte::Profesionales, ['derivacion_id' => $encargo->id, 'tipo' => TipoApunte::Encargo]);
        $delTsr = $this->apunte($this->historiaAna, $this->tsNorte, VisibilidadApunte::Profesionales);

        $this->assertTrue(Gate::forUser($this->abogadaVallecas)->allows('view', $suyo));
        // [negativo] Otro apunte de la misma historia
        $this->assertFalse(Gate::forUser($this->abogadaVallecas)->allows('view', $delTsr));
    }

    /** TF-LHF-07 — La supervisión sola no ve apuntes por la policy. [negativo] */
    #[Test]
    public function tf_lhf_07_supervision_sola(): void
    {
        $apunte = $this->apunte($this->historiaAna, $this->tsNorte, VisibilidadApunte::Profesionales);

        $this->assertFalse(Gate::forUser($this->coordIgualdad)->allows('view', $apunte));
        $this->assertFalse(Gate::forUser($this->supNorte)->allows('view', $apunte));
    }

    /** TF-LHF-08 — Un apunte privado, solo su autor, aunque otro tenga acceso a la historia. [negativo] */
    #[Test]
    public function tf_lhf_08_apunte_privado(): void
    {
        $apunte = $this->apunte($this->historiaAna, $this->tsNorte, VisibilidadApunte::Privada);

        $this->assertTrue(Gate::forUser($this->tsNorte)->allows('view', $apunte));
        $this->assertTrue($this->tsNorte2->can('view', HistoriaSocial::withoutGlobalScopes()->findOrFail($this->historiaAna->id)));
        $this->assertFalse(Gate::forUser($this->tsNorte2)->allows('view', $apunte));
    }

    /**
     * Apunte creado sin scope, como lo dejaría cualquier punto de escritura.
     *
     * @param HistoriaSocial $historia
     * @param User $autor
     * @param VisibilidadApunte $visibilidad
     * @param array<model-property<Apunte>, mixed> $extra
     *
     * @return Apunte
     */
    private function apunte(HistoriaSocial $historia, User $autor, VisibilidadApunte $visibilidad, array $extra = []): Apunte
    {
        return Apunte::withoutGlobalScopes()->create([
            'historia_id' => $historia->id,
            'autor_id' => $autor->id,
            'fecha' => today()->toDateString(),
            'tipo' => TipoApunte::Anotacion,
            'contenido' => 'Anotación de prueba',
            'visibilidad' => $visibilidad,
            ...$extra,
        ]);
    }
}
