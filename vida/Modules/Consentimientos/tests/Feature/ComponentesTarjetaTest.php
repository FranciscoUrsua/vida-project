<?php

namespace Modules\Consentimientos\Tests\Feature;

use App\Models\Ciudadano;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Livewire\ConsentimientosPersona;
use Modules\Consentimientos\Livewire\GenerarConsentimiento;
use Modules\Consentimientos\Livewire\RegistrarFirmado;
use Modules\Consentimientos\Livewire\RequisitosPersonaCard;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-CON-56 — Los componentes de la tarjeta «Consentimientos» autorizan por su cuenta: llamados
 * directamente, sin la tarjeta, exigen el ámbito y el permiso de la acción; al guardar emiten
 * `consentimiento-actualizado` (correcciones 11-14, tarea 7).
 */
class ComponentesTarjetaTest extends TestCase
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

    /** TF-CON-56 — Con una persona que el usuario no ve (protegida, sin acceso), ningún componente se monta. [negativo] */
    #[Test]
    public function tf_con_56_fuera_de_ambito_no_se_monta(): void
    {
        $protegida = Ciudadano::factory()->create(['colectivo_extra_protegido' => true]);

        foreach ([ConsentimientosPersona::class, GenerarConsentimiento::class, RegistrarFirmado::class, RequisitosPersonaCard::class] as $componente) {
            // Sin diferir: la tarjeta de requisitos autoriza en su mount, que llega en la petición diferida
            Livewire::withoutLazyLoading()->actingAs($this->psicologaVallecas)->test($componente, ['ciudadanoId' => $protegida->id])->assertForbidden();
        }
    }

    /** TF-CON-56 — Generar un tipo reservado sin ver la HS no deja hoja; con permiso, se genera y se avisa. [negativo] */
    #[Test]
    public function tf_con_56_generar(): void
    {
        $reservado = $this->tipoReservado();

        Livewire::actingAs($this->auxVallecas)->test(GenerarConsentimiento::class, ['ciudadanoId' => $this->hugo->id])
            ->call('abrirGenerar')
            ->set('tipoId', $reservado->id)
            ->call('generar')
            ->assertHasErrors('tipoId')
            ->assertNotDispatched('consentimiento-actualizado');
        $this->assertSame(0, Consentimiento::where('tipo_consentimiento_id', $reservado->id)->count());

        Livewire::actingAs($this->psicologaVallecas)->test(GenerarConsentimiento::class, ['ciudadanoId' => $this->pedro->id])
            ->call('abrirGenerar')
            ->set('tipoId', $this->tipoDatos->id)
            ->call('generar')
            ->assertHasNoErrors()
            ->assertDispatched('consentimiento-actualizado');
        $this->assertSame(1, Consentimiento::where('titular_id', $this->pedro->id)->count());
    }

    /** TF-CON-56 — Subir la hoja reservada o registrar un reservado sin ver la HS: rechazado y nada cambia. [negativo] */
    #[Test]
    public function tf_con_56_registrar(): void
    {
        $reservado = $this->tipoReservado();
        $hoja = $this->generarHoja($reservado, $this->pedro);
        $pendiente = Consentimiento::where('titular_id', $this->pedro->id)->sole();

        Livewire::actingAs($this->auxVallecas)->test(RegistrarFirmado::class, ['ciudadanoId' => $this->pedro->id])
            ->call('abrirSubir', $hoja->codigoHoja)
            ->call('subir')
            ->assertHasErrors('codigoHoja')
            ->assertNotDispatched('consentimiento-actualizado');
        $this->assertSame(EstadoConsentimiento::PendienteFirma, $pendiente->fresh()->estado);

        Livewire::actingAs($this->auxVallecas)->test(RegistrarFirmado::class, ['ciudadanoId' => $this->pedro->id])
            ->call('abrirExistente')
            ->set('tipoId', $reservado->id)
            ->call('registrarExistente')
            ->assertHasErrors('tipoId');
        $this->assertSame(1, Consentimiento::where('titular_id', $this->pedro->id)->count());

        // Con permiso, la hoja de Pedro se registra y se avisa
        Carbon::setTestNow();
        $this->generarHoja($this->tipoDatos, $this->pedro);
        $dePedro = Consentimiento::where('titular_id', $this->pedro->id)->where('tipo_consentimiento_id', $this->tipoDatos->id)->sole();
        Livewire::actingAs($this->psicologaVallecas)->test(RegistrarFirmado::class, ['ciudadanoId' => $this->pedro->id])
            ->call('abrirSubir', $dePedro->codigo_hoja)
            ->set('firmaron', ['0'])
            ->set('resultados.sin_apartados', 'si')
            ->set('escaneo', UploadedFile::fake()->createWithContent('hoja.pdf', (string) file_get_contents($this->escaneo())))
            ->call('subir')
            ->assertHasNoErrors()
            ->assertDispatched('consentimiento-actualizado');
        $this->assertSame(EstadoConsentimiento::PendienteRevision, $dePedro->fresh()->estado);
    }

    /** TF-CON-56 — Revisar desde la tarjeta avisa a los demás componentes. */
    #[Test]
    public function tf_con_56_la_tarjeta_avisa(): void
    {
        $enRevision = $this->subirHoja($this->generarHoja($this->tipoDatos, $this->marta), [$this->marta])->sole();

        Livewire::actingAs($this->psicologaVallecas)->test(ConsentimientosPersona::class, ['ciudadanoId' => $this->marta->id])
            ->call('revisar', $enRevision->id)
            ->assertHasNoErrors()
            ->assertDispatched('consentimiento-actualizado');
    }

    private function tipoReservado(): TipoConsentimiento
    {
        return $this->tipoConsentimiento($this->ciamVallecas, 'atencion_vvg', 'Atención por violencia de género', [
            [['tipo' => 'siempre'], RolOtorgante::Persona, false],
        ], ['reservado' => true]);
    }
}
