<?php

namespace Modules\Consentimientos\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Policies\TipoConsentimientoPolicy;

class ConsentimientosServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Consentimientos';

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
        $this->loadViewsFrom(module_path($this->moduleName, 'resources/views'), 'consentimientos');

        Gate::policy(TipoConsentimiento::class, TipoConsentimientoPolicy::class);
    }
}
