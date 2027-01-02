<?php

namespace App\Policies\Analitica;

use App\Enums\Analitica\EstadoPerfilExportacion;
use App\Models\Analitica\PerfilExportacion;
use App\Models\User;
use App\Services\AmbitoUsuario;

class PerfilExportacionPolicy
{
    public function solicitar(User $actor, PerfilExportacion $perfil): bool
    {
        return $actor->can('exportacion.solicitar')
            && $perfil->estado === EstadoPerfilExportacion::Activo
            && $perfil->versionActual()?->autorizacion()->exists() === true;
    }

    /** @param array<array-key, mixed> $unidadesOrganizativas */
    public function solicitarEnAmbito(User $actor, PerfilExportacion $perfil, string $tipoAmbito, array $unidadesOrganizativas): bool
    {
        if (! $this->solicitar($actor, $perfil)) {
            return false;
        }

        $ambitoPerfil = $perfil->versionActual()?->configuracion['ambito'] ?? [];
        if ($tipoAmbito === 'global') {
            return $actor->can('exportacion.ambito_global')
                && ($ambitoPerfil['tipo'] ?? null) === 'global'
                && $unidadesOrganizativas === [];
        }
        if ($tipoAmbito !== 'uo' || ($ambitoPerfil['tipo'] ?? null) !== 'uo'
            || $unidadesOrganizativas === []
            || count(array_unique($unidadesOrganizativas)) !== count($unidadesOrganizativas)
            || ! collect($unidadesOrganizativas)->every(fn (mixed $id): bool => is_int($id) && $id > 0)) {
            return false;
        }

        $idsPerfil = $ambitoPerfil['ids'] ?? null;
        if (! is_array($idsPerfil) || ! array_is_list($idsPerfil)) {
            return false;
        }
        $idsActor = app(AmbitoUsuario::class)->uoIds($actor);

        return array_diff($unidadesOrganizativas, $idsPerfil) === []
            && array_diff($unidadesOrganizativas, $idsActor) === [];
    }

    public function ejecutar(User $actor, PerfilExportacion $perfil): bool
    {
        return $actor->can('exportacion.ejecutar')
            && ! $actor->estaDesactivado()
            && $perfil->estado === EstadoPerfilExportacion::Activo
            && $perfil->versionActual()?->autorizacion()->exists() === true;
    }

    public function crear(User $actor): bool
    {
        return $actor->can('exportacion.perfil_configurar');
    }

    public function configurar(User $actor, PerfilExportacion $perfil): bool
    {
        return $actor->can('exportacion.perfil_configurar')
            && $perfil->estado !== EstadoPerfilExportacion::Sustituido;
    }

    public function solicitarAutorizacion(User $actor, PerfilExportacion $perfil): bool
    {
        return $this->configurar($actor, $perfil)
            && in_array($perfil->estado, [EstadoPerfilExportacion::Borrador, EstadoPerfilExportacion::PendienteAutorizacion], true);
    }

    public function autorizar(User $actor, PerfilExportacion $perfil): bool
    {
        $version = $perfil->versionActual();

        return $actor->can('exportacion.perfil_autorizar')
            && $perfil->estado === EstadoPerfilExportacion::PendienteAutorizacion
            && $version !== null
            && $version->configurador_id !== $actor->id
            && ! $version->autorizacion()->exists();
    }

    public function suspender(User $actor, PerfilExportacion $perfil): bool
    {
        return $actor->can('exportacion.perfil_suspender')
            && in_array($perfil->estado, [EstadoPerfilExportacion::Activo, EstadoPerfilExportacion::PendienteAutorizacion], true);
    }

    public function sustituir(User $actor, PerfilExportacion $perfil, PerfilExportacion $sustituto): bool
    {
        return $actor->can('exportacion.perfil_suspender')
            && $perfil->isNot($sustituto)
            && $perfil->estado !== EstadoPerfilExportacion::Sustituido
            && $sustituto->estado === EstadoPerfilExportacion::Activo;
    }
}
