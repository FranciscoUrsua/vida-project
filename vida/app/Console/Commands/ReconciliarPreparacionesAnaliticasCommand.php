<?php

namespace App\Console\Commands;

use App\Services\Analitica\ReconciliadorPreparacionesAnaliticas;
use Illuminate\Console\Command;
use Throwable;

class ReconciliarPreparacionesAnaliticasCommand extends Command
{
    protected $signature = 'analitica:reconciliar-preparaciones';

    protected $description = 'Recupera preparaciones analíticas interrumpidas y retira custodia incompleta.';

    public function handle(ReconciliadorPreparacionesAnaliticas $reconciliador): int
    {
        try {
            $resultado = $reconciliador->reconciliar();
        } catch (Throwable) {
            $this->error('No se pudieron reconciliar las preparaciones analíticas interrumpidas.');

            return self::FAILURE;
        }

        $this->info("Preparaciones reencoladas: {$resultado['reencoladas']}; fallidas: {$resultado['fallidas']}; objetos retirados: {$resultado['objetos_limpiados']}.");

        return self::SUCCESS;
    }
}
