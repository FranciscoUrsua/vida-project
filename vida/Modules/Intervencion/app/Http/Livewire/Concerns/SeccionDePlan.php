<?php

namespace Modules\Intervencion\Http\Livewire\Concerns;

use App\Services\AccesoExpediente;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Reactive;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Intervencion\Models\PlanDeIntervencion;

/**
 * Base común de las secciones del editor del plan que son componentes propios (páginas grandes,
 * fase 6): el plan autorizado, si el usuario lo puede editar y el aviso a la página tras guardar.
 *
 * La página (`PlanPage`) ya auditó la apertura del expediente: la sección autoriza en cada petición
 * la persona (`AccesoExpediente`, sin registrar otra lectura, PG-3) y la policy `view` del plan;
 * sin acceso, 403. Las escrituras van a los servicios de `Services/Planes`, que exigen poder editar
 * el plan. Tras guardar, la sección emite `plan-actualizado` con el mensaje para la página.
 *
 * @property-read PlanDeIntervencion $plan
 * @property-read bool $editable
 */
trait SeccionDePlan
{
    /** Plan que se edita. */
    #[Locked]
    public int $planId;

    /**
     * Estado del plan que pinta la página: al activarlo o cerrarlo, la sección se vuelve a pintar
     * con los botones que tocan.
     */
    #[Reactive]
    public string $estadoPlan = '';

    /**
     * Plan que la página ya autorizó en esta petición (solo el primer pintado; no se serializa).
     */
    protected ?PlanDeIntervencion $planAutorizado = null;

    /**
     * Si el usuario puede editar el plan, según la página en esta petición (solo el primer pintado).
     */
    protected ?bool $editableInicial = null;

    /**
     * Toma el plan autorizado por la página o, si no lo da, lo autoriza aquí (403 sin acceso).
     *
     * @param PlanDeIntervencion|null $plan Plan autorizado por la página en esta petición.
     * @param bool|null $editable Si la página ya calculó que el usuario puede editarlo.
     *
     * @return void
     */
    protected function iniciarSeccion(?PlanDeIntervencion $plan, ?bool $editable = null): void
    {
        $this->planAutorizado = $plan?->id === $this->planId ? $plan : $this->autorizarPlan();
        // Solo vale lo que diga la página que autorizó este mismo plan
        $this->editableInicial = $this->planAutorizado === $plan ? $editable : null;
    }

    /**
     * Autoriza el plan al principio de cada petición posterior al montaje, antes de cualquier
     * acción o propiedad calculada que no pase por `$this->plan` (hook de trait de Livewire).
     *
     * @return void
     */
    public function hydrateSeccionDePlan(): void
    {
        // Autoriza (403) y deja el plan para el resto de la petición, que `plan()` devuelve
        $this->planAutorizado ??= $this->autorizarPlan();
    }

    /**
     * Plan autorizado en cada petición, sin anotar otra lectura (PG-3).
     *
     * @return PlanDeIntervencion
     */
    #[Computed]
    public function plan(): PlanDeIntervencion
    {
        return $this->planAutorizado ?? $this->autorizarPlan();
    }

    /**
     * Si el usuario puede editar el plan: la policy `update` y poder actuar en el centro del plan
     * (R1); la misma regla que la página, que oculta así las acciones.
     *
     * @return bool
     */
    #[Computed]
    public function editable(): bool
    {
        // Solo para pintar los botones: las escrituras las vuelve a exigir el servicio
        return $this->editableInicial ?? app(CentroDeUsuario::class)->puedeActuar(Auth::user(), $this->plan->centro)
            && Auth::user()->can('update', $this->plan);
    }

    /**
     * Si el plan está cerrado (solo lectura en todas sus secciones).
     *
     * @return bool
     */
    protected function cerrado(): bool
    {
        return $this->plan->estado->value === 'cerrado';
    }

    /**
     * Avisa a la página de que la sección ha cambiado el plan, con el mensaje para el usuario.
     *
     * @param string $mensaje
     *
     * @return void
     */
    protected function avisarCambio(string $mensaje): void
    {
        $this->dispatch('plan-actualizado', mensaje: $mensaje);
    }

    /**
     * Carga el plan y lo autoriza: la persona (colectivo protegido) y la policy `view` del plan.
     *
     * @return PlanDeIntervencion
     */
    private function autorizarPlan(): PlanDeIntervencion
    {
        // El binding encuentra, la policy decide: sin los scopes, para responder 403 y no 404
        $plan = PlanDeIntervencion::withoutGlobalScopes()->findOrFail($this->planId);
        app(AccesoExpediente::class)->historia(Auth::user(), $plan->historia_id, registrar: false);
        Gate::authorize('view', $plan);

        return $plan;
    }
}
