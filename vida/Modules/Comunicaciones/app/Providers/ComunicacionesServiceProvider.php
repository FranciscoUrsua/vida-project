<?php

namespace Modules\Comunicaciones\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Comunicaciones\Console\ProbarCanalCommand;
use Modules\Comunicaciones\Console\PurgarSimuladosCommand;
use Modules\Comunicaciones\Enums\CanalAviso;
use Modules\Comunicaciones\Enums\EstadoEnvio;
use Modules\Comunicaciones\Models\EnvioAviso;
use Modules\Comunicaciones\Notifications\AvisoNotification;
use Modules\Comunicaciones\Services\Comunicaciones;

class ComunicacionesServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Comunicaciones';

    public function register(): void
    {
        $this->app->singleton(Comunicaciones::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
        $this->loadViewsFrom(module_path($this->moduleName, 'resources/views'), 'comunicaciones');

        if ($this->app->runningInConsole()) {
            $this->commands([ProbarCanalCommand::class, PurgarSimuladosCommand::class]);
        }

        // El correo que Laravel ha entregado al servidor de correo queda como enviado
        Event::listen(NotificationSent::class, function (NotificationSent $evento): void {
            if ($evento->notification instanceof AvisoNotification && $evento->notification->canal === CanalAviso::Correo) {
                EnvioAviso::whereKey($evento->notification->envioId)->update(['estado' => EstadoEnvio::Enviado->value, 'enviado_en' => now()]);
            }
        });

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('comunicaciones:purgar-simulados')->dailyAt('03:40');
        });
    }
}
