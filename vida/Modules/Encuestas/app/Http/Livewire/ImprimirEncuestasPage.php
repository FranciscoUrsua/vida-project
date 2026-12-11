<?php

namespace Modules\Encuestas\Http\Livewire;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Encuestas\Services\ImpresionService;
use Modules\Encuestas\Support\OpcionesContexto;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Imprimir hojas de la encuesta (paso 6.1) en el centro activo: número de hojas y contexto
 * opcional; descarga el PDF. El servicio autoriza y valida.
 *
 * @property-read Centro $centro
 * @property-read array{prestaciones: array<string, string>, actividades: array<string, string>} $opciones
 */
class ImprimirEncuestasPage extends Component
{
    public int|string $cantidad = 10;

    public string $contexto = '';

    public function mount(): void
    {
        Gate::authorize('encuestas-recoger');
    }

    #[Computed]
    public function centro(): Centro
    {
        return app(CentroDeUsuario::class)->centroActivo(Auth::user()) ?? abort(403);
    }

    /** @return array{prestaciones: array<string, string>, actividades: array<string, string>} */
    #[Computed]
    public function opciones(): array
    {
        return OpcionesContexto::de($this->centro);
    }

    public function imprimir(): ?StreamedResponse
    {
        $this->validate(['cantidad' => ['required', 'integer', 'between:1,'.ImpresionService::MAXIMO_HOJAS]], [], ['cantidad' => 'número de hojas']);
        [$prestacion, $actividad] = OpcionesContexto::ids($this->contexto);
        /** @var User $usuario */
        $usuario = Auth::user();

        try {
            $pdf = app(ImpresionService::class)->imprimir($this->centro, (int) $this->cantidad, $prestacion, $actividad, $usuario);
        } catch (DomainException $e) {
            $this->addError('imprimir', $e->getMessage());

            return null;
        }

        return response()->streamDownload(fn () => print ($pdf), 'encuestas-satisfaccion-'.today()->toDateString().'.pdf', ['Content-Type' => 'application/pdf']);
    }

    public function render(): View
    {
        return view('encuestas::livewire.imprimir-encuestas-page')->layout(Auth::user()?->layoutOperativo() ?? 'layouts.operativo');
    }
}
