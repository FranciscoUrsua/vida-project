<?php

namespace Modules\Ciudadania\Http\Livewire;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Ciudadania\Services\ProteccionCiudadanoService;

/**
 * Acción de la ficha para marcar o retirar la protección especial de la persona, con motivo
 * (B11 de los bloqueantes de la 1.0). Solo se pinta a quien puede hacer alguna de las dos: la
 * ficha no anuncia la protección a quien no la gestiona (fase 4, §3.1).
 *
 * @property-read Ciudadano $ciudadano
 */
class ProteccionPersona extends Component
{
    #[Locked]
    public int $ciudadanoId;

    /** marcar | desmarcar, con la ventana abierta. */
    public ?string $accion = null;

    public string $motivo = '';

    #[Computed]
    public function ciudadano(): Ciudadano
    {
        // Sin el scope de ámbito, como la policy: quién actúa lo decide `CiudadanoPolicy`
        return Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->findOrFail($this->ciudadanoId);
    }

    public function abrir(string $accion): void
    {
        Gate::authorize($this->habilidad($accion), $this->ciudadano);
        $this->accion = $accion;
        $this->motivo = '';
        $this->resetErrorBag();
    }

    public function cerrar(): void
    {
        $this->accion = null;
        $this->motivo = '';
    }

    public function confirmar(): void
    {
        if ($this->accion === null) {
            return;
        }
        $this->resetErrorBag();

        $servicio = app(ProteccionCiudadanoService::class);
        try {
            $this->accion === 'marcar'
                ? $servicio->marcar($this->ciudadano, Auth::user(), $this->motivo)
                : $servicio->desmarcar($this->ciudadano, Auth::user(), $this->motivo);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->cerrar();
        unset($this->ciudadano);
        // La ficha y la cabecera se repintan con la nueva regla de acceso
        $this->redirectRoute('ciudadania.ciudadano.ficha', $this->ciudadanoId, navigate: true);
    }

    public function render(): View
    {
        return view('ciudadania::livewire.proteccion-persona', [
            'puedeMarcar' => Gate::allows('marcarProtegida', $this->ciudadano),
            'puedeDesmarcar' => Gate::allows('desmarcarProtegida', $this->ciudadano),
        ]);
    }

    private function habilidad(string $accion): string
    {
        return match ($accion) {
            'marcar' => 'marcarProtegida',
            'desmarcar' => 'desmarcarProtegida',
            default => abort(404),
        };
    }
}
