<?php

namespace Modules\Atencion\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\Atencion\Http\Livewire\AtencionesPersona;
use Modules\Atencion\Models\RegistroAtencion;
use Modules\Atencion\Policies\RegistroAtencionPolicy;

/**
 * Provider del módulo Atención.
 *
 * Registra migraciones, vistas, la policy del modelo RegistroAtencion y el componente de las
 * atenciones de la persona en su ficha.
 */
class AtencionServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Atencion';

    public function register(): void {}

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
        $this->loadViewsFrom(module_path($this->moduleName, 'resources/views'), 'atencion');

        // Atenciones de la persona en su ficha (páginas grandes, fase 5)
        Livewire::component('atencion.atenciones-persona', AtencionesPersona::class);

        Gate::policy(RegistroAtencion::class, RegistroAtencionPolicy::class);
    }
}
