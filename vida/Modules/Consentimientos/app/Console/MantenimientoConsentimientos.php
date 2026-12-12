<?php

namespace Modules\Consentimientos\Console;

use App\Models\HistoriaSocial;
use App\Models\Scopes\AmbitoUoScope;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Models\Consentimiento;

/**
 * Caducidades diarias (§5.4 de las instrucciones). El cambio de otorgante no se materializa: lo
 * calcula la verificación. Repetirlo el mismo día no cambia nada.
 */
class MantenimientoConsentimientos extends Command
{
    protected $signature = 'consentimientos:mantenimiento';

    protected $description = 'Caduca los pendientes de firma vencidos, los otorgados fuera de vigencia y los que acaban con la Historia Social';

    public function handle(): int
    {
        $hoy = Carbon::today();

        $pendientes = Consentimiento::where('estado', EstadoConsentimiento::PendienteFirma->value)
            ->whereDate('pendiente_hasta', '<', $hoy)
            ->get()
            ->each(fn (Consentimiento $c) => $c->update(['estado' => EstadoConsentimiento::Caducado]));

        $vencidos = Consentimiento::where('estado', EstadoConsentimiento::Otorgado->value)
            ->whereNotNull('vigente_hasta')
            ->whereDate('vigente_hasta', '<=', $hoy)
            ->get()
            ->each(fn (Consentimiento $c) => $c->update(['estado' => EstadoConsentimiento::Caducado]));

        $porCierre = Consentimiento::where('estado', EstadoConsentimiento::Otorgado->value)
            ->whereHas('tipo', fn ($q) => $q->where('vigencia_hasta_cierre_hs', true))
            ->get()
            ->filter(fn (Consentimiento $c) => $this->historiaCerrada($c->titular_id))
            ->each(fn (Consentimiento $c) => $c->update([
                'estado' => EstadoConsentimiento::Caducado,
                'vigente_hasta' => $c->vigente_desde !== null && $c->vigente_desde->isAfter($hoy) ? $c->vigente_desde : $hoy,
            ]));

        $this->info("Caducados: {$pendientes->count()} pendientes de firma, {$vencidos->count()} fuera de vigencia, {$porCierre->count()} por cierre de la Historia Social.");

        return self::SUCCESS;
    }

    /** Tiene historia y ninguna está abierta ni en seguimiento. */
    private function historiaCerrada(int $ciudadanoId): bool
    {
        $historias = HistoriaSocial::withoutGlobalScope(AmbitoUoScope::class)->where('ciudadano_id', $ciudadanoId)->pluck('estado');

        return $historias->isNotEmpty() && $historias->every(fn (string $estado) => $estado === 'cerrada');
    }
}
