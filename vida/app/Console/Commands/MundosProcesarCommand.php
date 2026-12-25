<?php

namespace App\Console\Commands;

use App\Services\Mundos\SolicitudesMundos;
use Illuminate\Console\Command;

/** Procesa solicitudes duraderas; el planificador lo ejecuta cada minuto fuera de producción. */
class MundosProcesarCommand extends Command
{
    protected $signature = 'vida:mundos:procesar';

    protected $description = 'Procesa una solicitud administrativa de mundos pendiente.';

    public function handle(SolicitudesMundos $solicitudes): int
    {
        if (app()->isProduction()) {
            return self::FAILURE;
        }
        $solicitudes->procesar();

        return self::SUCCESS;
    }
}
