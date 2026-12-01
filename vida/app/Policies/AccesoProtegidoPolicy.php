<?php

namespace App\Policies;

use App\Models\AccesoProtegido;
use App\Models\HistoriaSocial;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Modules\Centro\Models\Centro;

/**
 * Quién resuelve las solicitudes de acceso a personas de colectivos protegidos (RN-18).
 *
 * Resuelve el director vigente del centro de la persona, si tiene cuenta; sin director, la
 * supervisión adscrita directamente a la UO del centro. Nadie resuelve la suya. Es la regla que
 * tenía `ResolucionAccesoProtegido`, movida aquí sin cambios (autorización solo en policies,
 * Fase 1). El nombramiento de director como fuente de la autoridad es lo que pregunta D-1
 * (DS-2026-12-01-09).
 */
class AccesoProtegidoPolicy
{
    /**
     * Si el usuario puede aprobar o denegar la solicitud: es resolutor y no es la suya.
     *
     * @param User $usuario
     * @param AccesoProtegido $acceso
     *
     * @return bool
     */
    public function resolver(User $usuario, AccesoProtegido $acceso): bool
    {
        return $acceso->usuario_id !== $usuario->id
            && $acceso->solicitante_id !== $usuario->id
            && $this->resolutores($acceso->ciudadano_id)->contains('id', $usuario->id);
    }

    /**
     * Usuarios que resuelven las solicitudes sobre una persona (y reciben su aviso).
     *
     * @param int $ciudadanoId
     *
     * @return Collection<int, User>
     */
    public function resolutores(int $ciudadanoId): Collection
    {
        $uoId = HistoriaSocial::withoutGlobalScope(AmbitoUoScope::class)
            ->where('ciudadano_id', $ciudadanoId)
            ->where('estado', '!=', 'cerrada')
            ->latest()
            ->first()
            ?->unidad_organizativa_id;

        if ($uoId === null) {
            return new Collection;
        }

        // Pendiente D-1 (DS-2026-12-01-09): director vigente del centro, si tiene cuenta de usuario
        $centro = Centro::where('unidad_organizativa_id', $uoId)->first();
        $profesionalDirector = $centro?->directorActivo()?->profesional_id;
        if ($profesionalDirector !== null) {
            $director = User::where('profesional_id', $profesionalDirector)->get();
            if ($director->isNotEmpty()) {
                return $director;
            }
        }

        // Sin director: supervisión adscrita directamente a la UO del centro
        return User::role('supervision')
            ->whereHas('adscripcionesVigentes', fn ($q) => $q->where('unidad_organizativa_id', $uoId))
            ->get();
    }
}
