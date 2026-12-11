<?php

namespace Modules\Encuestas\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\Encuestas\Http\Livewire\GestionRecogidaPage;
use Modules\Encuestas\Http\Livewire\GrabarEncuestaPage;
use Modules\Encuestas\Http\Livewire\ImprimirEncuestasPage;
use Modules\Encuestas\Http\Middleware\EncuestasActivas;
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
        $this->loadRoutesFrom(module_path($this->moduleName, 'routes/web.php'));
        $this->app['router']->aliasMiddleware('encuestas.activas', EncuestasActivas::class);

        Livewire::component('encuestas.imprimir-encuestas-page', ImprimirEncuestasPage::class);
        Livewire::component('encuestas.grabar-encuesta-page', GrabarEncuestaPage::class);
        Livewire::component('encuestas.gestion-recogida-page', GestionRecogidaPage::class);

        Gate::policy(EncuestaVersion::class, EncuestaVersionPolicy::class);
        Gate::policy(EncuestaFolio::class, EncuestaFolioPolicy::class);
        // Distinto del permiso `encuestas.gestionar_recogida`: Spatie resolvería antes un nombre igual
        Gate::define('encuestas-gestion-ver', [GestionRecogidaPolicy::class, 'ver']);
        Gate::define('encuestas-gestion-usar', [GestionRecogidaPolicy::class, 'usar']);
        Gate::define('encuestas-recoger', [EncuestaFolioPolicy::class, 'recogerEnCentroActivo']);
    }
}
