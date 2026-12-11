<?php

namespace Modules\Consentimientos\Providers;

use Illuminate\Support\ServiceProvider;

class ConsentimientosServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Consentimientos';

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
        $this->loadViewsFrom(module_path($this->moduleName, 'resources/views'), 'consentimientos');
    }
}
