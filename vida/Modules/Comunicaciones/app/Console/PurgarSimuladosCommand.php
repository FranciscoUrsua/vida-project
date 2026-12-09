<?php

namespace Modules\Comunicaciones\Console;

use Illuminate\Console\Command;
use Modules\Comunicaciones\Services\PurgaSimulados;

class PurgarSimuladosCommand extends Command
{
    /** @var string */
    protected $signature = 'comunicaciones:purgar-simulados';

    /** @var string */
    protected $description = 'Borra los avisos simulados (SMS, WhatsApp) de más de 30 días de la bandeja de pruebas';

    public function handle(PurgaSimulados $purga): int
    {
        $this->info('Avisos simulados borrados: '.$purga->purgar().'.');

        return self::SUCCESS;
    }
}
