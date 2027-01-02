<?php

namespace App\Services\Analitica;

use App\Enums\AccionAuditEnum;
use App\Enums\Analitica\EstadoEjecucionExportacion;
use App\Enums\Analitica\EstadoPerfilExportacion;
use App\Jobs\Analitica\IniciarEjecucionExportacionAnalitica;
use App\Models\Analitica\EjecucionExportacionAnalitica;
use App\Models\Analitica\PerfilExportacion;
use App\Models\Analitica\PerfilExportacionVersion;
use App\Models\User;
use App\Services\AuditService;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SolicitudExportacionAnaliticaService
{
    public function __construct(
        private readonly AuditService $auditoria,
        private readonly EjecutorExportacionAnalitica $ejecutor,
        private readonly CustodiaResultadoExportacionAnalitica $custodia,
    ) {}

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
        VerificadorVigenciaExportacionAnalitica::validarActoresYPerfil($perfil, $solicitante, $actorServicio, $tipoAmbito, $unidadesOrganizativas);

        return DB::transaction(function () use ($perfil, $solicitante, $actorServicio, $tipoAmbito, $unidadesOrganizativas, $desde, $hasta, $version): EjecucionExportacionAnalitica {
            $perfilBloqueado = PerfilExportacion::query()->lockForUpdate()->findOrFail($perfil->getKey());
            $versionVigente = $perfilBloqueado->versionActual();
            if ($perfilBloqueado->estado !== EstadoPerfilExportacion::Activo || $versionVigente?->isNot($version)) {
                throw ValidationException::withMessages(['perfil' => 'El perfil cambió durante la solicitud.']);
            }
            VerificadorVigenciaExportacionAnalitica::validarActoresYPerfil($perfilBloqueado, $solicitante, $actorServicio, $tipoAmbito, $unidadesOrganizativas);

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
        return $this->ejecutor->iniciar($ejecucionId);
    }

    public function cancelar(int $ejecucionId, User $actor): EjecucionExportacionAnalitica
    {
        return DB::transaction(function () use ($ejecucionId, $actor): EjecucionExportacionAnalitica {
            $ejecucion = EjecucionExportacionAnalitica::query()->lockForUpdate()->findOrFail($ejecucionId);
            Gate::forUser($actor)->authorize('cancelar', $ejecucion);

            if ($ejecucion->resultado_objeto !== null) {
                $this->custodia->eliminar($ejecucion->resultado_objeto);
            }
            $ejecucion->forceFill([
                'estado' => EstadoEjecucionExportacion::Cancelada,
                'codigo_resultado' => 'cancelada_por_solicitante',
                'finalizada_en' => now(),
                'resultado_objeto' => null,
                'resultado_clave_cifrada' => null,
                'resultado_id_clave_maestra' => null,
                'resultado_sha256' => null,
                'resultado_bytes' => null,
                'resultado_expira_en' => null,
            ])->save();
            $this->auditoria->registrarEvento(AccionAuditEnum::Editar, $actor, $ejecucion, [
                'evento' => 'exportacion_cancelada_por_solicitante',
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
        $valido = VerificadorVigenciaExportacionAnalitica::ambitoDentroDeVersion($configuracion, $tipoAmbito, $unidadesOrganizativas)
            && ($tipoAmbito !== 'uo' || (is_array($idsAutorizados)
                && collect($idsAutorizados)->every(fn (mixed $id): bool => is_int($id) && $id > 0)
                && $unidadesOrganizativas !== []
                && count(array_unique($unidadesOrganizativas)) === count($unidadesOrganizativas)
                && collect($unidadesOrganizativas)->every(fn (mixed $id): bool => is_int($id) && $id > 0)));
        $intervaloInvalido = ($desde === null) !== ($hasta === null)
            || ($desde !== null && $hasta !== null && $desde >= $hasta);
        if (! $valido || $intervaloInvalido) {
            throw ValidationException::withMessages(['ambito' => 'La solicitud queda fuera del ámbito autorizado o el intervalo es inválido.']);
        }
    }
}
