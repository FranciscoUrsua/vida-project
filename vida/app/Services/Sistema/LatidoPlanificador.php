<?php

namespace App\Services\Sistema;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Latido del planificador: una tarea de cada minuto deja la hora y `sistema:vigilar` comprueba
 * que es reciente.
 *
 * Se guarda en la caché (Redis), que comparten la web, el cron y el worker aunque corran con
 * usuarios distintos. Si Redis se vacía, el latido vuelve al minuto siguiente.
 */
class LatidoPlanificador
{
    private const CLAVE = 'sistema:latido-planificador';

    public function registrar(): void
    {
        Cache::forever(self::CLAVE, now()->getTimestamp());
    }

    public function ultimo(): ?Carbon
    {
        $marca = Cache::get(self::CLAVE);

        return is_numeric($marca) ? Carbon::createFromTimestamp((int) $marca) : null;
    }
}
