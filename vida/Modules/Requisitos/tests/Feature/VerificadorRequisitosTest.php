<?php

namespace Modules\Requisitos\Tests\Feature;

use App\Models\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use LogicException;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\EstadoVerificacion;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Exceptions\JustificacionRequeridaException;
use Modules\Requisitos\Exceptions\RequisitoNoCumplidoException;
use Modules\Requisitos\Models\RequisitoJustificacion;
use Modules\Requisitos\Services\VerificadorRequisitos;
use Modules\Requisitos\Support\Condicion;
use Modules\Requisitos\Support\ContextoAccion;
use Modules\Requisitos\Tests\Concerns\RequisitosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Motor de requisitos (TF-CON-09 a 14): ámbitos, suma y nivel, datos ausentes, excepciones,
 * justificación y bloqueantes; y la auditoría de lo que no cumple, también si la acción se deshace.
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class VerificadorRequisitosTest extends TestCase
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

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** TF-CON-09 — Ámbitos: cuenta el centro de la actividad, no el del profesional. */
    #[Test]
    public function tf_con_09_ambitos_del_motor(): void
    {
        $tallerVallecas = $this->actividadEn($this->ciamVallecas, 'Taller de Vallecas');
        $tallerUsera = $this->actividadEn($this->ciamUsera, 'Taller de Usera');
        $tallerNorte = $this->actividadEn($this->cssNorte, 'Taller del Norte');
        $accion = AccionRequisito::InscribirActividad;

        $global = $this->requisito($accion, AmbitoRequisito::Global, null, 'cumple');
        $tipo = $this->requisito($accion, AmbitoRequisito::TipoCentro, $this->tipoCiam->id, 'cumple');
        $centro = $this->requisito($accion, AmbitoRequisito::Centro, $this->ciamVallecas->id, 'cumple');
        $actividad = $this->requisito($accion, AmbitoRequisito::Actividad, $tallerVallecas->id, 'cumple');
        // De otra acción: nunca aplica a la inscripción
        $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Global, null, 'no_cumple');

        $ids = fn ($taller, $usuario) => $this->verificador
            ->requisitosAplicables(ContextoAccion::paraActividad($taller, $usuario), $this->nina)->pluck('id')->all();

        $this->assertSame([$global->id, $tipo->id, $centro->id, $actividad->id], $ids($tallerVallecas, $this->psicologaVallecas));
        $this->assertSame([$global->id, $tipo->id], $ids($tallerUsera, $this->psicologaVallecas));
        $this->assertSame([$global->id], $ids($tallerNorte, $this->psicologaVallecas));
        $this->assertSame([$global->id, $tipo->id, $centro->id, $actividad->id], $ids($tallerVallecas, $this->coordIgualdad));
    }

    /** TF-CON-10 — Los requisitos se suman y manda el nivel más estricto. */
    #[Test]
    public function tf_con_10_suma_y_nivel_mas_estricto(): void
    {
        $salvable = $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Global, null, 'no_cumple', NivelRequisito::Salvable);
        $bloqueante = $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Centro, $this->ciamVallecas->id, 'no_cumple', NivelRequisito::Bloqueante);

        $resultado = $this->verificador->verificar($this->contextoCita(), $this->nina);

        $this->assertSame(NivelRequisito::Bloqueante, $resultado->nivel());
        $this->assertSame(EstadoVerificacion::NoCumple, $resultado->estado());
        $this->assertEqualsCanonicalizing([$salvable->id, $bloqueante->id], array_map(fn ($d) => $d->requisito->id, $resultado->fallidos()));
    }

    /** TF-CON-11 — Si falta el dato de la condición, el requisito aplica y no se puede comprobar. */
    #[Test]
    public function tf_con_11_condicion_con_dato_ausente_aplica(): void
    {
        $requisito = $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Global, null, 'cumple', condicion: Condicion::edadMenorQue(18));

        $this->assertSame([$requisito->id], $this->verificador->requisitosAplicables($this->contextoCita(), $this->sinFecha)->pluck('id')->all());
        $this->assertSame([], $this->verificador->requisitosAplicables($this->contextoCita(), $this->ana)->pluck('id')->all());

        $resultado = $this->verificador->verificar($this->contextoCita(), $this->sinFecha);
        $this->assertSame(EstadoVerificacion::Indeterminado, $resultado->detalles[0]->resultado->estado);
        $this->assertSame(EstadoVerificacion::Indeterminado, $resultado->estado());
        $this->assertTrue($resultado->bloquea());
    }

    /** TF-CON-12 — Una excepción en el tipo da indeterminado, y el log no lleva datos de la persona. [negativo] */
    #[Test]
    public function tf_con_12_excepcion_en_un_tipo(): void
    {
        $registros = [];
        Log::listen(function (MessageLogged $m) use (&$registros): void {
            $registros[] = $m->message.json_encode($m->context);
        });
        $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Global, null, 'excepcion');

        $resultado = $this->verificador->verificar($this->contextoCita(), $this->nina);

        $this->assertSame(EstadoVerificacion::Indeterminado, $resultado->detalles[0]->resultado->estado);
        $this->assertNotSame(EstadoVerificacion::Cumple, $resultado->estado());
        $this->assertNotEmpty($registros);
        foreach ($registros as $registro) {
            $this->assertStringNotContainsString((string) $this->nina->nombre, $registro);
            $this->assertStringNotContainsString('RuntimeException: Fallo', $registro);
        }
    }

    /** TF-CON-13 — Salvable: sin justificación o con menos de 20 caracteres no sigue; con ella, queda vinculada e inmutable. [negativo] */
    #[Test]
    public function tf_con_13_justificacion(): void
    {
        $requisito = $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Global, null, 'no_cumple', NivelRequisito::Salvable);
        $ctx = $this->contextoCita();

        foreach ([null, '', str_repeat('a', 19)] as $texto) {
            $this->assertThrows(fn () => $this->verificador->exigir($ctx, $this->nina, $texto), JustificacionRequeridaException::class);
        }

        $justificacion = 'Urgencia: la familia no puede volver otro día.';
        $resultado = $this->verificador->exigir($ctx, $this->nina, $justificacion);
        $sujeto = $this->actividadEn($this->ciamVallecas, 'Lo creado con la acción');
        $this->verificador->registrarJustificaciones($resultado, $sujeto);

        $guardada = RequisitoJustificacion::sole();
        $this->assertSame($requisito->id, $guardada->requisito_accion_id);
        $this->assertSame($this->nina->id, $guardada->ciudadano_id);
        $this->assertTrue($guardada->sujeto->is($sujeto));
        $this->assertSame($justificacion, $guardada->texto);
        $this->assertSame($this->ciamVallecas->id, $guardada->centro_id);

        $this->assertThrows(fn () => $guardada->update(['texto' => 'Otro texto cualquiera, más largo']), LogicException::class);
        $this->assertThrows(fn () => DB::transaction(fn () => DB::table('requisito_justificaciones')->where('id', $guardada->id)->update(['usuario_id' => $this->admin->id])), QueryException::class);
        $this->assertThrows(fn () => DB::transaction(fn () => DB::table('requisito_justificaciones')->where('id', $guardada->id)->delete()), QueryException::class);
    }

    /** TF-CON-14 — Un bloqueante no se salta, sea quien sea y con o sin justificación. [negativo] */
    #[Test]
    public function tf_con_14_bloqueante_sin_excepcion(): void
    {
        $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Global, null, 'no_cumple', NivelRequisito::Bloqueante);

        foreach ([$this->psicologaVallecas, $this->directoraVallecas, $this->admin] as $usuario) {
            foreach ([null, 'Justificación larga de sobra para cualquier caso'] as $texto) {
                $this->assertThrows(fn () => $this->verificador->exigir($this->contextoCita($usuario), $this->nina, $texto), RequisitoNoCumplidoException::class);
            }
        }
    }

    /** Los avisos dejan seguir; sin requisitos, todo cumple. */
    #[Test]
    public function avisos_y_sin_requisitos(): void
    {
        $this->assertSame(EstadoVerificacion::Cumple, $this->verificador->exigir($this->contextoCita(), $this->nina)->estado());

        $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Global, null, 'no_cumple', NivelRequisito::Aviso);
        $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Global, null, 'aviso', NivelRequisito::Bloqueante);

        $resultado = $this->verificador->exigir($this->contextoCita(), $this->nina);
        $this->assertSame(EstadoVerificacion::CumpleConAviso, $resultado->estado());
        $this->assertFalse($resultado->bloquea());
    }

    /** RN-09 — Lo que no cumple queda en la auditoría de la persona, aunque la acción se deshaga (DS-2026-12-11-02, 5). */
    #[Test]
    public function la_auditoria_sobrevive_al_rollback(): void
    {
        $requisito = $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::Global, null, 'no_cumple', NivelRequisito::Bloqueante);

        try {
            DB::transaction(fn () => $this->verificador->exigir($this->contextoCita(), $this->nina));
        } catch (RequisitoNoCumplidoException) {
        }

        $auditoria = Audit::where('accion', 'verificacion_requisito')->sole();
        $this->assertSame($this->nina->id, $auditoria->ciudadano_id);
        $this->assertSame($this->psicologaVallecas->id, $auditoria->user_id);
        $this->assertSame($requisito->id, $auditoria->auditable_id);
        $this->assertSame('no_cumple', $auditoria->contexto['estado']);
    }
}
