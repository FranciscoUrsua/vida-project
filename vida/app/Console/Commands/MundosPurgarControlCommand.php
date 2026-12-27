<?php

namespace App\Console\Commands;

use App\Services\Mundos\RechazoOperacionMundosException;
use App\Services\Mundos\RetencionControlMundos;
use Illuminate\Console\Command;

/**
 * Purga del registro de control de mundos (DS-2026-12-25-01, LHF-10). Sin `--aplicar`
 * solo cuenta lo que borraría. Fuera de producción el planificador la lanza cada semana con
 * `--aplicar` (DS-2026-12-26-03).
 */
class MundosPurgarControlCommand extends Command
{
    protected $signature = 'vida:mundos:purgar-control {--aplicar : Borra los registros vencidos; sin esta opción solo se previsualiza}';

    public function __construct()
    {
        parent::__construct();
        $this->setDescription(sprintf(
            'Retira las solicitudes (%d días) y resultados (%d días) de mundos ya terminados.',
            RetencionControlMundos::DIAS_SOLICITUDES,
            RetencionControlMundos::DIAS_RESULTADOS,
        ));
    }

    public function handle(RetencionControlMundos $retencion): int
    {
        $aplicar = (bool) $this->option('aplicar');
        try {
            $informe = $retencion->purgar($aplicar);
        } catch (RechazoOperacionMundosException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info($aplicar ? 'Purga aplicada.' : 'Previsualización: no se ha borrado nada. Usa --aplicar para borrar.');
        $this->table(
            ['Registro', 'Examinados', 'Elegibles', 'Borrados', 'Conservados', 'Ilegibles', 'Fallos al borrar'],
            collect($informe)->map(fn (array $fila, string $registro) => [$registro, ...array_values($fila)])->values()->all(),
        );

        if (collect($informe)->sum('ilegibles') > 0) {
            $this->warn('Hay registros ilegibles o con otra identidad: se conservan y debe revisarlos el administrador.');
        }

        return collect($informe)->sum('fallos') > 0 ? self::FAILURE : self::SUCCESS;
    }
}
