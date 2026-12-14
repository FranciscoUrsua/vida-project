<?php

namespace App\Services\Sistema\Comprobaciones;

use App\Services\Sistema\ComprobacionVigilancia;
use App\Services\Sistema\FalloVigilancia;
use Illuminate\Support\Facades\DB;

/** La huella es el último fallido: uno nuevo avisa otra vez. */
final class ComprobacionColaFallidos implements ComprobacionVigilancia
{
    public function comprobar(): ?FalloVigilancia
    {
        if (! str_starts_with((string) config('queue.failed.driver'), 'database')) {
            return null;
        }

        $tabla = DB::connection(config('queue.failed.database'))->table((string) config('queue.failed.table'));
        $total = $tabla->count();
        if ($total === 0) {
            return null;
        }

        return new FalloVigilancia(
            'cola',
            'hay trabajos fallidos en la cola',
            "Hay {$total} trabajos fallidos en la cola (failed_jobs). Ver la causa con php artisan queue:failed; "
                .'una vez corregida, reintentarlos con queue:retry o borrarlos con queue:forget.',
            (string) $tabla->max('id'),
        );
    }
}
