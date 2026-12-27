<?php

namespace Database\Seeders\Demo;

use App\Models\Ciudadano;
use Modules\Centro\Services\Asignacion\AsignacionCentroService;
use Modules\Centro\Services\Asignacion\ResolucionCentroService;

/**
 * Centro por domicilio de una persona recién creada por un mundo (DS-2026-12-26-06), como al abrir
 * su historia en la aplicación: con una dirección normalizada y un centro inequívoco se asigna; si
 * no, queda en la bandeja de asignaciones pendientes y el mundo sigue.
 *
 * Solo se llama al crear a la persona: una recarga del mundo no asigna ni reasigna a nadie.
 */
final class CentroPorDomicilio
{
    public static function asignar(Ciudadano $ciudadano): void
    {
        $servicio = app(AsignacionCentroService::class);
        foreach (app(ResolucionCentroService::class)->tiposPorDomicilio() as $tipo) {
            $servicio->asignarPorDireccion($ciudadano, $tipo, auth()->user());
        }
    }
}
