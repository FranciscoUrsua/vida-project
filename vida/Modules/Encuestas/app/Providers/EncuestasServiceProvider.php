<?php

namespace Modules\Encuestas\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Encuestas\Models\EncuestaVersion;
use Modules\Encuestas\Policies\EncuestaVersionPolicy;

class EncuestasServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Encuestas';

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
        $this->loadViewsFrom(module_path($this->moduleName, 'resources/views'), 'encuestas');

        Gate::policy(EncuestaVersion::class, EncuestaVersionPolicy::class);
    }
}
