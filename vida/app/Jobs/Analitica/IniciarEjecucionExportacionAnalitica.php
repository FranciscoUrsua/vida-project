<?php

namespace App\Jobs\Analitica;

use App\Services\Analitica\SolicitudExportacionAnaliticaService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class IniciarEjecucionExportacionAnalitica implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly int $ejecucionId) {}

    public function handle(SolicitudExportacionAnaliticaService $servicio): void
    {
        $servicio->iniciar($this->ejecucionId);
    }
}
