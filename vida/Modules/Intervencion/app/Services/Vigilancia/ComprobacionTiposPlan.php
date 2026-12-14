<?php

namespace Modules\Intervencion\Services\Vigilancia;

use App\Services\Sistema\ComprobacionVigilancia;
use App\Services\Sistema\FalloVigilancia;
use Modules\Intervencion\Models\TipoPlan;

/** Sin un tipo de plan principal activo, la Historia Social no ofrece «+ Abrir plan» (P8). */
final class ComprobacionTiposPlan implements ComprobacionVigilancia
{
    public function comprobar(): ?FalloVigilancia
    {
        if (! TipoPlan::activos()->exists()) {
            return new FalloVigilancia(
                'tipos_plan',
                'no hay ningún tipo de plan activo',
                'Sin tipos de plan activos no se puede abrir ningún plan de intervención. Activarlos en el backoffice (Tipos de plan).',
                'sin_activos',
            );
        }

        if (TipoPlan::activos()->where('es_principal', true)->exists()) {
            return null;
        }

        return new FalloVigilancia(
            'tipos_plan',
            'no hay ningún tipo de plan principal activo',
            'Ningún tipo de plan activo es el principal (el PISO): la Historia Social no ofrece «+ Abrir plan». '
                .'Marcar el principal en el backoffice (Tipos de plan).',
            'sin_principal',
        );
    }
}
