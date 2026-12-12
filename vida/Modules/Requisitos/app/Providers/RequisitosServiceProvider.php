<?php

namespace Modules\Requisitos\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Requisitos\Policies\RequisitoAccionPolicy;
use Modules\Requisitos\Services\RegistroTiposRequisito;

class RequisitosServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Requisitos';

    public function register(): void
    {
        // Los módulos registran sus tipos al arrancar: un único registro por aplicación
        $this->app->singleton(RegistroTiposRequisito::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
        $this->loadViewsFrom(module_path($this->moduleName, 'resources/views'), 'requisitos');
        Blade::anonymousComponentPath(module_path($this->moduleName, 'resources/views/components'), 'requisitos');

        Gate::policy(RequisitoAccion::class, RequisitoAccionPolicy::class);
    }
}
