<?php

namespace Modules\Centro\Services\TipoCentro;

use App\Models\User;
use Carbon\CarbonPeriod;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Services\ReposicionHuecosService;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\CierreCalendario;
use Modules\Centro\Models\TipoCentro;

/**
 * Alta y anulación de cierres de calendario de un tipo de centro o de un centro (§5.2).
 *
 * Un cierre no cancela citas ni slots: devuelve, por centro afectado, cuántas
 * citas confirmadas caen en sus fechas para avisar a quien lo registra. Anular un
 * cierre futuro (0.8 bis) no lo borra: deja de aplicarse, y los huecos de esos días
 * se generan al volver a publicar el cuadrante, que no duplica los existentes.
 */
class CierreCalendarioService
{
    /**
     * Registra el cierre y calcula las citas confirmadas afectadas.
     *
     * @param TipoCentro|Centro $titular Tipo (afecta a todos sus centros) o centro.
     * @param array{fecha_desde: string, fecha_hasta: string, tipo: string, hora_inicio?: string|null, hora_fin?: string|null, motivo: string} $datos
     *
     * @return array{cierre: CierreCalendario, avisos: list<string>} Avisos del tipo «3 citas afectadas en CSS Norte».
     *
     * @throws AuthorizationException Si el actor no gestiona el calendario del titular (§9).
     */
    public function crear(TipoCentro|Centro $titular, array $datos, ?User $actor): array
    {
        // Cierres comunes del tipo: administrador; propios del centro: también su director (§9)
        if ($actor !== null) {
            Gate::forUser($actor)->authorize('gestionarCalendario', $titular);
        }

        $cierre = CierreCalendario::create(array_merge($datos, [
            'titular_type' => $titular->getMorphClass(),
            'titular_id' => $titular->getKey(),
            'creado_por_id' => $actor?->id,
        ]));

        $centros = $titular instanceof TipoCentro ? $titular->centros()->where('activo', true)->get() : collect([$titular]);

        $avisos = [];
        foreach ($centros as $centro) {
            $citas = Cita::where('centro_id', $centro->id)
                ->where('estado', EstadoCita::Confirmada)
                ->whereDate('fecha', '>=', Carbon::parse($datos['fecha_desde'])->toDateString())
                ->whereDate('fecha', '<=', Carbon::parse($datos['fecha_hasta'])->toDateString())
                ->count();

            if ($citas > 0) {
                $avisos[] = $citas.' '.($citas === 1 ? 'cita afectada' : 'citas afectadas')." en {$centro->nombre}";
            }
        }

        return ['cierre' => $cierre, 'avisos' => $avisos];
    }

    /**
     * Anula un cierre futuro: queda con fecha y autor y deja de aplicarse (0.8 bis).
     *
     * @param User $actor Usuario que lo anula; tiene que gestionar el calendario del titular (§9).
     *
     * @throws AuthorizationException Si el actor no gestiona el calendario del titular.
     * @throws DomainException Si el cierre ya está anulado o no empieza después de hoy.
     */
    public function anular(CierreCalendario $cierre, User $actor): CierreCalendario
    {
        $titular = $cierre->titular;

        if (! $titular instanceof TipoCentro && ! $titular instanceof Centro) {
            throw new DomainException('El cierre no tiene titular.');
        }

        Gate::forUser($actor)->authorize('gestionarCalendario', $titular);

        if ($cierre->estaAnulado()) {
            throw new DomainException('El cierre ya está anulado.');
        }

        // Solo los futuros: un cierre de hoy o pasado ya ha surtido efecto (0.8 bis)
        if (! $cierre->esAnulable()) {
            throw new DomainException('Solo se pueden anular los cierres que empiezan después de hoy.');
        }

        return DB::transaction(function () use ($cierre, $actor, $titular): CierreCalendario {
            $cierre->update(['anulado_en' => now(), 'anulado_por_id' => $actor->id]);

            // Con el cuadrante ya publicado, esos días recuperan sus huecos (cierre de la 1.0, fase 1, paso 3)
            $fechas = [];
            foreach (CarbonPeriod::create($cierre->fecha_desde, $cierre->fecha_hasta) as $dia) {
                $fechas[] = $dia->toDateString();
            }
            $centros = $titular instanceof Centro ? collect([$titular]) : $titular->centros()->where('activo', true)->get();
            foreach ($centros as $centro) {
                app(ReposicionHuecosService::class)->reponer($centro, $fechas);
            }

            return $cierre;
        });
    }
}
