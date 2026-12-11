<?php

namespace Modules\Encuestas\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Encuestas\Models\EncuestaFolio;
use Modules\Encuestas\Models\EncuestaVersion;
use Modules\Encuestas\Policies\EncuestaFolioPolicy;
use Modules\Encuestas\Policies\EncuestaVersionPolicy;
use Modules\Encuestas\Policies\GestionRecogidaPolicy;

class EncuestasServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Encuestas';

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
        $this->loadViewsFrom(module_path($this->moduleName, 'resources/views'), 'encuestas');

        Gate::policy(EncuestaVersion::class, EncuestaVersionPolicy::class);
        Gate::policy(EncuestaFolio::class, EncuestaFolioPolicy::class);
        // Distinto del permiso `encuestas.gestionar_recogida`: Spatie resolvería antes un nombre igual
        Gate::define('encuestas-gestion-ver', [GestionRecogidaPolicy::class, 'ver']);
    }
}
