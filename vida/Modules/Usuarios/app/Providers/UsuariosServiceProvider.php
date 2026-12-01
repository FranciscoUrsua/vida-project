<?php

namespace Modules\Usuarios\Providers;

use App\Models\AccesoProtegido;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\User;
use App\Policies\AccesoProtegidoPolicy;
use App\Policies\CiudadanoPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Usuarios\Console\Commands\ReconciliarRoles;
use Modules\Usuarios\Models\Profesional;
use Modules\Usuarios\Models\UsuarioRol;
use Modules\Usuarios\Policies\HistoriaSocialPolicy;
use Modules\Usuarios\Policies\ProfesionalPolicy;
use Modules\Usuarios\Policies\UsuarioRolPolicy;

/**
 * Provider del módulo Usuarios.
 *
 * Registra las Policies de autorización y carga las migraciones del módulo.
 */
class UsuariosServiceProvider extends ServiceProvider
{
    /**
     * Nombre del módulo.
     */
    protected string $moduleName = 'Usuarios';

    /**
     * Registra servicios en el contenedor.
     */
    public function register(): void
    {
        //
    }

    /**
     * Arranca los servicios del módulo y registra las Policies.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));

        $this->commands([
            ReconciliarRoles::class,
        ]);

        // Registrar Policies de autorización del módulo.
        // Las Policies viven aquí porque implementan el modelo de permisos de rol
        // definido en este módulo (docs/modulo-usuarios-permisos.md). La de los
        // apuntes está en Intervencion (Modules\Intervencion\Policies\ApuntePolicy).
        Gate::policy(HistoriaSocial::class, HistoriaSocialPolicy::class);
        Gate::policy(Ciudadano::class, CiudadanoPolicy::class);
        Gate::policy(AccesoProtegido::class, AccesoProtegidoPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Profesional::class, ProfesionalPolicy::class);
        Gate::policy(UsuarioRol::class, UsuarioRolPolicy::class);
    }
}
