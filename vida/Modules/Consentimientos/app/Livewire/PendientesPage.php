<?php

namespace Modules\Consentimientos\Livewire;

use App\Models\User;
use App\Services\PresentacionPersona;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Support\PropietariosDeUsuario;

/**
 * Pendientes de firma (con los días que les quedan) y de revisión de los centros y servicios del
 * usuario (paso 7.4 de las instrucciones, §6.4 del diseño). Cada fila pasa por la policy: sin los
 * reservados de las personas cuya Historia Social no ve el usuario (RN-13).
 *
 * @property-read Collection<int, TipoConsentimiento> $tipos
 * @property-read Collection<string, string> $propietarios
 * @property-read Collection<int, array{consentimiento: Consentimiento, persona: array{visible: bool, id: int|null, nombre: string, url: string|null}}> $pendientesFirma
 * @property-read Collection<int, array{consentimiento: Consentimiento, persona: array{visible: bool, id: int|null, nombre: string, url: string|null}}> $pendientesRevision
 */
#[Layout('layouts.operativo')]
class PendientesPage extends Component
{
    /** Límite de filas por lista: es una bandeja de trabajo, no un histórico. */
    private const LIMITE = 200;

    #[Url(as: 'tipo')]
    public ?int $tipoId = null;

    /** Propietario como `centro:ID` o `servicio:ID`. */
    #[Url(as: 'propietario')]
    public string $propietario = '';

    public function mount(): void
    {
        Gate::authorize('verPendientes', Consentimiento::class);
    }

    /** @return Collection<int, TipoConsentimiento> */
    #[Computed]
    public function tipos(): Collection
    {
        return app(PropietariosDeUsuario::class)->restringir(TipoConsentimiento::query(), $this->usuario())
            ->with('propietario')
            ->orderBy('nombre')
            ->get()
            ->toBase();
    }

    /** @return Collection<string, string> */
    #[Computed]
    public function propietarios(): Collection
    {
        return $this->tipos
            ->mapWithKeys(fn (TipoConsentimiento $t) => [$this->clavePropietario($t) => $t->nombrePropietario()])
            ->sort();
    }

    /** @return Collection<int, array{consentimiento: Consentimiento, persona: array{visible: bool, id: int|null, nombre: string, url: string|null}}> */
    #[Computed]
    public function pendientesFirma(): Collection
    {
        return $this->pendientes(EstadoConsentimiento::PendienteFirma, 'pendiente_hasta');
    }

    /** @return Collection<int, array{consentimiento: Consentimiento, persona: array{visible: bool, id: int|null, nombre: string, url: string|null}}> */
    #[Computed]
    public function pendientesRevision(): Collection
    {
        return $this->pendientes(EstadoConsentimiento::PendienteRevision, 'updated_at');
    }

    public function render(): View
    {
        return view('consentimientos::livewire.pendientes-page');
    }

    /** @return Collection<int, array{consentimiento: Consentimiento, persona: array{visible: bool, id: int|null, nombre: string, url: string|null}}> */
    private function pendientes(EstadoConsentimiento $estado, string $orden): Collection
    {
        $tipos = $this->tipos
            ->when($this->tipoId, fn (Collection $c) => $c->where('id', $this->tipoId))
            ->when($this->propietario !== '', fn (Collection $c) => $c->filter(fn (TipoConsentimiento $t) => $this->clavePropietario($t) === $this->propietario))
            ->pluck('id');

        return Consentimiento::where('estado', $estado)
            ->whereIn('tipo_consentimiento_id', $tipos)
            ->with(['tipo.propietario', 'titular', 'version'])
            ->orderBy($orden)
            ->limit(self::LIMITE)
            ->get()
            ->filter(fn (Consentimiento $c) => Gate::allows('view', $c))
            ->map(fn (Consentimiento $c) => [
                'consentimiento' => $c,
                'persona' => array_intersect_key(PresentacionPersona::paraListado($c->titular, $this->usuario()), array_flip(['visible', 'id', 'nombre', 'url'])),
            ])
            ->values()
            ->toBase();
    }

    private function clavePropietario(TipoConsentimiento $tipo): string
    {
        return strtolower(class_basename($tipo->propietario_type)).':'.$tipo->propietario_id;
    }

    private function usuario(): User
    {
        /** @var User */
        return Auth::user();
    }
}
