<?php

namespace App\Services\Analitica;

use App\Enums\AccionAuditEnum;
use App\Enums\Analitica\EstadoEjecucionExportacion;
use App\Exceptions\Analitica\FalloTransitorioPreparacionAnalitica;
use App\Jobs\Analitica\IniciarEjecucionExportacionAnalitica;
use App\Models\Analitica\EjecucionExportacionAnalitica;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EjecutorExportacionAnalitica
{
    private const INTENTOS_MAXIMOS = 3;

    public function __construct(
        private readonly AuditService $auditoria,
        private readonly PreparadorConjuntosAnaliticos $preparador,
        private readonly CustodiaResultadoExportacionAnalitica $custodia,
    ) {}

    public function iniciar(int $ejecucionId): EjecucionExportacionAnalitica
    {
        $ejecucion = DB::transaction(function () use ($ejecucionId): EjecucionExportacionAnalitica {
            $ejecucion = EjecucionExportacionAnalitica::query()->lockForUpdate()->findOrFail($ejecucionId);
            if ($ejecucion->estado !== EstadoEjecucionExportacion::Pendiente) {
                return $ejecucion;
            }

            $version = $ejecucion->perfilVersion;
            $perfil = $version?->perfil;
            $solicitante = $ejecucion->solicitante;
            $actorServicio = $ejecucion->actorServicio;
            if ($version === null || $perfil === null || $solicitante === null || $actorServicio === null
                || ! VerificadorVigenciaExportacionAnalitica::perfilYActoresVigentes($perfil, $solicitante, $actorServicio, $version, true)
                || ! Gate::forUser($solicitante)->allows('solicitarEnAmbito', [
                    $perfil,
                    $ejecucion->tipo_ambito,
                    $ejecucion->unidades_organizativas,
                ])
                || ! Gate::forUser($actorServicio)->allows('ejecutar', $perfil)) {
                $ejecucion->forceFill([
                    'estado' => EstadoEjecucionExportacion::Cancelada,
                    'codigo_resultado' => 'autorizacion_no_vigente',
                    'finalizada_en' => now(),
                ])->save();
                if ($actorServicio !== null) {
                    $this->auditoria->registrarEvento(AccionAuditEnum::Editar, $actorServicio, $ejecucion, [
                        'evento' => 'exportacion_cancelada_por_autorizacion',
                        'perfil_version_id' => $version?->getKey(),
                    ]);
                }

                return $ejecucion->refresh();
            }

            $ejecucion->forceFill([
                'estado' => EstadoEjecucionExportacion::Preparacion,
                'corte' => $ejecucion->corte ?? now(),
                'intentos' => $ejecucion->intentos + 1,
                'iniciada_en' => now(),
            ])->save();
            $this->auditoria->registrarEvento(AccionAuditEnum::Editar, $actorServicio, $ejecucion, [
                'evento' => 'exportacion_preparacion_iniciada',
                'perfil_version_id' => $version->getKey(),
                'intento' => $ejecucion->intentos,
            ]);

            return $ejecucion->refresh();
        });

        if ($ejecucion->estado !== EstadoEjecucionExportacion::Preparacion) {
            return $ejecucion;
        }

        return $this->prepararEjecucion($ejecucion);
    }

    private function prepararEjecucion(EjecucionExportacionAnalitica $ejecucion): EjecucionExportacionAnalitica
    {
        $objetoCustodiado = null;
        try {
            $version = $ejecucion->perfilVersion;
            $solicitante = $ejecucion->solicitante;
            $actorServicio = $ejecucion->actorServicio;
            $configuracion = $version === null ? [] : $version->configuracion;
            $codigos = [];
            foreach ($configuracion['conjuntos'] ?? [] as $conjunto) {
                $campos = is_string($conjunto) ? ($configuracion['campos'][$conjunto] ?? null) : null;
                if (is_array($campos)) {
                    array_push($codigos, ...array_column($campos, 'codigo'));
                }
            }
            $codigos = array_values(array_unique($codigos));
            $evaluacion = $configuracion['evaluacion'] ?? [];
            if ($version === null || $solicitante === null || $actorServicio === null
                || ! is_array($evaluacion['poblacion'] ?? null)
                || ! is_array($evaluacion['cuasi_identificadores'] ?? null)) {
                throw ValidationException::withMessages(['perfil' => 'La ejecución no conserva un contexto íntegro.']);
            }

            $contexto = new ContextoLecturaAnalitica(
                $solicitante,
                $actorServicio,
                $version,
                $ejecucion->tipo_ambito,
                $ejecucion->unidades_organizativas,
                $ejecucion->desde,
                $ejecucion->hasta,
                $ejecucion->corte ?? now()->toDateTimeImmutable(),
                $configuracion['limites']['filas_maximas'] ?? 0,
                $evaluacion['poblacion'],
                $codigos,
                $evaluacion['cuasi_identificadores'],
            );
            $preparados = $this->preparador->preparar($version, $contexto);
            $caducidad = $configuracion['caducidad_segundos'] ?? null;
            if (! is_int($caducidad) || $caducidad < 1) {
                throw ValidationException::withMessages(['perfil' => 'La caducidad de la ejecución no es válida.']);
            }
            $custodia = $this->custodia->guardar($ejecucion, $preparados, $caducidad);
            $objetoCustodiado = $custodia['resultado_objeto'];

            $resultado = DB::transaction(function () use ($ejecucion, $version, $custodia, $preparados): EjecucionExportacionAnalitica {
                $bloqueada = EjecucionExportacionAnalitica::query()->lockForUpdate()->findOrFail($ejecucion->getKey());
                if ($bloqueada->estado !== EstadoEjecucionExportacion::Preparacion) {
                    return $bloqueada;
                }
                $perfil = $version->perfil;
                $solicitanteActual = User::query()->find($bloqueada->solicitante_id);
                $actorServicioActual = User::query()->find($bloqueada->actor_servicio_id);
                if ($perfil === null || $solicitanteActual === null || $actorServicioActual === null
                    || ! VerificadorVigenciaExportacionAnalitica::perfilYActoresVigentes($perfil, $solicitanteActual, $actorServicioActual, $version, true)) {
                    throw ValidationException::withMessages(['perfil' => 'El perfil cambió durante la preparación.']);
                }
                VerificadorVigenciaExportacionAnalitica::validarActoresYPerfil(
                    $perfil,
                    $solicitanteActual,
                    $actorServicioActual,
                    $bloqueada->tipo_ambito,
                    $bloqueada->unidades_organizativas,
                );
                $bloqueada->forceFill([
                    ...$custodia,
                    'estado' => EstadoEjecucionExportacion::Preparada,
                    'codigo_resultado' => 'preparacion_completada',
                    'finalizada_en' => now(),
                ])->save();
                $this->auditoria->registrarEvento(AccionAuditEnum::Editar, $actorServicioActual, $bloqueada, [
                    'evento' => 'exportacion_preparada',
                    'perfil_version_id' => $version->getKey(),
                    'intento' => $bloqueada->intentos,
                    'filas' => collect($preparados)->sum(fn (ConjuntoPreparadoAnalitico $conjunto): int => count($conjunto->filas)),
                ]);

                return $bloqueada->refresh();
            });
            if ($resultado->estado !== EstadoEjecucionExportacion::Preparada) {
                $this->custodia->eliminar($objetoCustodiado);
            }

            return $resultado;
        } catch (\Throwable $excepcion) {
            if ($objetoCustodiado !== null) {
                try {
                    $this->custodia->retirarPreparacion($ejecucion, $objetoCustodiado);
                } catch (\Throwable) {
                    // La reconciliación conserva y vuelve a intentar limpiar la referencia opaca.
                }
            }

            return DB::transaction(function () use ($ejecucion, $excepcion): EjecucionExportacionAnalitica {
                $bloqueada = EjecucionExportacionAnalitica::query()->lockForUpdate()->findOrFail($ejecucion->getKey());
                if ($bloqueada->estado !== EstadoEjecucionExportacion::Preparacion) {
                    return $bloqueada;
                }
                $autorizacionRevocada = $excepcion instanceof AuthorizationException;
                $falloValidacion = $excepcion instanceof ValidationException;
                $reintentar = ! $autorizacionRevocada && ! $falloValidacion
                    && $bloqueada->intentos < self::INTENTOS_MAXIMOS
                    && $this->esFalloTransitorio($excepcion);
                $codigo = $autorizacionRevocada ? 'autorizacion_no_vigente'
                    : ($falloValidacion ? 'preparacion_rechazada'
                        : ($reintentar ? 'reintento_programado' : 'fallo_tecnico'));
                $bloqueada->forceFill([
                    'estado' => $autorizacionRevocada
                        ? EstadoEjecucionExportacion::Cancelada
                        : ($reintentar ? EstadoEjecucionExportacion::Pendiente : EstadoEjecucionExportacion::Fallida),
                    'codigo_resultado' => $codigo,
                    'finalizada_en' => $reintentar ? null : now(),
                ])->save();
                $this->auditoria->registrarEvento(AccionAuditEnum::Editar, $bloqueada->actorServicio, $bloqueada, [
                    'evento' => $autorizacionRevocada ? 'exportacion_cancelada_por_autorizacion'
                        : ($reintentar ? 'exportacion_reintento_programado' : 'exportacion_preparacion_fallida'),
                    'codigo' => $codigo,
                    'intento' => $bloqueada->intentos,
                ]);

                if ($reintentar) {
                    $espera = $bloqueada->intentos === 1 ? 30 : 120;
                    IniciarEjecucionExportacionAnalitica::dispatch($bloqueada->getKey())
                        ->delay(now()->addSeconds($espera))
                        ->afterCommit();
                }

                return $bloqueada->refresh();
            });
        }
    }

    private function esFalloTransitorio(\Throwable $excepcion): bool
    {
        for ($causa = $excepcion; $causa !== null; $causa = $causa->getPrevious()) {
            if ($causa instanceof FalloTransitorioPreparacionAnalitica) {
                return true;
            }
            if ($causa instanceof \PDOException) {
                $estado = (string) $causa->getCode();
                if (str_starts_with($estado, '08') || str_starts_with($estado, '40') || str_starts_with($estado, 'HYT')) {
                    return true;
                }
            }
        }

        return false;
    }
}
