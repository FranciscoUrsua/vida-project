<?php

namespace App\Services\Sistema\Comprobaciones;

use App\Models\Callejero\CallejeroImportacion;
use App\Services\Geocodificacion\GeocodificadorService;
use App\Services\Sistema\ComprobacionVigilancia;
use App\Services\Sistema\FalloVigilancia;

final class ComprobacionCallejero implements ComprobacionVigilancia
{
    public function comprobar(): ?FalloVigilancia
    {
        $maximo = (int) config('sistema.vigilancia.callejero_dias');
        $ultima = CallejeroImportacion::query()->latest('importado_en')->first();

        if ($ultima === null) {
            // Antes de la primera importación solo importa si ya se geocodifica con el callejero.
            if (! GeocodificadorService::usaCallejeroLocal()) {
                return null;
            }

            return new FalloVigilancia(
                'callejero',
                'el callejero no se actualiza',
                'El geocodificador es el callejero, pero no consta ninguna importación. Lanzar php artisan callejero:importar.',
            );
        }

        $dias = (int) floor($ultima->importado_en->diffInDays(now(), true));
        if ($dias <= $maximo) {
            return null;
        }

        return new FalloVigilancia(
            'callejero',
            'el callejero no se actualiza',
            "La última importación del callejero es de hace {$dias} días ({$ultima->importado_en->format('d/m/Y')}, "
                ."versión {$ultima->version}); se importa cada semana. Ver la salida de php artisan callejero:importar.",
            (string) $ultima->id,
        );
    }
}
