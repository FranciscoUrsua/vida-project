<?php

namespace App\Services\Analitica;

use App\Enums\AccionAuditEnum;
use App\Enums\Analitica\EstadoEjecucionExportacion;
use App\Enums\Analitica\EstadoPerfilExportacion;
use App\Jobs\Analitica\IniciarEjecucionExportacionAnalitica;
use App\Models\Analitica\EjecucionExportacionAnalitica;
use App\Models\Analitica\PerfilExportacion;
use App\Models\Analitica\PerfilExportacionVersion;
use App\Models\Api\PerfilAnonimizacion;
use App\Models\User;
use App\Services\AuditService;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SolicitudExportacionAnaliticaService
{
    public function __construct(private readonly AuditService $auditoria) {}

    /** @param array<array-key, mixed> $unidadesOrganizativas */
    public function solicitar(
        PerfilExportacion $perfil,
        User $solicitante,
        User $actorServicio,
        string $tipoAmbito,
        array $unidadesOrganizativas,
        ?DateTimeImmutable $desde,
        ?DateTimeImmutable $hasta,
    ): EjecucionExportacionAnalitica {
        $version = $perfil->versionActual();
        if ($version === null) {
            throw ValidationException::withMessages(['perfil' => 'El perfil autorizado no tiene versión vigente.']);
        }
        $this->validarSolicitud($version, $tipoAmbito, $unidadesOrganizativas, $desde, $hasta);
        $this->validarActoresYPerfil($perfil, $solicitante, $actorServicio, $tipoAmbito, $unidadesOrganizativas);

        return DB::transaction(function () use ($perfil, $solicitante, $actorServicio, $tipoAmbito, $unidadesOrganizativas, $desde, $hasta, $version): EjecucionExportacionAnalitica {
            $perfilBloqueado = PerfilExportacion::query()->lockForUpdate()->findOrFail($perfil->getKey());
            $versionVigente = $perfilBloqueado->versionActual();
            if ($perfilBloqueado->estado !== EstadoPerfilExportacion::Activo || $versionVigente?->isNot($version)) {
                throw ValidationException::withMessages(['perfil' => 'El perfil cambió durante la solicitud.']);
            }
            $this->validarActoresYPerfil($perfilBloqueado, $solicitante, $actorServicio, $tipoAmbito, $unidadesOrganizativas);

            $ejecucion = (new EjecucionExportacionAnalitica)->forceFill([
                'identificador' => (string) Str::uuid(),
                'perfil_version_id' => $version->getKey(),
                'solicitante_id' => $solicitante->getKey(),
                'actor_servicio_id' => $actorServicio->getKey(),
                'estado' => EstadoEjecucionExportacion::Pendiente,
                'tipo_ambito' => $tipoAmbito,
                'unidades_organizativas' => array_values(array_unique($unidadesOrganizativas)),
                'desde' => $desde,
                'hasta' => $hasta,
            ]);
            $ejecucion->save();

            $this->auditoria->registrarEvento(AccionAuditEnum::Crear, $solicitante, $ejecucion, [
                'evento' => 'exportacion_solicitada',
                'perfil_version_id' => $version->getKey(),
                'tipo_ambito' => $tipoAmbito,
                'unidades' => count($unidadesOrganizativas),
            ]);
            IniciarEjecucionExportacionAnalitica::dispatch($ejecucion->getKey())->afterCommit();

            return $ejecucion;
        });
    }

    public function iniciar(int $ejecucionId): EjecucionExportacionAnalitica
    {
        return DB::transaction(function () use ($ejecucionId): EjecucionExportacionAnalitica {
            $ejecucion = EjecucionExportacionAnalitica::query()->lockForUpdate()->findOrFail($ejecucionId);
            if ($ejecucion->estado !== EstadoEjecucionExportacion::Pendiente) {
                return $ejecucion;
            }

            $version = $ejecucion->perfilVersion;
            $perfil = $version?->perfil;
            $solicitante = $ejecucion->solicitante;
            $actorServicio = $ejecucion->actorServicio;
            if ($version === null || $perfil === null || $solicitante === null || $actorServicio === null
                || $perfil->version_actual !== $version->numero_version
                || $perfil->estado !== EstadoPerfilExportacion::Activo
                || ! $version->autorizacion()->exists()
                || ! $this->perfilTecnicoVigente($version)
                || $solicitante->estaDesactivado()
                || $actorServicio->estaDesactivado()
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
                'corte' => now(),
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
    }

    /** @param array<array-key, mixed> $unidadesOrganizativas */
    private function validarSolicitud(
        PerfilExportacionVersion $version,
        string $tipoAmbito,
        array $unidadesOrganizativas,
        ?DateTimeImmutable $desde,
        ?DateTimeImmutable $hasta,
    ): void {
        $configuracion = $version->configuracion;
        $ambito = $configuracion['ambito'] ?? [];
        $idsAutorizados = $ambito['ids'] ?? null;
        $valido = $tipoAmbito === 'global'
            ? ($ambito['tipo'] ?? null) === 'global' && $unidadesOrganizativas === []
            : ($tipoAmbito === 'uo'
                && ($ambito['tipo'] ?? null) === 'uo'
                && is_array($idsAutorizados)
                && array_is_list($idsAutorizados)
                && collect($idsAutorizados)->every(fn (mixed $id): bool => is_int($id) && $id > 0)
                && $unidadesOrganizativas !== []
                && count(array_unique($unidadesOrganizativas)) === count($unidadesOrganizativas)
                && collect($unidadesOrganizativas)->every(fn (mixed $id): bool => is_int($id) && $id > 0)
                && array_diff($unidadesOrganizativas, $idsAutorizados) === []);
        $intervaloInvalido = ($desde === null) !== ($hasta === null)
            || ($desde !== null && $hasta !== null && $desde >= $hasta);
        if (! $valido || $intervaloInvalido) {
            throw ValidationException::withMessages(['ambito' => 'La solicitud queda fuera del ámbito autorizado o el intervalo es inválido.']);
        }
    }

    /** @param array<array-key, mixed> $unidadesOrganizativas */
    private function validarActoresYPerfil(
        PerfilExportacion $perfil,
        User $solicitante,
        User $actorServicio,
        string $tipoAmbito,
        array $unidadesOrganizativas,
    ): void {
        if ($perfil->estado !== EstadoPerfilExportacion::Activo
            || ! $perfil->versionActual()?->autorizacion()->exists()
            || ! $this->perfilTecnicoVigente($perfil->versionActual())
            || $solicitante->estaDesactivado()
            || $actorServicio->estaDesactivado()) {
            throw ValidationException::withMessages(['perfil' => 'El perfil o sus actores no están vigentes.']);
        }
        Gate::forUser($solicitante)->authorize('solicitarEnAmbito', [$perfil, $tipoAmbito, $unidadesOrganizativas]);
        Gate::forUser($actorServicio)->authorize('ejecutar', $perfil);
    }

    private function perfilTecnicoVigente(?PerfilExportacionVersion $version): bool
    {
        $id = $version?->configuracion['perfil_anonimizacion_id'] ?? null;
        $versionTecnica = $version?->configuracion['perfil_anonimizacion_version'] ?? null;

        return is_int($id) && is_int($versionTecnica)
            && PerfilAnonimizacion::query()->activos()->whereKey($id)->where('version', $versionTecnica)->exists();
    }
}
