<?php

namespace Modules\Requisitos\Tests\Feature;

use App\Models\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\Actividad;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Exceptions\RequisitoNoCumplidoException;
use Modules\Requisitos\Models\RequisitoJustificacion;
use Modules\Requisitos\Services\VerificadorRequisitos;
use Modules\Requisitos\Tests\Concerns\RequisitosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * TF-CON-50 — `VerificadorRequisitos::ejecutar()`: verificar, crear y justificar en una transacción,
 * sin perder la auditoría de una verificación fallida (correcciones 11-14, tarea 3).
 */
class EjecutarAccionTest extends TestCase
{
    use RefreshDatabase;
    use RequisitosTestSetup;

    private VerificadorRequisitos $verificador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarRequisitos();
        $this->verificador = app(VerificadorRequisitos::class);
    }

    /** TF-CON-50 — Un bloqueante no deja crear nada y deja la verificación auditada, también dentro de otra transacción. [negativo] */
    #[Test]
    public function tf_con_50_bloqueante_no_crea_y_queda_auditado(): void
    {
        $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Global, null, 'no_cumple', NivelRequisito::Bloqueante);

        $this->assertThrows(fn () => DB::transaction(fn () => $this->verificador->ejecutar(
            $this->contextoCita(), $this->nina->id, null, fn () => $this->actividadEn($this->ciamVallecas, 'No debe existir'),
        )), RequisitoNoCumplidoException::class);

        $this->assertSame(0, Actividad::where('nombre', 'No debe existir')->count());
        $this->assertSame(1, Audit::where('accion', 'verificacion_requisito')->where('ciudadano_id', $this->nina->id)->count());
    }

    /** TF-CON-50 — Con justificación crea y la guarda vinculada; si la creación falla, no queda ni lo creado ni la justificación. [negativo] */
    #[Test]
    public function tf_con_50_justificacion_en_la_misma_transaccion(): void
    {
        $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Global, null, 'no_cumple', NivelRequisito::Salvable);
        $justificacion = 'La familia no puede volver otro día al centro.';

        $creada = $this->verificador->ejecutar($this->contextoCita(), $this->nina->id, $justificacion, fn () => $this->actividadEn($this->ciamVallecas, 'Creada'));
        $this->assertTrue(RequisitoJustificacion::sole()->sujeto->is($creada));

        $this->assertThrows(fn () => $this->verificador->ejecutar($this->contextoCita(), $this->nina->id, $justificacion, function (): Actividad {
            $this->actividadEn($this->ciamVallecas, 'A medias');

            throw new RuntimeException('Fallo al crear');
        }), RuntimeException::class);

        $this->assertSame(0, Actividad::where('nombre', 'A medias')->count());
        $this->assertSame(1, RequisitoJustificacion::count());
    }
}
