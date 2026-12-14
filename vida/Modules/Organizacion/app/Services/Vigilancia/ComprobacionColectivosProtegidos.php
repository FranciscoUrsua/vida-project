<?php

namespace Modules\Organizacion\Services\Vigilancia;

use App\Services\Sistema\ComprobacionVigilancia;
use App\Services\Sistema\FalloVigilancia;
use Modules\Organizacion\Models\ColectivoProtegido;

/** P8 del cierre de la 1.0 (`DS-2026-12-07-03`, `DS-2026-12-09-07`). */
final class ComprobacionColectivosProtegidos implements ComprobacionVigilancia
{
    public function comprobar(): ?FalloVigilancia
    {
        if (ColectivoProtegido::activos()->exists()) {
            return null;
        }

        return new FalloVigilancia(
            'colectivos_protegidos',
            'no hay ningún colectivo protegido activo',
            'Sin un colectivo protegido activo no se puede marcar a nadie como persona protegida. '
                .'Activar o crear uno en el backoffice (Colectivos protegidos).',
        );
    }
}
