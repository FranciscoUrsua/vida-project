<?php

namespace App\Console\Commands;

use App\Services\Sistema\VigilanciaSistema;
use Illuminate\Console\Command;

/**
 * Lo lanza cron.d cada hora, no el planificador (`deploy/cron.d/vida`): así puede avisar de que
 * el planificador está parado.
 */
class VigilarSistemaCommand extends Command
{
    /** @var string */
    protected $signature = 'sistema:vigilar';

    /** @var string */
    protected $description = 'Comprueba planificador, cola, callejero, clamd, qpdf/gs, disco, centros y catálogos mínimos, y avisa a adm_sistema de los fallos nuevos';

    public function handle(VigilanciaSistema $vigilancia): int
    {
        $fallos = $vigilancia->comprobar();
        $avisados = $vigilancia->avisar($fallos);

        if ($fallos === []) {
            $this->info('Todo en orden.');

            return self::SUCCESS;
        }

        foreach ($fallos as $fallo) {
            $this->error("{$fallo->titulo}: {$fallo->detalle}");
        }
        $this->line("Avisos nuevos a adm_sistema: {$avisados}.");

        return self::FAILURE;
    }
}
