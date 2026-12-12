<?php

namespace Modules\Consentimientos\Support;

use App\Models\User;
use App\Services\AmbitoUsuario;
use Illuminate\Database\Eloquent\Builder;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\Servicio;
use Modules\Consentimientos\Models\TipoConsentimiento;

/**
 * Centros y servicios de un usuario como propietarios de tipos (RN-16): los que tienen su UO en el
 * ámbito del usuario, directamente o por una UO superior (DS-2026-12-11-02, D2).
 */
class PropietariosDeUsuario
{
    public function __construct(private readonly AmbitoUsuario $ambito) {}

    public function incluye(User $usuario, TipoConsentimiento $tipo): bool
    {
        return in_array($tipo->propietario->unidad_organizativa_id, $this->ambito->uoIds($usuario), true);
    }

    /**
     * @param Builder<TipoConsentimiento> $tipos
     *
     * @return Builder<TipoConsentimiento>
     */
    public function restringir(Builder $tipos, User $usuario): Builder
    {
        $uos = $this->ambito->uoIds($usuario);

        return $tipos->where(fn (Builder $q) => $q
            ->where(fn (Builder $c) => $c->where('propietario_type', Centro::class)
                ->whereIn('propietario_id', Centro::whereIn('unidad_organizativa_id', $uos)->select('id')))
            ->orWhere(fn (Builder $s) => $s->where('propietario_type', Servicio::class)
                ->whereIn('propietario_id', Servicio::whereIn('unidad_organizativa_id', $uos)->select('id'))));
    }
}
