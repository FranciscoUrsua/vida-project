<?php

namespace Modules\Consentimientos\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Consentimientos\Console\MantenimientoConsentimientos;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Policies\ConsentimientoPolicy;
use Modules\Consentimientos\Policies\TipoConsentimientoPolicy;
use Modules\Consentimientos\Services\VerificadorConsentimiento;
use Modules\Requisitos\Services\RegistroTiposRequisito;

class ConsentimientosServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Consentimientos';

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
        $this->loadViewsFrom(module_path($this->moduleName, 'resources/views'), 'consentimientos');

        Gate::policy(TipoConsentimiento::class, TipoConsentimientoPolicy::class);
        Gate::policy(Consentimiento::class, ConsentimientoPolicy::class);

        $this->app->make(RegistroTiposRequisito::class)->registrar($this->app->make(VerificadorConsentimiento::class));

        if ($this->app->runningInConsole()) {
            $this->commands([MantenimientoConsentimientos::class]);
        }
    }
}
