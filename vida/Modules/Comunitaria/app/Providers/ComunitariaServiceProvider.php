<?php

namespace Modules\Comunitaria\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\Comunitaria\Http\Livewire\ActividadPage;
use Modules\Comunitaria\Http\Livewire\DirectorioPage;
use Modules\Comunitaria\Http\Livewire\FichaPage;
use Modules\Comunitaria\Http\Livewire\ListadoPeriodoPage;
use Modules\Comunitaria\Http\Livewire\PortadaPage;
use Modules\Comunitaria\Http\Livewire\ReunionPage;
use Modules\Comunitaria\Http\Middleware\ComunitariaActiva;
use Modules\Comunitaria\Models\ActividadComunitaria;
use Modules\Comunitaria\Models\ContactoComunitario;
use Modules\Comunitaria\Models\EntidadComunitaria;
use Modules\Comunitaria\Models\EspacioComunitario;
use Modules\Comunitaria\Models\ReunionComunitaria;
use Modules\Comunitaria\Models\VinculoComunitario;
use Modules\Comunitaria\Policies\ActividadComunitariaPolicy;
use Modules\Comunitaria\Policies\ContactoComunitarioPolicy;
use Modules\Comunitaria\Policies\EntidadComunitariaPolicy;
use Modules\Comunitaria\Policies\EspacioComunitarioPolicy;
use Modules\Comunitaria\Policies\ReunionComunitariaPolicy;
use Modules\Comunitaria\Policies\VinculoComunitarioPolicy;

/**
 * Provider del módulo Intervención comunitaria: directorio de espacios y entidades, vínculos de
 * cada centro, reuniones y actividades comunitarias sobre la agenda dinamizadora.
 *
 * Registra migraciones, vistas, rutas, policies y componentes Livewire del módulo.
 */
class ComunitariaServiceProvider extends ServiceProvider
{
    /** @var string Nombre del módulo nwidart */
    protected string $moduleName = 'Comunitaria';

    /**
     * Registra dependencias del módulo.
     *
     * @return void
     */
    public function register(): void {}

    /**
     * Carga migraciones, vistas y rutas, y registra policies y componentes del módulo.
     *
     * @return void
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
        $this->loadViewsFrom(module_path($this->moduleName, 'resources/views'), 'comunitaria');
        $this->loadRoutesFrom(module_path($this->moduleName, 'routes/web.php'));
        $this->app['router']->aliasMiddleware('comunitaria.activa', ComunitariaActiva::class);

        Livewire::component('comunitaria.portada-page', PortadaPage::class);
        Livewire::component('comunitaria.directorio-page', DirectorioPage::class);
        Livewire::component('comunitaria.ficha-page', FichaPage::class);
        Livewire::component('comunitaria.reunion-page', ReunionPage::class);
        Livewire::component('comunitaria.actividad-page', ActividadPage::class);
        Livewire::component('comunitaria.listado-periodo-page', ListadoPeriodoPage::class);

        // Alias cortos de los vinculables y contactables (paso 3.2)
        Relation::morphMap([
            'espacio_comunitario' => EspacioComunitario::class,
            'entidad_comunitaria' => EntidadComunitaria::class,
        ]);

        Gate::policy(EspacioComunitario::class, EspacioComunitarioPolicy::class);
        Gate::policy(EntidadComunitaria::class, EntidadComunitariaPolicy::class);
        Gate::policy(ContactoComunitario::class, ContactoComunitarioPolicy::class);
        Gate::policy(VinculoComunitario::class, VinculoComunitarioPolicy::class);
        Gate::policy(ReunionComunitaria::class, ReunionComunitariaPolicy::class);
        Gate::policy(ActividadComunitaria::class, ActividadComunitariaPolicy::class);

        // Usar el módulo (menú y middleware): la misma regla que ver el directorio
        Gate::define('comunitaria.usar', [EspacioComunitarioPolicy::class, 'viewAny']);
    }
}
