<?php

namespace Modules\Requisitos\Services;

use App\Enums\AccionAuditEnum;
use App\Models\Ciudadano;
use App\Models\User;
use App\Services\AuditService;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\EstadoVerificacion;
use Modules\Requisitos\Exceptions\JustificacionRequeridaException;
use Modules\Requisitos\Exceptions\RequisitoNoCumplidoException;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Requisitos\Models\RequisitoJustificacion;
use Modules\Requisitos\Support\ContextoAccion;
use Modules\Requisitos\Support\DetalleVerificacion;
use Modules\Requisitos\Support\EvaluadorCondicion;
use Modules\Requisitos\Support\ResultadoRequisito;
use Modules\Requisitos\Support\ResultadoVerificacion;

/**
 * Verifica los requisitos de una acción para una persona (docs/modulo-consentimientos.md §7, RN-09
 * a RN-15). Lo llama el servicio de la acción dentro de su transacción y antes de crear nada; la
 * pantalla usa `verificar()` para enseñar el resultado antes, pero solo cuenta lo que se comprueba
 * aquí. Sin estado ni caché entre peticiones.
 */
class VerificadorRequisitos
{
    public const MINIMO_JUSTIFICACION = 20;

    public function __construct(
        private readonly RegistroTiposRequisito $tipos,
        private readonly EvaluadorCondicion $condiciones,
        private readonly AuditService $auditoria,
    ) {}

    /**
     * Requisitos activos de la acción cuyo ámbito encaja con el contexto, que su tipo acepta en él y
     * cuya condición cumple la persona. Si falta un dato para saberlo, el requisito aplica (RN-10).
     *
     * @param Collection<int, RequisitoAccion>|null $activos Los activos ya cargados, si se verifican
     *                                                       muchos contextos seguidos (la ficha).
     *
     * @return Collection<int, RequisitoAccion>
     */
    public function requisitosAplicables(ContextoAccion $ctx, Ciudadano $persona, ?Collection $activos = null): Collection
    {
        $deLaAccion = $activos !== null
            ? $activos->filter(fn (RequisitoAccion $r) => $r->accion === $ctx->accion)->sortBy('id')
            : RequisitoAccion::activos()->where('accion', $ctx->accion->value)->orderBy('id')->get();

        return $deLaAccion
            ->filter(fn (RequisitoAccion $r) => $this->ambitoEncaja($r, $ctx) && $this->tipoAplica($r, $ctx) && $this->condicionAplica($r, $persona, $ctx))
            ->values();
    }

    /**
     * Evalúa todos los requisitos aplicables (RN-15). Una excepción en un tipo da indeterminado.
     *
     * @param Collection<int, RequisitoAccion>|null $activos Como en `requisitosAplicables()`.
     */
    public function verificar(ContextoAccion $ctx, Ciudadano $persona, ?Collection $activos = null): ResultadoVerificacion
    {
        $detalles = $this->requisitosAplicables($ctx, $persona, $activos)
            ->map(fn (RequisitoAccion $r) => new DetalleVerificacion($r, $this->evaluar($r, $persona, $ctx), $this->describir($r, $ctx->usuario, $persona)))
            ->all();

        return new ResultadoVerificacion($ctx, $persona, array_values($detalles));
    }

    /**
     * Verifica y deja seguir o rechaza: bloqueante sin cumplir o indeterminado → rechazo, sin
     * excepciones de rol (RN-14); solo salvables sin cumplir → hace falta una justificación de al
     * menos 20 caracteres; avisos → sigue. Todo lo que no es «cumple» queda en la auditoría.
     *
     * @throws RequisitoNoCumplidoException
     * @throws JustificacionRequeridaException
     */
    public function exigir(ContextoAccion $ctx, Ciudadano $persona, ?string $justificacion = null): ResultadoVerificacion
    {
        $resultado = $this->verificar($ctx, $persona);
        $this->auditar($resultado);

        if ($resultado->bloquea()) {
            throw new RequisitoNoCumplidoException($resultado);
        }

        if ($resultado->exigeJustificacion()) {
            $texto = trim((string) $justificacion);

            if (mb_strlen($texto) < self::MINIMO_JUSTIFICACION) {
                throw new JustificacionRequeridaException($resultado, $texto === ''
                    ? 'Hay un requisito sin cumplir: justifica por qué se hace igualmente.'
                    : 'La justificación tiene que tener al menos '.self::MINIMO_JUSTIFICACION.' caracteres.');
            }

            return $resultado->conJustificacion($texto);
        }

        return $resultado;
    }

    /**
     * La acción con su verificación, en una transacción: exige, crea y guarda las justificaciones
     * vinculadas a lo creado. La persona se busca sin `AmbitoUoScope` (aún puede no tener historia en
     * la UO del usuario), pero no si está dada de baja. Una verificación fallida queda auditada aunque
     * la transacción se deshaga (DS-2026-12-11-02, 5); dentro de otra transacción, también.
     *
     * @template T of Model
     *
     * @param Closure(): T $crear
     *
     * @return T
     *
     * @throws RequisitoNoCumplidoException
     * @throws JustificacionRequeridaException
     */
    public function ejecutar(ContextoAccion $ctx, int $ciudadanoId, ?string $justificacion, Closure $crear): Model
    {
        return DB::transaction(function () use ($ctx, $ciudadanoId, $justificacion, $crear): Model {
            $verificacion = $this->exigir($ctx, Ciudadano::sinAmbito()->findOrFail($ciudadanoId), $justificacion);
            $sujeto = $crear();
            $this->registrarJustificaciones($verificacion, $sujeto);

            return $sujeto;
        });
    }

    /**
     * Guarda la justificación de cada salvable no cumplido, vinculada a lo que se ha creado. Va en la
     * misma transacción que la acción.
     */
    public function registrarJustificaciones(ResultadoVerificacion $resultado, Model $sujeto): void
    {
        if ($resultado->justificacion === null) {
            return;
        }

        foreach ($resultado->salvablesFallidos() as $detalle) {
            RequisitoJustificacion::create([
                'requisito_accion_id' => $detalle->requisito->id,
                'accion' => $resultado->contexto->accion,
                'ciudadano_id' => $resultado->persona->id,
                'sujeto_type' => $sujeto->getMorphClass(),
                'sujeto_id' => $sujeto->getKey(),
                'texto' => $resultado->justificacion,
                'usuario_id' => $resultado->contexto->usuario->id,
                'centro_id' => $resultado->contexto->centro->id,
            ]);
        }
    }

    /** Texto del requisito para el usuario; si es reservado y no ve la Historia Social, no lo nombra (RN-13). */
    private function describir(RequisitoAccion $requisito, User $usuario, Ciudadano $persona): string
    {
        $tipo = $this->tipos->tipo($requisito->tipo_requisito);

        try {
            return $tipo?->descripcion($requisito->parametros ?? [], $usuario, $persona) ?? 'Requisito';
        } catch (\Throwable $e) {
            $this->registrarFallo($requisito, $e);

            return 'Requisito';
        }
    }

    private function ambitoEncaja(RequisitoAccion $r, ContextoAccion $ctx): bool
    {
        return match ($r->ambito_tipo) {
            AmbitoRequisito::Global => true,
            AmbitoRequisito::TipoCentro => $r->ambito_id === $ctx->tipoCentroId(),
            AmbitoRequisito::Centro => $r->ambito_id === $ctx->centro->id,
            AmbitoRequisito::TipoPlan => $ctx->tipoPlanId !== null && $r->ambito_id === $ctx->tipoPlanId,
            AmbitoRequisito::Actividad => $ctx->actividadId !== null && $r->ambito_id === $ctx->actividadId,
        };
    }

    /** Sin tipo registrado o con una excepción, aplica: la evaluación dirá indeterminado. */
    private function tipoAplica(RequisitoAccion $r, ContextoAccion $ctx): bool
    {
        $tipo = $this->tipos->tipo($r->tipo_requisito);

        try {
            return $tipo === null || $tipo->aplicaEnContexto($r->parametros ?? [], $ctx);
        } catch (\Throwable $e) {
            $this->registrarFallo($r, $e);

            return true;
        }
    }

    private function condicionAplica(RequisitoAccion $r, Ciudadano $persona, ContextoAccion $ctx): bool
    {
        try {
            $condicion = $r->condicionObjeto();

            return $condicion === null || $this->condiciones->evaluar($condicion, $persona, $ctx->fecha) !== false;
        } catch (\Throwable $e) {
            $this->registrarFallo($r, $e);

            return true;
        }
    }

    private function evaluar(RequisitoAccion $r, Ciudadano $persona, ContextoAccion $ctx): ResultadoRequisito
    {
        $tipo = $this->tipos->tipo($r->tipo_requisito);

        if ($tipo === null) {
            return ResultadoRequisito::indeterminado('No se puede comprobar este requisito.');
        }

        try {
            $condicion = $r->condicionObjeto();
            if ($condicion !== null && $this->condiciones->evaluar($condicion, $persona, $ctx->fecha) === null) {
                return ResultadoRequisito::indeterminado('Falta un dato de la persona para saber si se le exige (por ejemplo, la fecha de nacimiento).');
            }

            return $tipo->evaluar($persona, $r->parametros ?? [], $ctx);
        } catch (\Throwable $e) {
            $this->registrarFallo($r, $e);

            return ResultadoRequisito::indeterminado('No se puede comprobar este requisito.');
        }
    }

    /** Log técnico: solo el requisito y la clase de la excepción, nunca su mensaje ni datos de la persona. */
    private function registrarFallo(RequisitoAccion $r, \Throwable $e): void
    {
        Log::warning('Requisito de acción sin poder evaluarse', [
            'requisito_id' => $r->id,
            'tipo_requisito' => $r->tipo_requisito,
            'excepcion' => get_class($e),
        ]);
    }

    /**
     * Una entrada por requisito que no da «cumple» (RN-09). Si la acción se deshace, la entrada se
     * vuelve a escribir tras el rollback para que no se pierda (DS-2026-12-11-02, decisión 5).
     */
    private function auditar(ResultadoVerificacion $resultado): void
    {
        foreach ($resultado->detalles as $detalle) {
            if ($detalle->resultado->estado === EstadoVerificacion::Cumple) {
                continue;
            }

            $escribir = function () use ($resultado, $detalle, &$escribir): void {
                try {
                    $this->auditoria->registrarEventoDeCiudadano(AccionAuditEnum::VerificacionRequisito, $resultado->contexto->usuario, $resultado->persona->id, $detalle->requisito, [
                        'resumen' => "Requisito «{$resultado->contexto->accion->etiqueta()}»: {$detalle->resultado->estado->etiqueta()}",
                        'accion_requisito' => $resultado->contexto->accion->value,
                        'centro_id' => $resultado->contexto->centro->id,
                        'estado' => $detalle->resultado->estado->value,
                        'nivel' => $detalle->requisito->nivel->value,
                        'motivo' => $detalle->resultado->motivo,
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('No se pudo auditar una verificación de requisito', ['requisito_id' => $detalle->requisito->id, 'excepcion' => get_class($e)]);

                    return;
                }

                if (DB::transactionLevel() > 0) {
                    DB::afterRollBack($escribir);
                }
            };

            $escribir();
        }
    }
}
