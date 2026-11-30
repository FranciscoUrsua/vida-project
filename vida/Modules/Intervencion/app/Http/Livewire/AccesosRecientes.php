<?php

namespace Modules\Intervencion\Http\Livewire;

use App\Models\Audit;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Queries\AccesosExpedienteQuery;
use App\Services\AccesoExpediente;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Widget «Últimos accesos» de la Historia Social: los accesos más recientes al expediente que
 * el usuario puede ver, cada uno abre su detalle en `DetalleAccesoDrawer`.
 *
 * Revelar quién ha mirado un expediente es en sí una fuga de metadatos sobre el caso: la
 * visibilidad es la de `AccesosExpedienteQuery::paraUsuario` (quien no ve todos solo ve los
 * suyos) y el «Ver todo» solo se ofrece a quien ve todos. El widget no registra ninguna lectura
 * (PG-3): la apertura la audita una vez la página que lo monta; aquí se autoriza en cada
 * petición con `registrar: false`. La ficha del ciudadano no lo monta (PG-1).
 *
 * @property-read HistoriaSocial $historia
 * @property-read Collection<int, Audit> $accesos
 * @property-read bool $puedeVerTodos
 */
class AccesosRecientes extends Component
{
    /** Accesos que se enseñan en el listado corto (docs/modulo-auditoria.md §5). */
    public const LIMITE = 5;

    /** @var int Historia Social cuyo expediente se consulta */
    #[Locked]
    public int $historiaId;

    /**
     * Comprueba que el usuario ve la Historia Social, sin registrar otra apertura.
     *
     * @param int $historiaId
     *
     * @return void
     */
    public function mount(int $historiaId): void
    {
        $this->historiaId = $historiaId;
        app(AccesoExpediente::class)->historia(Auth::user(), $historiaId, registrar: false);
    }

    /**
     * Historia Social consultada, autorizada en cada petición (policy de la persona, sin auditar).
     *
     * @return HistoriaSocial
     */
    #[Computed]
    public function historia(): HistoriaSocial
    {
        return app(AccesoExpediente::class)->historia(Auth::user(), $this->historiaId, registrar: false);
    }

    /**
     * Últimos accesos al expediente visibles para el usuario.
     *
     * @return Collection<int, Audit>
     */
    #[Computed]
    public function accesos(): Collection
    {
        $ciudadano = Ciudadano::withoutGlobalScopes()->find($this->historia->ciudadano_id);

        if ($ciudadano === null) {
            return collect();
        }

        return app(AccesosExpedienteQuery::class)
            ->paraUsuario(Auth::user(), $ciudadano, $this->historia)
            ->limit(self::LIMITE)
            ->get();
    }

    /**
     * Si el usuario ve todos los accesos (y no solo los suyos): controla el «Ver todo».
     *
     * @return bool
     */
    #[Computed]
    public function puedeVerTodos(): bool
    {
        return app(AccesosExpedienteQuery::class)->puedeVerTodos(Auth::user(), $this->historia);
    }

    /**
     * Vuelve a leer el listado cuando la página registra una actuación (que deja su propio acceso).
     *
     * @return void
     */
    #[On('actuacion-registrada')]
    public function refrescar(): void
    {
        unset($this->accesos);
    }

    /**
     * Pinta el listado corto.
     *
     * @return View
     */
    public function render(): View
    {
        return view('intervencion::livewire.accesos-recientes');
    }
}
