<?php

namespace Modules\Intervencion\Tests\Feature\Bloqueantes;

use App\Models\HistoriaSocial;
use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Services\Asignacion\AsignacionReferenciaService;
use Modules\Intervencion\Services\PlanDeIntervencionService;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * La supervisión de una UO superior no atiende los casos del centro (B6 y B7 de los bloqueantes
 * de la 1.0): ni abre el plan principal ni cambia la referencia, tampoco desde la bandeja (las dos
 * vías llaman a `cambiarManual()`).
 *
 * @see docs/instrucciones-cli/2026-12-bloqueantes-1-0.md (fase 2, TF-BLQ-17 y 18)
 */
class SupervisionNoAdscritaTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
    }

    /** TF-BLQ-17 — La supervisión no adscrita no abre el plan principal; la adscrita, sí. [negativo] */
    #[Test]
    public function tf_blq_17_supervision_no_adscrita_no_abre_el_plan_principal(): void
    {
        [, $historia] = $this->personaEnCentro($this->cssNorte, referencia: $this->tsNorte);
        $coordinacion = $this->coordPrimaria;
        $coordinacion->assignRole('intervencion');
        $centros = app(CentroDeUsuario::class);
        $this->assertTrue($centros->supervisa($coordinacion, $this->cssNorte), 'Precondición: la coordinación supervisa el centro desde su UO superior');
        $this->assertFalse($centros->adscritoA($coordinacion, $this->cssNorte), 'Precondición: no está adscrita');

        $this->assertRechazado(fn () => $this->abrirPrincipal($historia, $coordinacion));

        $directora = $this->directoraNorte;
        $directora->assignRole('intervencion');
        $this->assertSame($this->planPiso->id, $this->abrirPrincipal($historia, $directora)->tipo_plan_id, 'La supervisión adscrita abre el principal sin ser la referencia');
    }

    /** TF-BLQ-18 — Una coordinación de UO superior no cambia la referencia (servicio común a la ficha y a la bandeja); la dirección del centro, sí. [negativo] */
    #[Test]
    public function tf_blq_18_referencia_desde_uo_superior(): void
    {
        $servicio = app(AsignacionReferenciaService::class);

        try {
            $servicio->cambiarManual($this->historiaAna, $this->tsNorte2, 'Reparto', $this->coordPrimaria, $this->cssNorte);
            $this->fail('La coordinación de UO superior no cambia la referencia');
        } catch (AuthorizationException) {
        }
        $this->assertSame($this->tsNorte->id, $servicio->vigente($this->historiaAna)?->profesional_id);

        $this->assertFalse($this->coordPrimaria->can('cambiarReferencias', $this->cssNorte));
        $this->assertTrue($this->directoraNorte->can('cambiarReferencias', $this->cssNorte), 'La dirección adscrita, sí');
    }

    private function abrirPrincipal(HistoriaSocial $historia, User $actor): PlanDeIntervencion
    {
        return app(PlanDeIntervencionService::class)->crear(
            ['historia_id' => $historia->id, 'tipo_plan_id' => $this->planPiso->id, 'estado' => 'activo', 'fecha_inicio' => '2026-12-01', 'profesional_responsable_id' => $actor->id],
            $this->cssNorte,
            $actor,
        );
    }

    private function assertRechazado(callable $accion): void
    {
        try {
            $accion();
            $this->fail('La supervisión no adscrita no abre el plan principal');
        } catch (DomainException $e) {
            $this->assertStringContainsString('adscrito', $e->getMessage());
        }
    }
}
