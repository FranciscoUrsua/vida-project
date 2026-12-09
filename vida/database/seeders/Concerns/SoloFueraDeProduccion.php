<?php

namespace Database\Seeders\Concerns;

use RuntimeException;

/**
 * Seeder de desarrollo o de prueba (tipo «c» del runbook de datos iniciales): con `APP_ENV=production`
 * se niega antes de crear nada (cierre de la 1.0, fase 3). Producción se carga con
 * `DatosInicialesSeeder`. Intercepta `__invoke`, por donde pasan `db:seed --class` y `$this->call()`.
 */
trait SoloFueraDeProduccion
{
    /**
     * @param array<string, mixed> $parameters
     */
    public function __invoke(array $parameters = []): mixed
    {
        if (app()->isProduction()) {
            throw new RuntimeException(static::class.' es un seeder de desarrollo y no se ejecuta en producción. '
                .'Los datos iniciales de producción se cargan con: php artisan db:seed --class=DatosInicialesSeeder --force');
        }

        return parent::__invoke($parameters);
    }
}
