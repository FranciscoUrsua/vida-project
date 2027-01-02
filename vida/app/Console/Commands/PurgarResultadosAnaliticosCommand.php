<?php

namespace App\Console\Commands;

use App\Services\Analitica\CustodiaResultadoExportacionAnalitica;
use Illuminate\Console\Command;
use Throwable;

class PurgarResultadosAnaliticosCommand extends Command
{
    protected $signature = 'analitica:purgar-resultados';

    protected $description = 'Retira los resultados analíticos cifrados que han alcanzado su caducidad.';

    public function handle(CustodiaResultadoExportacionAnalitica $custodia): int
    {
        try {
            $purgados = $custodia->purgarVencidos();
        } catch (Throwable) {
            $this->error('No se pudieron purgar todos los resultados analíticos vencidos.');

            return self::FAILURE;
        }

        $this->info("Resultados analíticos purgados: {$purgados}.");

        return self::SUCCESS;
    }
}
