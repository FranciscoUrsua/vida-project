<?php

namespace App\Services\Analitica;

use App\Enums\Analitica\EstadoPerfilExportacion;
use App\Models\Analitica\PerfilExportacion;
use App\Models\Analitica\PerfilExportacionVersion;
use App\Models\Api\PerfilAnonimizacion;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class VerificadorVigenciaExportacionAnalitica
{
    /** @param array<array-key, mixed> $unidadesOrganizativas */
    public static function validarActoresYPerfil(
        PerfilExportacion $perfil,
        User $solicitante,
        User $actorServicio,
        string $tipoAmbito,
        array $unidadesOrganizativas,
    ): void {
        if (! self::perfilYActoresVigentes($perfil, $solicitante, $actorServicio)) {
            throw ValidationException::withMessages(['perfil' => 'El perfil o sus actores no están vigentes.']);
        }
        Gate::forUser($solicitante)->authorize('solicitarEnAmbito', [$perfil, $tipoAmbito, $unidadesOrganizativas]);
        Gate::forUser($actorServicio)->authorize('ejecutar', $perfil);
    }

    public static function perfilTecnico(?PerfilExportacionVersion $version): ?PerfilAnonimizacion
    {
        $id = $version?->configuracion['perfil_anonimizacion_id'] ?? null;
        $versionTecnica = $version?->configuracion['perfil_anonimizacion_version'] ?? null;
        if (! is_int($id) || ! is_int($versionTecnica)) {
            return null;
        }

        return PerfilAnonimizacion::buscarVigente($id, $versionTecnica);
    }

    public static function perfilYActoresVigentes(
        PerfilExportacion $perfil,
        User $solicitante,
        User $actorServicio,
        ?PerfilExportacionVersion $versionEsperada = null,
        bool $compararVersionActual = false,
        bool $validarPerfilTecnico = true,
    ): bool {
        $version = $versionEsperada ?? $perfil->versionActual();

        return $perfil->estado === EstadoPerfilExportacion::Activo
            && $version !== null
            && (! $compararVersionActual || $perfil->version_actual === $version->numero_version)
            && $version->autorizacion()->exists()
            && (! $validarPerfilTecnico || self::perfilTecnico($version) !== null)
            && ! $solicitante->estaDesactivado()
            && ! $actorServicio->estaDesactivado();
    }

    /**
     * @param array<string, mixed> $configuracion
     * @param array<array-key, mixed> $unidadesOrganizativas
     */
    public static function ambitoDentroDeVersion(
        array $configuracion,
        string $tipoAmbito,
        array $unidadesOrganizativas,
    ): bool {
        $ambito = $configuracion['ambito'] ?? [];
        $idsAutorizados = $ambito['ids'] ?? null;

        return $tipoAmbito === 'global'
            ? ($ambito['tipo'] ?? null) === 'global' && $unidadesOrganizativas === []
            : ($tipoAmbito === 'uo'
                && ($ambito['tipo'] ?? null) === 'uo'
                && is_array($idsAutorizados)
                && array_is_list($idsAutorizados)
                && array_diff($unidadesOrganizativas, $idsAutorizados) === []);
    }
}
