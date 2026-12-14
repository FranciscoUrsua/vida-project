<?php

namespace Modules\Ciudadania\Providers;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\Ciudadania\Http\Livewire\ActividadesPersona;
use Modules\Ciudadania\Http\Livewire\AltaCiudadano;
use Modules\Ciudadania\Http\Livewire\CabeceraPersonaPage;
use Modules\Ciudadania\Http\Livewire\ConvivientesPadron;
use Modules\Ciudadania\Http\Livewire\DomicilioCallejero;
use Modules\Ciudadania\Http\Livewire\FichaCiudadanoPage;
use Modules\Ciudadania\Http\Livewire\ProteccionPersona;
use Modules\Ciudadania\Http\Livewire\RelacionesPersona;
use Modules\Ciudadania\Http\Livewire\TutelaEntidadPublicaForm;
use Modules\Ciudadania\Http\Livewire\UnidadConvivenciaPanel;
use Modules\Ciudadania\Services\MotorMatching;

/**
 * Provider del módulo Ciudadanía.
 *
 * Registra migraciones, vistas, rutas, servicios y componentes Livewire
 * del módulo de alta y gestión del expediente ciudadano.
 */
class CiudadaniaServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Ciudadania';

    public function register(): void
    {
        $this->app->singleton(MotorMatching::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));

        $this->loadViewsFrom(module_path($this->moduleName, 'resources/views'), 'ciudadania');

        $this->loadRoutesFrom(module_path($this->moduleName, 'routes/web.php'));

        Livewire::component('ciudadania.alta-ciudadano', AltaCiudadano::class);
        Livewire::component('ciudadania.ficha-ciudadano-page', FichaCiudadanoPage::class);
        Livewire::component('ciudadania.cabecera-persona-page', CabeceraPersonaPage::class);
        Livewire::component('ciudadania.domicilio-callejero', DomicilioCallejero::class);
        Livewire::component('ciudadania.actividades-persona', ActividadesPersona::class);
        Livewire::component('ciudadania.proteccion-persona', ProteccionPersona::class);
        Livewire::component('ciudadania.relaciones-persona', RelacionesPersona::class);
        Livewire::component('ciudadania.tutela-entidad-publica-form', TutelaEntidadPublicaForm::class);
        Livewire::component('ciudadania.unidad-convivencia-panel', UnidadConvivenciaPanel::class);
        Livewire::component('ciudadania.convivientes-padron', ConvivientesPadron::class);
    }
}
