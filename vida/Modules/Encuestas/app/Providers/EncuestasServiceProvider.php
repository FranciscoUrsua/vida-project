<?php

namespace Modules\Encuestas\Providers;

use Illuminate\Support\ServiceProvider;

class EncuestasServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Encuestas';

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
        $this->loadViewsFrom(module_path($this->moduleName, 'resources/views'), 'encuestas');
    }
}
