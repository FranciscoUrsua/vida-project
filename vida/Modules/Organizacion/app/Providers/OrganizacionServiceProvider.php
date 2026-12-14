<?php

namespace Modules\Organizacion\Providers;

use App\Services\Sistema\ComprobacionVigilancia;
use Illuminate\Support\ServiceProvider;
use Modules\Organizacion\Services\ConfiguracionService;
use Modules\Organizacion\Services\Vigilancia\ComprobacionColectivosProtegidos;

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
        $this->app->tag([ComprobacionColectivosProtegidos::class], ComprobacionVigilancia::ETIQUETA);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
    }
}
