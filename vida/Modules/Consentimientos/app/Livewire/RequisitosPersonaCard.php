<?php

namespace Modules\Consentimientos\Livewire;

use App\Models\Ciudadano;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Centro\Models\AsignacionCentro;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\InscripcionCentro;
use Modules\Requisitos\Services\RequisitosDePersona;
use Modules\Requisitos\Support\RequisitoEnCentro;

/**
 * Los requisitos que aplican a la persona en los centros donde está asignada o inscrita, dentro de
 * la tarjeta «Consentimientos» de la ficha (correcciones 11-14, tarea 7). Llega en diferido, porque
 * verificar cada acción en cada centro es lo más caro de la ficha (tarea 9.2). Se recalculan cuando
 * la tarjeta o sus modales cambian un consentimiento.
 *
 * @property-read Ciudadano $persona
 * @property-read list<RequisitoEnCentro> $requisitos
 */
#[Lazy]
class RequisitosPersonaCard extends Component
{
    #[Locked]
    public int $ciudadanoId;

    public function mount(int $ciudadanoId): void
    {
        $this->ciudadanoId = $ciudadanoId;
        Gate::authorize('view', $this->persona);
    }

    #[Computed]
    public function persona(): Ciudadano
    {
        return Ciudadano::sinAmbito()->findOrFail($this->ciudadanoId);
    }

    /** @return list<RequisitoEnCentro> */
    #[Computed]
    public function requisitos(): array
    {
        $ids = AsignacionCentro::where('ciudadano_id', $this->ciudadanoId)->vigentes()->pluck('centro_id')
            ->merge(InscripcionCentro::where('ciudadano_id', $this->ciudadanoId)->activas()->pluck('centro_id'))
            ->unique();

        /** @var User $usuario */
        $usuario = Auth::user();

        return app(RequisitosDePersona::class)->enCentros($this->persona, Centro::whereIn('id', $ids)->orderBy('nombre')->get(), $usuario);
    }

    #[On('consentimiento-actualizado')]
    public function actualizar(): void
    {
        unset($this->requisitos);
    }

    public function placeholder(): string
    {
        return '<div aria-busy="true"></div>';
    }

    public function render(): View
    {
        return view('consentimientos::livewire.requisitos-persona-card');
    }
}
