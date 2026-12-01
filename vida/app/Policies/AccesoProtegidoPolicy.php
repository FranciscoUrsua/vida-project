<?php

namespace App\Policies;

use App\Models\AccesoProtegido;
use App\Models\HistoriaSocial;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Quién resuelve las solicitudes de acceso a personas de colectivos protegidos (RN-18).
 *
 * Resuelve quien tiene `colectivo_protegido.aprobar_acceso` y está adscrito directamente a la
 * UO del centro de la persona (la supervisión del centro); con varios, cualquiera de ellos, y
 * todos reciben el aviso. Nadie resuelve la suya. El nombramiento de director no cuenta: es un
 * dato informativo del centro (D-1, DS-2026-12-01-09). Restricción de dominio crítica (RN-18):
 * la supervisión de una UO superior, que tiene el centro en su ámbito solo por descendencia,
 * no resuelve.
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

        // Adscripción directa a la UO del centro (no el ámbito por descendencia)
        return User::permission('colectivo_protegido.aprobar_acceso')
            ->whereHas('adscripcionesVigentes', fn ($q) => $q->where('unidad_organizativa_id', $uoId))
            ->get();
    }
}
