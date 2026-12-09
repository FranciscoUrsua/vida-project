<?php

namespace Modules\Organizacion\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Organizacion\Services\ConfiguracionService;

/**
 * Provider del módulo Organizacion.
 *
 * Registra el ConfiguracionService como singleton para que
 * la caché sea compartida en toda la petición.
 */
class OrganizacionServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Organizacion';

    public function register(): void
    {
        $this->app->singleton(ConfiguracionService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
    }
}
