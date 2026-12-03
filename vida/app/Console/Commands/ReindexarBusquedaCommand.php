<?php

namespace App\Console\Commands;

use App\Models\Ciudadano;
use App\Services\Busqueda\IndiceBusquedaCiudadanos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Rehace el índice de búsqueda ciego (B15 de los bloqueantes de la 1.0), de todas las personas o
 * de una. Idempotente; sirve para la carga inicial y para rotar `VIDA_INDICE_BUSQUEDA_CLAVE`.
 */
class ReindexarBusquedaCommand extends Command
{
    protected $signature = 'busqueda:reindexar {ciudadano? : Id de una persona}';

    protected $description = 'Rehace el índice de búsqueda de personas (todas o una)';

    public function handle(IndiceBusquedaCiudadanos $indice): int
    {
        $consulta = Ciudadano::withoutGlobalScopes()->withTrashed()->orderBy('id');
        if ($this->argument('ciudadano') !== null) {
            $consulta->whereKey((int) $this->argument('ciudadano'));
        }

        $total = 0;
        $consulta->chunkById(200, function ($personas) use ($indice, &$total): void {
            foreach ($personas as $persona) {
                $indice->indexar($persona);
                $total++;
            }
        });

        // Sin huérfanas (personas borradas de la tabla, si las hubiera)
        if ($this->argument('ciudadano') === null) {
            DB::table(IndiceBusquedaCiudadanos::TABLA)
                ->whereNotIn('ciudadano_id', Ciudadano::withoutGlobalScopes()->withTrashed()->select('id'))
                ->delete();
        }

        $this->info("Personas reindexadas: {$total}.");

        return self::SUCCESS;
    }
}
