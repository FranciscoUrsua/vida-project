<?php

namespace Modules\Intervencion\Http\Livewire\Plan;

use App\Models\User;
use DomainException;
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
 * Sección «Profesionales participantes» del editor del plan, con el alta y la retirada de
 * participantes (páginas grandes, fase 6). Escribe solo por `ParticipantesPlanService`; pinta solo
 * las participaciones vigentes (las cerradas siguen en la base de datos y en la auditoría).
 *
 * @property-read Collection<int, PlanParticipante> $participantes
 * @property-read Collection<int, User> $usuariosProfesionales
 * @property-read bool $puedeQuitar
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
     * Profesionales que participan hoy en el plan (sin fecha de fin).
     *
     * @return Collection<int, PlanParticipante>
     */
    #[Computed]
    public function participantes(): Collection
    {
        return $this->plan->participantesActivos()->with(['profesional', 'servicio'])->get();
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
     * Si se ofrece «Quitar» en los participantes: plan editable y no cerrado (el servicio lo vuelve
     * a exigir).
     *
     * @return bool
     */
    #[Computed]
    public function puedeQuitar(): bool
    {
        return $this->editable && ! $this->cerrado();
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
     * Quita un participante del plan (cierra su participación con la fecha de hoy).
     *
     * @param int $participacionId Participación (`plan_participantes.id`) que se cierra.
     *
     * @return void
     */
    public function quitarParticipante(int $participacionId): void
    {
        try {
            app(ParticipantesPlanService::class)->retirar($this->plan, Auth::user(), $participacionId);
        } catch (DomainException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'danger');

            return;
        }

        unset($this->participantes);
        $this->avisarCambio('Participante retirado del plan.');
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
