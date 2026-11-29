<?php

namespace Modules\Supervision\Http\Livewire;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Services\PresentacionPersona;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Intervencion\Services\Asignacion\ActividadCasosService;

/**
 * Casos de un profesional en un centro, con «Cambiar referencia» en cada uno (fase 4 de
 * low hanging fruit, decisión 0.9 bis).
 *
 * Pieza compartida por Mi equipo y la tabla «Actividad del equipo» de la bandeja de
 * asignaciones. Lista las historias de las que el profesional es referencia vigente en el
 * centro (ActividadCasosService::historiasDe) e incrusta en cada una el componente
 * `intervencion.cambio-referencia` tal cual, con sus reglas: solo la supervisión adscrita
 * al centro (TF-CIR-37). Quien no está adscrito al centro no ve la lista.
 *
 * @property-read Centro|null $centro
 * @property-read bool $autorizado
 * @property-read Collection<int, array{historia_id: int, nombre: string, url: string|null}> $casos
 */
class CasosProfesional extends Component
{
    /** Profesional cuyos casos se listan. */
    #[Locked]
    public int $usuarioId;

    /** Centro en el que es referencia. */
    #[Locked]
    public int $centroId;

    /**
     * Centro de los casos.
     *
     * @return Centro|null
     */
    #[Computed]
    public function centro(): ?Centro
    {
        return Centro::find($this->centroId);
    }

    /**
     * Si el usuario puede ver la lista: la supervisión adscrita al centro, como en la ficha.
     *
     * @return bool
     */
    #[Computed]
    public function autorizado(): bool
    {
        $usuario = auth()->user();

        return $this->centro !== null
            && $usuario->hasRole('supervision')
            && app(CentroDeUsuario::class)->adscritoA($usuario, $this->centro);
    }

    /**
     * Historias de las que el profesional es referencia vigente en el centro, por nombre.
     *
     * @return Collection<int, array{historia_id: int, nombre: string, url: string|null}>
     */
    #[Computed]
    public function casos(): Collection
    {
        $profesional = User::withTrashed()->find($this->usuarioId);

        if (! $this->autorizado || $profesional === null) {
            return collect();
        }

        $historiaIds = app(ActividadCasosService::class)->historiasDe($this->centro, $profesional);
        $historias = HistoriaSocial::withoutGlobalScopes()->whereIn('id', $historiaIds)->get(['id', 'ciudadano_id']);
        // La ficha ya autoriza por la policy; aquí solo se pinta el nombre (enmascarado si no es visible)
        $personas = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->whereIn('id', $historias->pluck('ciudadano_id'))->get()->keyBy('id');
        $usuario = auth()->user();

        return $historias
            ->map(function (HistoriaSocial $historia) use ($personas, $usuario): array {
                $persona = PresentacionPersona::paraListado($personas[$historia->ciudadano_id] ?? null, $usuario);

                return ['historia_id' => $historia->id, 'nombre' => $persona['nombre'], 'url' => $persona['url']];
            })
            // El nombre está cifrado: se ordena en memoria sobre lo que se pinta
            ->sortBy(fn (array $caso) => mb_strtolower($caso['nombre']))
            ->values();
    }

    /**
     * Vuelve a calcular la lista cuando se cambia una referencia: el caso deja de ser suyo.
     *
     * @return void
     */
    #[On('referencia-cambiada')]
    public function refrescar(): void
    {
        unset($this->casos);
    }

    /**
     * Pinta la lista.
     *
     * @return View
     */
    public function render(): View
    {
        return view('supervision::livewire.casos-profesional');
    }
}
