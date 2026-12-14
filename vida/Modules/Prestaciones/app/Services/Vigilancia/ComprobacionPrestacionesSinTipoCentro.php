<?php

namespace Modules\Prestaciones\Services\Vigilancia;

use App\Services\Sistema\ComprobacionVigilancia;
use App\Services\Sistema\FalloVigilancia;
use Modules\Prestaciones\Models\Prestacion;

/** Prestaciones activas que no se ofrecen en ningún centro (P8). La huella es la lista. */
final class ComprobacionPrestacionesSinTipoCentro implements ComprobacionVigilancia
{
    public function comprobar(): ?FalloVigilancia
    {
        $sinTipo = Prestacion::activas()->whereDoesntHave('tiposCentro')->orderBy('nombre')
            ->get(['id', 'nombre'])
            ->map(fn (Prestacion $prestacion): string => "{$prestacion->nombre} (#{$prestacion->id})")
            ->all();

        if ($sinTipo === []) {
            return null;
        }

        return new FalloVigilancia(
            'prestaciones_sin_tipo_centro',
            'hay prestaciones activas sin ningún tipo de centro',
            'Prestaciones activas que no se ofrecen en ningún centro ('.count($sinTipo).'): '.implode(' · ', $sinTipo).'. '
                .'Asignarles los tipos de centro en el backoffice (Prestaciones) o desactivarlas.',
            md5(implode("\n", $sinTipo)),
        );
    }
}
