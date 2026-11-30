<?php

namespace Modules\Intervencion\Http\Livewire\Plan;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Intervencion\Http\Livewire\Concerns\SeccionDePlan;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\PlanParticipante;
use Modules\Intervencion\Services\Planes\ParticipantesPlanService;

/**
 * Sección «Profesionales participantes» del editor del plan, con el alta de participantes
 * (páginas grandes, fase 6). Escribe solo por `ParticipantesPlanService`.
 *
 * @property-read Collection<int, PlanParticipante> $participantes
 * @property-read Collection<int, User> $usuariosProfesionales
 */
class ParticipantesPlan extends Component
{
    use SeccionDePlan;

    /** Modal de alta abierto. */
    public bool $modalParticipanteAbierto = false;

    /** Profesional que se añade. */
    public ?int $nuevoParticipanteUserId = null;

    /** Rol del profesional en el plan. */
    public string $nuevoParticipanteRol = '';

    /**
     * Toma el plan autorizado por la página (o lo autoriza aquí, 403 sin acceso).
     *
     * @param PlanDeIntervencion|null $plan Plan autorizado por la página en esta petición.
     * @param bool|null $editable Si la página ya calculó que el usuario puede editarlo.
     *
     * @return void
     */
    public function mount(?PlanDeIntervencion $plan = null, ?bool $editable = null): void
    {
        $this->iniciarSeccion($plan, $editable);
    }

    /**
     * Profesionales participantes en el plan.
     *
     * @return Collection<int, PlanParticipante>
     */
    #[Computed]
    public function participantes(): Collection
    {
        return $this->plan->participantes()->with(['profesional', 'servicio'])->get();
    }

    /**
     * Profesionales para el selector; solo con el modal abierto.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function usuariosProfesionales(): Collection
    {
        if (! $this->modalParticipanteAbierto) {
            return collect();
        }

        // Con el profesional: la vista pinta `nombre_completo`, que lo necesita (antes se pedían
        // solo id y name y abrir el modal fallaba)
        return User::with('profesional')->orderBy('name')->get();
    }

    /**
     * Abre el modal de alta.
     *
     * @return void
     */
    public function abrirModalParticipante(): void
    {
        $this->nuevoParticipanteUserId = null;
        $this->nuevoParticipanteRol = '';
        $this->resetErrorBag();
        $this->modalParticipanteAbierto = true;
    }

    /**
     * Añade el participante.
     *
     * @return void
     */
    public function guardarParticipante(): void
    {
        $this->validate([
            'nuevoParticipanteUserId' => 'required|exists:users,id',
            'nuevoParticipanteRol' => 'required|string|min:2|max:200',
        ]);

        app(ParticipantesPlanService::class)->anadir($this->plan, Auth::user(), (int) $this->nuevoParticipanteUserId, $this->nuevoParticipanteRol);

        $this->modalParticipanteAbierto = false;
        $this->nuevoParticipanteUserId = null;
        $this->nuevoParticipanteRol = '';
        unset($this->participantes);
        $this->avisarCambio('Participante añadido.');
    }

    /**
     * Renderiza la sección.
     *
     * @return View
     */
    public function render(): View
    {
        return view('intervencion::livewire.plan.participantes');
    }
}
