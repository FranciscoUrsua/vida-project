<?php

namespace App\Policies\Analitica;

use App\Enums\Analitica\EstadoPerfilExportacion;
use App\Models\Analitica\PerfilExportacion;
use App\Models\User;

class PerfilExportacionPolicy
{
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
