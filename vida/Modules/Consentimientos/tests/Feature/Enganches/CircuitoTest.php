<?php

namespace Modules\Consentimientos\Tests\Feature\Enganches;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Atencion\Models\RegistroAtencion;
use Modules\Atencion\Services\RegistroAtencionService;
use Modules\Intervencion\Models\Derivacion;
use Modules\Intervencion\Services\DerivacionService;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Exceptions\JustificacionRequeridaException;
use Modules\Requisitos\Exceptions\RequisitoNoCumplidoException;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Requisitos\Models\RequisitoJustificacion;
use Modules\Requisitos\Services\RegistroTiposRequisito;
use Modules\Requisitos\Tests\Concerns\TipoRequisitoDePrueba;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Registrar una atención y derivar con requisitos (TF-CON-32, la parte de atención y derivación;
 * TF-CON-34 de las dos), sobre el escenario del circuito: Ana, con su PISO activo en el CSS Norte.
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class CircuitoTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
        app(RegistroTiposRequisito::class)->registrar(new TipoRequisitoDePrueba);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** TF-CON-32 — Registrar una atención: bloqueante rechaza; salvable con justificación, vinculada al registro. [negativo] */
    #[Test]
    public function tf_con_32_registrar_atencion(): void
    {
        $bloqueante = $this->requisito(AccionRequisito::RegistrarAtencion, NivelRequisito::Bloqueante);

        $this->assertThrows(fn () => $this->atender(), RequisitoNoCumplidoException::class);
        $this->assertSame(0, RegistroAtencion::count());

        $bloqueante->update(['nivel' => NivelRequisito::Salvable]);
        $this->assertThrows(fn () => $this->atender(), JustificacionRequeridaException::class);

        $registro = $this->atender('Atención urgente, la persona no puede esperar.');
        $this->assertSame([RegistroAtencion::class, $registro->id], [RequisitoJustificacion::sole()->sujeto_type, RequisitoJustificacion::sole()->sujeto_id]);
    }

    /** TF-CON-32 — Derivar verifica a la persona del plan principal en el centro del plan. [negativo] */
    #[Test]
    public function tf_con_32_derivar(): void
    {
        $requisito = $this->requisito(AccionRequisito::Derivar, NivelRequisito::Bloqueante);

        $this->assertThrows(fn () => $this->derivar(), RequisitoNoCumplidoException::class);
        $this->assertSame(0, Derivacion::count());

        // El requisito es del centro del plan: en otro centro no se exige
        $requisito->update(['ambito_id' => $this->ciamVallecas->id]);
        $this->assertSame($this->historiaAna->id, $this->derivar()->historia_id);
    }

    /** TF-CON-34 — Sin requisitos, registrar una atención y derivar funcionan como antes. */
    #[Test]
    public function tf_con_34_sin_requisitos(): void
    {
        $this->atender();
        $this->derivar();

        $this->assertSame(1, RegistroAtencion::count());
        $this->assertSame(1, Derivacion::count());
        $this->assertSame(0, RequisitoJustificacion::count());
    }

    private function requisito(AccionRequisito $accion, NivelRequisito $nivel): RequisitoAccion
    {
        return RequisitoAccion::create([
            'accion' => $accion,
            'ambito_tipo' => AmbitoRequisito::Centro,
            'ambito_id' => $this->cssNorte->id,
            'tipo_requisito' => TipoRequisitoDePrueba::CLAVE,
            'parametros' => ['resultado' => 'no_cumple'],
            'nivel' => $nivel,
            'activo' => true,
        ]);
    }

    private function atender(?string $justificacion = null): RegistroAtencion
    {
        return app(RegistroAtencionService::class)->registrar(
            $this->ana->id,
            $this->tsNorte,
            ['tipo' => 'informacion', 'fecha' => today()->toDateString(), 'prestacion_id' => null, 'demanda' => 'Información de recursos', 'respuesta' => null],
            null,
            $justificacion,
        );
    }

    private function derivar(): Derivacion
    {
        return app(DerivacionService::class)->derivar($this->pisoAna, $this->derivPia, $this->ciamVallecas, 'Necesita atención integral especializada', null, $this->tsNorte);
    }
}
