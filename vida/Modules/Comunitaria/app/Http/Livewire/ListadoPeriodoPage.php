<?php

namespace Modules\Comunitaria\Http\Livewire;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Agenda\Enums\CategoriaEvento;
use Modules\Agenda\Enums\EstadoEvento;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Comunitaria\Http\Livewire\Concerns\ResuelveCentroComunitario;
use Modules\Comunitaria\Support\EnlaceComunitario;

/**
 * Listado de reuniones y sesiones comunitarias por periodo (paso 6.7): centro, tipo, espacio,
 * entidad o actividad, profesionales, horas (de reunión o sesión y de desplazamiento por
 * separado, por profesional) y asistentes. Sin las canceladas. Para la supervisión de UO
 * superior, de todos los centros que lee; para el resto, de su centro.
 *
 * @property-read Collection<int, array{evento: EventoAgenda, centro: string, tipo: string, contexto: string, url: string|null, profesionales: string, minutos: int, minutos_desplazamiento: int, asistentes: int|null}> $filas
 */
class ListadoPeriodoPage extends Component
{
    use ResuelveCentroComunitario;

    /** @var string Desde (Y-m-d) */
    #[Url]
    public string $desde = '';

    /** @var string Hasta (Y-m-d) */
    #[Url]
    public string $hasta = '';

    /** @var int|null Centro (vacío: todos los legibles) */
    #[Url(as: 'centro')]
    public ?int $centroId = null;

    /**
     * Semana actual por defecto; 403 si no lee ningún centro.
     *
     * @return void
     */
    public function mount(): void
    {
        abort_if($this->centrosLegibles()->isEmpty(), 403);
        $this->desde = $this->desde ?: today()->startOfWeek()->toDateString();
        $this->hasta = $this->hasta ?: today()->endOfWeek()->toDateString();
    }

    /**
     * Filas del listado.
     *
     * @return Collection<int, array{evento: EventoAgenda, centro: string, tipo: string, contexto: string, url: string|null, profesionales: string, minutos: int, minutos_desplazamiento: int, asistentes: int|null}>
     */
    #[Computed]
    public function filas(): Collection
    {
        $centros = $this->centrosLegibles();
        $ids = $this->centroId !== null && $centros->contains('id', $this->centroId) ? [$this->centroId] : $centros->pluck('id')->all();

        return EventoAgenda::query()
            ->whereIn('centro_id', $ids)
            ->where('categoria', CategoriaEvento::Dinamizadora->value)
            ->where('estado', '!=', EstadoEvento::Cancelado->value)
            ->whereBetween('fecha', [$this->desde, $this->hasta])
            ->with(['centro', 'profesionales', 'reunionComunitaria.vinculo.vinculable', 'sesionActividadComunitaria.actividad'])
            ->orderBy('fecha')->orderBy('hora_inicio')
            ->get()
            ->map(function (EventoAgenda $e): array {
                $profesionales = $e->profesionales->count();
                $minutos = (int) Carbon::parse($e->hora_inicio)->diffInMinutes(Carbon::parse($e->hora_fin));
                $sesion = $e->sesionActividadComunitaria;

                return [
                    'evento' => $e,
                    'centro' => $e->centro->nombre,
                    'tipo' => $sesion !== null ? 'Sesión' : 'Reunión',
                    'contexto' => EnlaceComunitario::contexto($e),
                    'url' => EnlaceComunitario::deEvento($e),
                    'profesionales' => $e->profesionales->map(fn ($p) => $p->nombreVisible())->implode(', '),
                    // Horas de profesional: una reunión con tres profesionales cuenta tres veces sus horas (§7)
                    'minutos' => $minutos * $profesionales,
                    'minutos_desplazamiento' => ($e->desplazamiento_ida_min + $e->desplazamiento_vuelta_min) * $profesionales,
                    'asistentes' => $sesion !== null && $sesion->estado->value === 'realizada' ? $sesion->totalAsistentes() : null,
                ];
            });
    }

    /**
     * Minutos en «h min».
     *
     * @param int $minutos
     *
     * @return string
     */
    public function horas(int $minutos): string
    {
        return intdiv($minutos, 60).' h'.($minutos % 60 ? ' '.($minutos % 60).' min' : '');
    }

    /**
     * Pinta el listado.
     *
     * @return View
     */
    public function render(): View
    {
        return view('comunitaria::livewire.listado-periodo-page')->layout(Auth::user()?->layoutOperativo() ?? 'layouts.operativo');
    }
}
