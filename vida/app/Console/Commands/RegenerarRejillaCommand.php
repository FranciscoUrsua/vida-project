<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Modules\Agenda\Services\RegeneracionRejillaService;

/**
 * Pasa los cuadrantes publicados a la rejilla única de citas (DS-2026-12-03-11).
 *
 * Uso:
 *   php artisan agenda:regenerar-rejilla --simular   (recuento exacto, sin cambiar nada)
 *   php artisan agenda:regenerar-rejilla
 *
 * Desde mañana: borra los huecos libres y sin cita de los cuadrantes publicados, genera la rejilla
 * del tipo de centro y vuelve a bloquear los de los eventos. Repetirlo no duplica huecos.
 */
class RegenerarRejillaCommand extends Command
{
    protected $signature = 'agenda:regenerar-rejilla {--simular : Calcula el recuento y lo deshace}';

    protected $description = 'Regenera los huecos futuros de los cuadrantes publicados con la rejilla única de citas';

    public function handle(RegeneracionRejillaService $regeneracion): int
    {
        $simular = (bool) $this->option('simular');
        $filas = $regeneracion->regenerar($simular);

        $this->table(
            ['Centro', 'Mes', 'Huecos borrados', 'Conservados (con cita, anulados…)', 'Huecos creados', 'Eventos rebloqueados'],
            array_map(fn (array $f) => [$f['centro_id'], $f['mes'], $f['borrados'], $f['conservados'], $f['creados'], $f['eventos']], $filas)
        );

        $total = fn (string $campo) => array_sum(array_column($filas, $campo));
        $this->info(($simular ? 'Simulado (no se ha cambiado nada): ' : 'Hecho: ')
            ."{$total('borrados')} huecos borrados, {$total('creados')} creados, {$total('conservados')} conservados.");

        if (! $simular) {
            Log::info('Rejilla de citas regenerada', ['cuadrantes' => $filas]);
        }

        return self::SUCCESS;
    }
}
