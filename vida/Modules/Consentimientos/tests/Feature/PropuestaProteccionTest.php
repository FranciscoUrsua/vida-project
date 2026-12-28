<?php

namespace Modules\Consentimientos\Tests\Feature;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Services\AmbitoUsuario;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Ciudadania\Models\ProteccionCiudadano;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Livewire\ConsentimientosPersona;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Services\PropuestaProteccion;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Propuesta de protección especial al revisar la vía del art. 156 (§6.2; Ciudadanía §6.3). */
class PropuestaProteccionTest extends TestCase
{
    use ConsentimientosTestSetup;
    use RefreshDatabase;

    private const TITULO = 'Valore la protección especial';

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarConsentimientos();
        $this->marta->update(['sexo' => 'F']);
        $this->javier->update(['sexo' => 'M']);
    }

    private function pendienteDeRevision(?ViaAlternativa $via = ViaAlternativa::Art156): Consentimiento
    {
        $hoja = $this->generarHoja($this->tipoPsico, $this->hugo, $via === null ? [] : [0 => $this->marta->id], $via);

        return $via === null
            ? $this->subirHoja($hoja, [$this->marta, $this->javier])->sole()
            : $this->subirHoja($hoja, [$this->marta], soporte: $this->escaneo(), informado: ['fecha' => '2026-12-10', 'medio' => 'Burofax'])->sole();
    }

    /** @return Testable<ConsentimientosPersona> */
    private function revisar(Consentimiento $consentimiento): Testable
    {
        return Livewire::actingAs($this->psicologaVallecas)
            ->test(ConsentimientosPersona::class, ['ciudadanoId' => $this->hugo->id])
            ->call('revisar', $consentimiento->id)
            ->assertHasNoErrors();
    }

    private function protegida(Ciudadano $persona): bool
    {
        return (bool) Ciudadano::sinAmbito()->findOrFail($persona->id)->colectivo_extra_protegido;
    }

    /** TF-CPE-01 — Propone al menor y a la madre que firmó; cada marcado es individual y con su motivo. */
    #[Test]
    public function tf_cpe_01_propone_y_marca_una_a_una(): void
    {
        $consentimiento = $this->pendienteDeRevision();
        $tarjeta = $this->revisar($consentimiento)
            ->assertSee(self::TITULO)
            ->assertSee("Motivo para proteger a {$this->hugo->nombre}")
            ->assertSee("Motivo para proteger a {$this->marta->nombre}")
            ->assertDontSee("Motivo para proteger a {$this->javier->nombre}");

        $this->assertSame(EstadoConsentimiento::Otorgado, $consentimiento->fresh()->estado);
        $this->assertSame(0, ProteccionCiudadano::count(), 'Revisar no marca a nadie');

        // Sin motivo se rechaza
        $tarjeta->call('proteger', $this->marta->id)->assertHasErrors("motivosProteccion.{$this->marta->id}");
        $this->assertFalse($this->protegida($this->marta));

        $tarjeta->set("motivosProteccion.{$this->marta->id}", 'Orden de protección')->call('proteger', $this->marta->id)->assertHasNoErrors()->assertNoRedirect();
        $this->assertTrue($this->protegida($this->marta));
        $this->assertFalse($this->protegida($this->hugo));
        $tarjeta->assertDontSee("Motivo para proteger a {$this->marta->nombre}")->assertSee("Motivo para proteger a {$this->hugo->nombre}");

        $tarjeta->set("motivosProteccion.{$this->hugo->id}", 'Convive con ella')->call('proteger', $this->hugo->id)
            ->assertRedirect(route('ciudadania.ciudadano.ficha', $this->hugo->id));
        $this->assertSame(['Orden de protección', 'Convive con ella'], ProteccionCiudadano::orderBy('id')->get()->pluck('motivo')->all());
        $this->assertTrue($consentimiento->fresh()->reservado);
    }

    /** TF-CPE-02 — Continuar sin marcar deja la revisión hecha y a nadie protegido. */
    #[Test]
    public function tf_cpe_02_continuar_sin_marcar(): void
    {
        $consentimiento = $this->pendienteDeRevision();
        $this->revisar($consentimiento)->call('cerrarPropuesta')->assertDontSee(self::TITULO)->assertNoRedirect();

        $this->assertSame(EstadoConsentimiento::Otorgado, $consentimiento->fresh()->estado);
        $this->assertTrue($consentimiento->fresh()->reservado, 'La reserva no depende de la protección');
        $this->assertSame(0, ProteccionCiudadano::count());
    }

    /** TF-CPE-03 — [negativo] Sin propuesta: ya protegidos, otra vía o firma, o quien firmó no consta como mujer. */
    #[Test]
    public function tf_cpe_03_cuando_no_se_propone(): void
    {
        // Sin vía alternativa no se propone nada
        $this->revisar($this->pendienteDeRevision(null))->assertDontSee(self::TITULO);

        // Quien firma no consta como mujer: solo el menor. El otro progenitor nunca, aunque conste la relación
        $this->marta->update(['sexo' => 'M']);
        $this->javier->update(['sexo' => 'F']);
        $consentimiento = $this->pendienteDeRevision();
        $this->revisar($consentimiento)->assertSee("Motivo para proteger a {$this->hugo->nombre}")
            ->assertDontSee("Motivo para proteger a {$this->marta->nombre}")
            ->assertDontSee("Motivo para proteger a {$this->javier->nombre}");

        // Ya protegidos
        $this->marta->update(['sexo' => 'F', 'colectivo_extra_protegido' => true]);
        $this->hugo->update(['colectivo_extra_protegido' => true]);
        app(AmbitoUsuario::class)->olvidar();
        $this->assertCount(0, app(PropuestaProteccion::class)->candidatos($consentimiento->fresh(), $this->psicologaVallecas));
    }

    /** TF-CPE-04 — Hoja con hermanos: los dos menores y su madre una sola vez. */
    #[Test]
    public function tf_cpe_04_hermanos_en_la_hoja(): void
    {
        $olga = $this->personaConHistoria('Olga', '2019-03-03');
        $this->relacionar($olga, $this->marta, 'padre');
        $this->relacionar($olga, $this->javier, 'padre');
        app(AmbitoUsuario::class)->olvidar();

        $hoja = $this->generarHoja($this->tipoPsico, [$this->hugo, $olga], [0 => $this->marta->id], ViaAlternativa::Art156);
        $registros = $this->subirHoja($hoja, [$this->marta], soporte: $this->escaneo(), informado: ['fecha' => '2026-12-10', 'medio' => 'Burofax']);
        $this->assertCount(2, $registros);
        $this->revisar($registros->firstWhere('titular_id', $this->hugo->id))->assertSee(self::TITULO);

        $this->assertEqualsCanonicalizing(
            [$this->hugo->id, $olga->id, $this->marta->id],
            app(PropuestaProteccion::class)->candidatos($registros->first()->fresh(), $this->psicologaVallecas)->pluck('id')->all(),
        );
    }

    /**
     * TF-CPE-05 — [negativo] Quien no puede marcar a una persona no la ve en la propuesta ni la marca con su
     * identificador; tampoco a alguien ajeno a la hoja, ni a quien ya marcó otra petición.
     */
    #[Test]
    public function tf_cpe_05_sin_permiso_sobre_la_persona(): void
    {
        // La madre, protegible solo desde su centro, que es otro
        HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $this->marta->id)->sole()->update(['unidad_organizativa_id' => $this->uoCiamUsera->id]);
        app(AmbitoUsuario::class)->olvidar();

        $consentimiento = $this->pendienteDeRevision();
        $tarjeta = $this->revisar($consentimiento)
            ->assertSee("Motivo para proteger a {$this->hugo->nombre}")
            ->assertDontSee("Motivo para proteger a {$this->marta->nombre}");
        $this->assertStringNotContainsString("proteger-{$this->marta->id}", $tarjeta->html());

        foreach ([$this->marta, $this->ana, $this->javier] as $ajena) {
            $tarjeta->set("motivosProteccion.{$ajena->id}", 'Forzado')->call('proteger', $ajena->id)->assertHasErrors('accion');
            $this->assertFalse($this->protegida($ajena));
        }

        // Otra petición lo marcó entre medias
        $this->hugo->update(['colectivo_extra_protegido' => true]);
        app(AmbitoUsuario::class)->olvidar();
        $tarjeta->set("motivosProteccion.{$this->hugo->id}", 'Repetido')->call('proteger', $this->hugo->id)->assertHasErrors('accion');
        $this->assertSame(0, ProteccionCiudadano::count());
        $this->assertSame(EstadoConsentimiento::Otorgado, $consentimiento->fresh()->estado);
    }

    /** TF-CPE-06 — [negativo] Si pierde el permiso con la propuesta abierta, ya no puede marcar. */
    #[Test]
    public function tf_cpe_06_cambio_de_autorizacion(): void
    {
        $tarjeta = $this->revisar($this->pendienteDeRevision());
        $this->psicologaVallecas->syncRoles(['consulta_basica']);
        app(AmbitoUsuario::class)->olvidar();

        $tarjeta->set("motivosProteccion.{$this->hugo->id}", 'Motivo')->call('proteger', $this->hugo->id)
            ->assertHasErrors('accion')
            ->assertDontSee(self::TITULO);
        $this->assertFalse($this->protegida($this->hugo));
    }

    /** TF-CPE-09 — Confirmar dos veces la misma propuesta deja un solo registro. [negativo] */
    #[Test]
    public function tf_cpe_09_segunda_confirmacion(): void
    {
        $consentimiento = $this->pendienteDeRevision();
        $this->revisar($consentimiento);
        $proteger = fn (string $motivo) => app(PropuestaProteccion::class)->proteger($consentimiento->fresh(), $this->hugo->id, $this->psicologaVallecas, $motivo);

        $proteger('Primera');
        $this->assertThrows(fn () => $proteger('Segunda'), AuthorizationException::class, 'o ya está marcada');

        $this->assertSame('Primera', ProteccionCiudadano::sole()->motivo);
    }
}
