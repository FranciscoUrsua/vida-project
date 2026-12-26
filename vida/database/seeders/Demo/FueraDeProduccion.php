<?php

namespace Database\Seeders\Demo;

use App\Services\Mundos\RechazoOperacionMundosException;

/**
 * Los constructores de mundos crean usuarios y datos de prueba: en producción se niegan en el
 * propio servicio, no solo en el comando que los llama, porque también se invocan desde
 * Filament, `db:seed --class` o un test. Mismo criterio que `SoloFueraDeProduccion`.
 */
final class FueraDeProduccion
{
    public static function exigir(string $quien): void
    {
        if (app()->isProduction()) {
            throw new RechazoOperacionMundosException("{$quien} crea datos de demo o de prueba y no se ejecuta en producción.");
        }
    }
}
