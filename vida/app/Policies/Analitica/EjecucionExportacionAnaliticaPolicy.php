<?php

namespace App\Policies\Analitica;

use App\Enums\Analitica\EstadoEjecucionExportacion;
use App\Models\Analitica\EjecucionExportacionAnalitica;
use App\Models\User;

class EjecucionExportacionAnaliticaPolicy
{
    public function cancelar(User $actor, EjecucionExportacionAnalitica $ejecucion): bool
    {
        return (int) $ejecucion->solicitante_id === $actor->getKey()
            && in_array($ejecucion->estado, [
                EstadoEjecucionExportacion::Pendiente,
                EstadoEjecucionExportacion::Preparacion,
                EstadoEjecucionExportacion::Preparada,
            ], true);
    }
}
