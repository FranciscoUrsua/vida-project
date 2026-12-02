<?php

namespace Modules\Comunitaria\Http\Livewire;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Agenda\Enums\CategoriaEvento;
use Modules\Agenda\Enums\EstadoEvento;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Comunitaria\Enums\EstadoActividadComunitaria;
use Modules\Comunitaria\Http\Livewire\Concerns\ResuelveCentroComunitario;
use Modules\Comunitaria\Models\ActividadComunitaria;
use Modules\Comunitaria\Models\VinculoComunitario;

/**
 * Portada de intervención comunitaria de un centro (paso 6.1): vínculos activos, próximas
 * reuniones y sesiones (ventana del centro), pendientes de cerrar y actividades por estado. La ve todo el
 * centro y, en lectura, la supervisión de UO superior con selector de centro (RN-11).
 *
 * @property-read Centro|null $centro
 * @property-read Collection<int, VinculoComunitario> $vinculos
 * @property-read Collection<int, EventoAgenda> $proximos
 * @property-read int $ventanaDias
 * @property-read Collection<int, EventoAgenda> $pendientesCerrar
 * @property-read Collection<int, ActividadComunitaria> $actividades
 * @property-read bool $gestiona
 */
class PortadaPage extends Component
{
    use ResuelveCentroComunitario;

    /** @var int|null Centro del selector */
    #[Url(as: 'centro')]
    public ?int $centroId = null;

    /**
     * Centro de la portada (403 si no hay ninguno legible).
     *
     * @return Centro|null
     */
    #[Computed]
    public function centro(): ?Centro
    {
        return $this->centroTrabajo();
    }

    /**
     * Comprueba que el usuario lee algún centro.
     *
     * @return void
     */
    public function mount(): void
    {
        abort_if($this->centro === null, 403, 'No tienes ningún centro con intervención comunitaria que consultar.');
    }

    /**
     * Si el usuario es la supervisión del centro (botones de gestión).
     *
     * @return bool
     */
    #[Computed]
    public function gestiona(): bool
    {
        return $this->centro !== null && Gate::allows('create', [ActividadComunitaria::class, $this->centro]);
    }

    /**
     * Vínculos activos del centro.
     *
     * @return Collection<int, VinculoComunitario>
     */
    #[Computed]
    public function vinculos(): Collection
    {
        return VinculoComunitario::activos()->delCentro((int) $this->centro?->id)->with(['vinculable', 'referente'])->get()
            ->sortBy(fn (VinculoComunitario $v) => $v->vinculable->nombre)->values();
    }

    /** Días de «Próximas reuniones y sesiones»: la ventana efectiva del centro (DS-2026-12-02-01). */
    #[Computed]
    public function ventanaDias(): int
    {
        return $this->centro === null ? 0 : app(ConfiguracionEfectivaCentro::class)->ventanaPortada($this->centro);
    }

    /**
     * Reuniones y sesiones programadas de hoy al último día de la ventana, incluido.
     *
     * @return Collection<int, EventoAgenda>
     */
    #[Computed]
    public function proximos(): Collection
    {
        return $this->eventos()
            ->whereBetween('fecha', [today()->toDateString(), today()->addDays($this->ventanaDias)->toDateString()])
            ->orderBy('fecha')->orderBy('hora_inicio')
            ->get()
            ->reject(fn (EventoAgenda $e) => $this->yaEmpezado($e))
            ->values();
    }

    /**
     * Reuniones y sesiones pasadas que siguen programadas (sin cerrar; sin avisos, §3.3).
     *
     * @return Collection<int, EventoAgenda>
     */
    #[Computed]
    public function pendientesCerrar(): Collection
    {
        return $this->eventos()
            ->where('fecha', '<=', today()->toDateString())
            ->orderBy('fecha')->orderBy('hora_inicio')
            ->get()
            ->filter(fn (EventoAgenda $e) => $this->yaEmpezado($e))
            ->values();
    }

    /**
     * Actividades del centro, por estado.
     *
     * @return Collection<int, ActividadComunitaria>
     */
    #[Computed]
    public function actividades(): Collection
    {
        return ActividadComunitaria::where('centro_id', (int) $this->centro?->id)->orderByDesc('id')->get();
    }

    /**
     * Estados de actividad en orden de pintado.
     *
     * @return list<EstadoActividadComunitaria>
     */
    public function estados(): array
    {
        return EstadoActividadComunitaria::cases();
    }

    /**
     * Pinta la portada.
     *
     * @return View
     */
    public function render(): View
    {
        return view('comunitaria::livewire.portada-page')->layout(Auth::user()?->layoutOperativo() ?? 'layouts.operativo');
    }

    /**
     * Consulta de los eventos dinamizadores programados del centro con sus enlaces.
     *
     * @return Builder<EventoAgenda>
     */
    private function eventos(): Builder
    {
        return EventoAgenda::query()
            ->where('centro_id', (int) $this->centro?->id)
            ->where('categoria', CategoriaEvento::Dinamizadora->value)
            ->where('estado', EstadoEvento::Programado->value)
            ->with(['reunionComunitaria.vinculo.vinculable', 'sesionActividadComunitaria.actividad', 'profesionales']);
    }

    /**
     * Si el evento ya ha empezado.
     *
     * @param EventoAgenda $evento
     *
     * @return bool
     */
    private function yaEmpezado(EventoAgenda $evento): bool
    {
        return $evento->franjaBloqueo()['inicio']->addMinutes($evento->desplazamiento_ida_min)->isPast();
    }
}
