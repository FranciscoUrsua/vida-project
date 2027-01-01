<?php

namespace Modules\Intervencion\Services\Actuaciones;

use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Modules\Intervencion\Enums\TipoApunte;
use Modules\Intervencion\Enums\TipoEntrevista;
use Modules\Intervencion\Enums\VisibilidadApunte;
use Modules\Intervencion\Models\Apunte;
use Modules\Intervencion\Models\Entrevista;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\SeguimientoPlan;
use Modules\Intervencion\Services\EvaluacionObjetivosService;

/**
 * Registra entrevistas con su apunte en la Historia Social y, si se programa, el siguiente
 * seguimiento del plan con la evaluación de sus objetivos (páginas grandes, fase 5; fase 3,
 * bloque C). Es el único punto de escritura de las entrevistas de la caja de herramientas.
 *
 * Todo va en una transacción: si falla una valoración no queda ni la entrevista ni el
 * seguimiento a medias.
 */
class EntrevistaService
{
    public function __construct(private readonly EvaluacionObjetivosService $evaluacion) {}

    /**
     * Guarda la entrevista, su apunte y, si se pide, el seguimiento del plan del contexto.
     *
     * @param ContextoActuacion $contexto Historia, autor, plan en curso y cita.
     * @param TipoEntrevista $tipo Inicial, seguimiento, urgencia o informativa.
     * @param string $modalidad Presencial, telefónica, videollamada o domicilio.
     * @param string|null $notas Notas generales; también son el texto del apunte.
     * @param array{fecha_siguiente: string, valoraciones: array<int|string, string>, estados: array<int|string, string>}|null $seguimiento
     *                                                                                                                                      Siguiente seguimiento del plan del contexto con la evaluación de objetivos; null si no se programa.
     *
     * @return array{0: Entrevista, 1: SeguimientoPlan|null}
     *
     * @throws DomainException Si no puede actuar (RN-15) o una valoración no es válida.
     * @throws AuthorizationException Si programa un seguimiento de un plan que no puede editar (F3-3).
     * @throws InvalidArgumentException Si el seguimiento se pide sin plan en curso o con valores no válidos.
     */
    public function registrar(ContextoActuacion $contexto, TipoEntrevista $tipo, string $modalidad, ?string $notas, ?array $seguimiento = null): array
    {
        $contexto->exigirActuacion();
        $centro = $contexto->centro();

        $plan = null;
        if ($seguimiento !== null) {
            $plan = $contexto->planId !== null ? PlanDeIntervencion::withoutGlobalScopes()->find($contexto->planId) : null;
            if ($plan === null) {
                throw new InvalidArgumentException('No hay un plan en curso en el que programar el seguimiento.');
            }
            // Registrar seguimientos es editar el plan (F3-3)
            Gate::forUser($contexto->autor)->authorize('update', $plan);
        }

        return DB::transaction(function () use ($contexto, $tipo, $modalidad, $notas, $seguimiento, $plan, $centro): array {
            $entrevista = Entrevista::create([
                'historia_id' => $contexto->historia->id,
                'profesional_id' => $contexto->autor->id,
                'centro_id' => $centro?->id,
                'atribucion_centro' => $centro === null ? 'desconocida' : 'registrada',
                'cita_id' => $contexto->cita?->id,
                'plan_intervencion_id' => $contexto->planId,
                'fecha_hora' => now()->toDateTimeString(),
                'modalidad' => $modalidad,
                'tipo' => $tipo,
                'notas_generales' => $notas ?: null,
                'estado' => 'realizada',
            ]);

            Apunte::create($contexto->datosApunte() + [
                'tipo' => TipoApunte::Entrevista,
                'apuntable_type' => Entrevista::class,
                'apuntable_id' => $entrevista->id,
                'contenido' => $notas ?: null,
                'visibilidad' => VisibilidadApunte::Profesionales,
            ]);

            // $plan solo existe si se pidió el seguimiento (se comprueba antes de la transacción)
            if ($seguimiento === null) {
                return [$entrevista, null];
            }

            return [$entrevista, $this->evaluacion->registrarSeguimiento(
                $plan,
                ['entrevista_id' => $entrevista->id, 'fecha_siguiente_seguimiento' => $seguimiento['fecha_siguiente']],
                $seguimiento['valoraciones'],
                $seguimiento['estados'],
                $contexto->autor,
            )];
        });
    }
}
