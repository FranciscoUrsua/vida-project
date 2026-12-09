<?php

namespace Modules\Escalas\Providers;

use Illuminate\Support\ServiceProvider;

class EscalasServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Escalas';

    public function register(): void {}

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
    }
}
