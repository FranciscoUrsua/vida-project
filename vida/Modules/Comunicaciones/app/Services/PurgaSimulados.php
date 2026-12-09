<?php

namespace Modules\Comunicaciones\Services;

use Modules\Comunicaciones\Enums\EstadoEnvio;
use Modules\Comunicaciones\Models\EnvioAviso;

/** Los avisos simulados guardan su texto para la bandeja de pruebas solo `dias_simulados` días (P9b). */
class PurgaSimulados
{
    public function purgar(): int
    {
        return EnvioAviso::where('estado', EstadoEnvio::Simulado->value)
            ->where('created_at', '<', now()->subDays((int) config('comunicaciones.dias_simulados')))
            ->delete();
    }
}
