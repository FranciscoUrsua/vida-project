<?php

namespace App\Console\Commands;

use App\Services\Mundos\DestinoMundos;
use Illuminate\Console\Command;

/** Muestra la identidad y huella que el administrador usa para habilitar un destino no productivo. */
class MundosDestinoCommand extends Command
{
    protected $signature = 'vida:mundos:destino';

    protected $description = 'Identifica el destino real para la certificación administrativa del entorno desechable.';

    public function handle(DestinoMundos $destino): int
    {
        if (app()->isProduction()) {
            return self::FAILURE;
        }
        $this->line(json_encode($destino->identidad(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $this->info('VIDA_MUNDOS_DESTINO='.$destino->huella());

        return self::SUCCESS;
    }
}
