<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class DemoResetCommand extends Command
{
    protected $signature = 'demo:reset {--world= : Nombre del mundo YAML (sin extensión)}';

    protected $description = 'Reset antiguo deshabilitado hasta disponer del reemplazo desde una instantánea limpia.';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Este comando NO puede ejecutarse en entorno de producción.');

            return self::FAILURE;
        }

        $this->error('El reset está temporalmente deshabilitado. El reemplazo global requerirá una instantánea limpia. '
            .'Para añadir un mundo aditivo, usa php artisan demo:load --world=<mundo>.');

        return self::FAILURE;
    }
}
