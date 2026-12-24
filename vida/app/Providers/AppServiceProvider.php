<?php

namespace App\Providers;

use App\Http\Middleware\ExigirCambioContrasena;
use App\Models\Ciudadano;
use App\Models\UnidadOrganizativa;
use App\Models\UsuarioUo;
use App\Observers\IndiceBusquedaObserver;
use App\Policies\BackofficePolicy;
use App\Services\AmbitoUsuario;
use App\Services\Auditoria\AuditarAutenticacion;
use App\Services\Auth\LimiteIntentosAcceso;
use App\Services\Geocodificacion\ParserDireccion;
use App\Services\Mundos\BarreraEscrituras;
use App\Services\Mundos\ExclusionOperaciones;
use App\Services\Sistema\Comprobaciones\ComprobacionAntivirus;
use App\Services\Sistema\Comprobaciones\ComprobacionCallejero;
use App\Services\Sistema\Comprobaciones\ComprobacionColaFallidos;
use App\Services\Sistema\Comprobaciones\ComprobacionDisco;
use App\Services\Sistema\Comprobaciones\ComprobacionHerramientasPdf;
use App\Services\Sistema\Comprobaciones\ComprobacionPlanificador;
use App\Services\Sistema\ComprobacionVigilancia;
use App\Services\Sistema\VigilanciaSistema;
use App\Support\Errores\AvisoExcepcionDominio;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Component;
use Livewire\Livewire;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\TipoCentro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Organizacion\Services\IdentidadMunicipio;
use Throwable;

/**
 * Proveedor de servicios de la aplicación: registra el cálculo del ámbito de
 * los usuarios y su invalidación, y el proveedor de autenticación que deja
 * fuera a los usuarios desactivados (RN-20).
 */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ExclusionOperaciones::class);
        $this->app->singleton(BarreraEscrituras::class);
        $this->app->scoped(AmbitoUsuario::class);
        $this->app->scoped(CentroDeUsuario::class);

        // El código postal que reconoce el parser es el de la provincia del municipio configurado (tarea 3.5)
        $this->app->bind(ParserDireccion::class, fn () => new ParserDireccion(substr(app(IdentidadMunicipio::class)->codigoIne(), 0, 2) ?: null));

        // Las comprobaciones de infraestructura; las de dominio las registra su módulo
        $this->app->tag([
            ComprobacionPlanificador::class,
            ComprobacionColaFallidos::class,
            ComprobacionCallejero::class,
            ComprobacionAntivirus::class,
            ComprobacionHerramientasPdf::class,
            ComprobacionDisco::class,
        ], ComprobacionVigilancia::ETIQUETA);
        $this->app->when(VigilanciaSistema::class)->needs('$comprobaciones')->giveTagged(ComprobacionVigilancia::ETIQUETA);
    }

    public function boot(): void
    {
        $this->app->make(BarreraEscrituras::class)->registrar();
        // El ámbito se cachea por petición: cualquier cambio de adscripciones, organigrama,
        // centros o UO funcional de un tipo lo invalida para que no quede desfasado (RN-13)
        // (CentroDeUsuario olvida lo suyo a la vez que AmbitoUsuario)
        $olvidar = fn () => $this->app->make(AmbitoUsuario::class)->olvidar();
        foreach ([UsuarioUo::class, UnidadOrganizativa::class, Centro::class, TipoCentro::class] as $modelo) {
            $modelo::saved($olvidar);
            $modelo::deleted($olvidar);
        }
        $olvidarCentroActivo = fn () => $this->app->make(CentroDeUsuario::class)->olvidar();
        PerfilHorarioProfesional::saved($olvidarCentroActivo);
        PerfilHorarioProfesional::deleted($olvidarCentroActivo);

        // B15: índice de búsqueda ciego de nombres y fecha de nacimiento
        Ciudadano::observe(IndiceBusquedaObserver::class);

        $this->registrarHabilidadesBackoffice();

        // L5: inicios de sesión, intentos fallidos y cierres quedan en audits
        Event::subscribe(AuditarAutenticacion::class);
        Event::subscribe(LimiteIntentosAcceso::class);

        // B2: las acciones Livewire de una página vuelven a pasar por el cambio obligatorio
        Livewire::addPersistentMiddleware([ExigirCambioContrasena::class]);

        // RN-20: un usuario desactivado no inicia sesión ni conserva la que tenía abierta.
        // Al filtrar en el proveedor vale para el login, la sesión, «recordarme» y Filament.
        Auth::provider('eloquent_activos', fn (Application $app, array $config) => (new EloquentUserProvider($app['hash'], $config['model']))
            ->withQuery(fn ($query) => $query->whereNull('desactivado_en')));

        // R-03: una regla de negocio incumplida en una acción Livewire o Filament se avisa con su
        // mensaje y conserva el formulario, en vez de llevar a una pantalla de error
        \Livewire\on('exception', function (Component $componente, Throwable $excepcion, callable $detener): void {
            app(AvisoExcepcionDominio::class)->manejar($componente, $excepcion, $detener);
        });
    }

    /**
     * Registra las habilidades de Gate de las superficies del backoffice sin modelo propio
     * (`BackofficePolicy`).
     */
    private function registrarHabilidadesBackoffice(): void
    {
        foreach (BackofficePolicy::HABILIDADES as $habilidad => $metodo) {
            Gate::define($habilidad, [BackofficePolicy::class, $metodo]);
        }
    }
}
