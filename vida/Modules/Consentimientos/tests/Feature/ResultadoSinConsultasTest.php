<?php

namespace Modules\Consentimientos\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Services\VerificadorConsentimiento;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Requisitos\Services\VerificadorRequisitos;
use Modules\Requisitos\Support\ContextoAccion;
use Modules\Requisitos\Support\ResultadoVerificacion;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-CON-54 y 55 — `<x-requisitos::resultado>` pinta lo que ya calculó la verificación: sin
 * consultas ni reglas en la vista (correcciones 11-14, tarea 6).
 */
class ResultadoSinConsultasTest extends TestCase
{
    use ConsentimientosTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarConsentimientos();
        view()->share('errors', new ViewErrorBag);

        $reservado = $this->tipoConsentimiento($this->ciamVallecas, 'atencion_vvg', 'Atención por violencia de género', [
            [['tipo' => 'siempre'], RolOtorgante::Persona, false],
        ], ['reservado' => true]);
        $this->requisito($reservado->id);
        $this->requisito($this->tipoDatos->id);
    }

    /** TF-CON-54 — Pintar el resultado no lanza consultas, y el reservado sigue sin nombrarse a quien no ve la HS. [negativo] */
    #[Test]
    public function tf_con_54_sin_consultas_y_reservado_sin_nombre(): void
    {
        $paraAux = $this->verificar($this->auxVallecas);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $html = $this->pintar($paraAux);
        DB::disableQueryLog();

        $this->assertSame([], DB::getQueryLog());
        $this->assertStringContainsString(e(VerificadorConsentimiento::DESCRIPCION_RESERVADA), $html);
        $this->assertStringNotContainsString('violencia de género', $html);
        $this->assertStringContainsString(e($this->tipoDatos->nombre), $html);

        $this->assertStringContainsString('violencia de género', $this->pintar($this->verificar($this->psicologaVallecas)));
    }

    /** TF-CON-55 — El mínimo de la justificación que se pinta es el de la constante. */
    #[Test]
    public function tf_con_55_minimo_desde_la_constante(): void
    {
        $html = $this->pintar($this->verificar($this->psicologaVallecas));

        $this->assertStringContainsString('(mínimo '.VerificadorRequisitos::MINIMO_JUSTIFICACION.' caracteres)', $html);
    }

    private function requisito(int $tipoId): void
    {
        RequisitoAccion::create([
            'accion' => AccionRequisito::DarCita,
            'ambito_tipo' => AmbitoRequisito::Centro,
            'ambito_id' => $this->ciamVallecas->id,
            'tipo_requisito' => VerificadorConsentimiento::CLAVE,
            'parametros' => ['tipo_id' => $tipoId],
            'nivel' => NivelRequisito::Salvable,
            'activo' => true,
        ]);
    }

    private function verificar(User $usuario): ResultadoVerificacion
    {
        $this->actingAs($usuario);

        return app(VerificadorRequisitos::class)->verificar(new ContextoAccion(AccionRequisito::DarCita, $this->ciamVallecas, $usuario), $this->nina);
    }

    private function pintar(ResultadoVerificacion $resultado): string
    {
        return Blade::render('<x-requisitos::resultado :resultado="$resultado" />', ['resultado' => $resultado]);
    }
}
