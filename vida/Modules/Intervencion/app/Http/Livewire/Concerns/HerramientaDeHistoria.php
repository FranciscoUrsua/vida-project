<?php

namespace Modules\Intervencion\Http\Livewire\Concerns;

use App\Models\HistoriaSocial;
use App\Services\AccesoExpediente;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Modules\Agenda\Livewire\Citas\Concerns\VinculaCita;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Services\Actuaciones\ContextoActuacion;

/**
 * Base común de las herramientas de la caja de la Historia Social (páginas grandes, fase 5): la
 * historia autorizada, el plan en curso al que se vincula el apunte, la propuesta de cita
 * (`VinculaCita`) y el contexto con el que los servicios registran la actuación.
 *
 * La página (`CiudadanoPage`) ya auditó la apertura del expediente: la herramienta autoriza la
 * historia en cada petición con `AccesoExpediente` sin registrar otra lectura (PG-3); sin acceso,
 * 403. Tras guardar, la herramienta llama a `terminar()`, que emite `actuacion-registrada` (el
 * timeline y los accesos se refrescan) y `herramienta-cerrada` (la página la cierra).
 *
 * @property-read HistoriaSocial $historia
 * @property-read PlanDeIntervencion|null $planActivo
 */
trait HerramientaDeHistoria
{
    use VinculaCita;

    /** Historia Social sobre la que se actúa. */
    #[Locked]
    public int $historiaId;

    /**
     * Historia que la página ya autorizó en esta petición (solo el primer pintado; no se serializa).
     * En las peticiones siguientes es null y la herramienta vuelve a autorizar (PG-3).
     */
    protected ?HistoriaSocial $historiaAutorizada = null;

    /**
     * Toma la historia autorizada por la página o, si no la da, la autoriza aquí (403 sin acceso).
     *
     * @param HistoriaSocial|null $historia Historia autorizada por la página en esta petición.
     *
     * @return void
     */
    protected function iniciarHerramienta(?HistoriaSocial $historia): void
    {
        $this->historiaAutorizada = $historia?->id === $this->historiaId
            ? $historia
            : app(AccesoExpediente::class)->historia(Auth::user(), $this->historiaId, registrar: false);
    }

    /**
     * Historia Social autorizada por la policy en cada petición, sin anotar otra lectura (PG-3).
     *
     * @return HistoriaSocial
     */
    #[Computed]
    public function historia(): HistoriaSocial
    {
        return $this->historiaAutorizada
            ?? app(AccesoExpediente::class)->historia(Auth::user(), $this->historiaId, registrar: false);
    }

    /**
     * Plan en curso al que se vincula el apunte: el principal en curso o, si no hay, el último en
     * curso del que el usuario es responsable (fase 3, F3-1).
     *
     * @return PlanDeIntervencion|null
     */
    #[Computed]
    public function planActivo(): ?PlanDeIntervencion
    {
        return PlanDeIntervencion::enCursoParaApuntes($this->historiaId, (int) Auth::id());
    }

    /**
     * Persona de la Historia Social, para proponer la cita que se vincula al apunte (`VinculaCita`).
     *
     * @return int|null
     */
    protected function ciudadanoIdParaCita(): ?int
    {
        return $this->historia->ciudadano_id;
    }

    /**
     * Contexto de la actuación: la historia, el usuario, el plan en curso y la cita, si se vincula.
     *
     * @return ContextoActuacion
     */
    protected function contextoActuacion(): ContextoActuacion
    {
        return ContextoActuacion::desdeHistoria($this->historia, Auth::user(), $this->planActivo?->id, $this->citaParaVincular());
    }

    /**
     * Tras guardar: olvida la cita, refresca el timeline y pide a la página que cierre la herramienta.
     *
     * @return void
     */
    protected function terminar(): void
    {
        $this->olvidarCita();
        $this->dispatch('actuacion-registrada');
        $this->dispatch('herramienta-cerrada');
    }

    /**
     * Cierra la herramienta sin guardar.
     *
     * @return void
     */
    public function cancelar(): void
    {
        $this->dispatch('herramienta-cerrada');
    }
}
