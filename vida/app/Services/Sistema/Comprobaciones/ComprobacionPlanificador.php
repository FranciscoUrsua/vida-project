<?php

namespace App\Services\Sistema\Comprobaciones;

use App\Services\Sistema\ComprobacionVigilancia;
use App\Services\Sistema\FalloVigilancia;
use App\Services\Sistema\LatidoPlanificador;

/** El planificador sin cron (`decisiones-tecnicas.md` §18). */
final class ComprobacionPlanificador implements ComprobacionVigilancia
{
    public function __construct(private readonly LatidoPlanificador $latido) {}

    public function comprobar(): ?FalloVigilancia
    {
        $minutos = (int) config('sistema.vigilancia.latido_minutos');
        $ultimo = $this->latido->ultimo();

        if ($ultimo !== null && $ultimo->greaterThanOrEqualTo(now()->subMinutes($minutos))) {
            return null;
        }

        $desde = $ultimo === null ? 'No consta ninguna ejecución.' : 'La última fue el '.$ultimo->format('d/m/Y H:i').'.';

        return new FalloVigilancia(
            'planificador',
            'el planificador no se ejecuta',
            "El planificador (schedule:run) no se ha ejecutado en los últimos {$minutos} minutos. {$desde} "
                .'Sin él no se cierran citas, no se expiran huecos, no se escalan alertas ni se importa el callejero. '
                .'Comprobar /etc/cron.d/vida y el servicio cron (puesta en producción, «Planificador y cola»).',
        );
    }
}
