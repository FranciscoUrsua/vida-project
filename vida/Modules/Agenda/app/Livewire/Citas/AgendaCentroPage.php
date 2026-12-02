<?php

namespace Modules\Agenda\Livewire\Citas;

use App\Exceptions\ActuacionNoPermitida;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Agenda\Livewire\Citas\Concerns\ConLayoutDeCitas;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;

/**
 * Agenda del centro para la recepción (docs/modulo-agenda-centro.md).
 *
 * Los centros que se pueden abrir son los de las UO a las que el usuario está adscrito
 * (RN-AC-01, el ámbito de RN-05 ter), sin mirar si tiene `citas.gestionar`: abrir la pantalla
 * lo decide `agenda.ver_centro` y cada acción, `CitaPolicy`.
 *
 * @property-read Collection<int, Centro> $centros
 * @property-read Centro $centro
 */
class AgendaCentroPage extends Component
{
    use ConLayoutDeCitas;

    public const VISTAS = ['semana', 'dia', 'profesional'];

    #[Url(as: 'centro')]
    public ?int $centroId = null;

    #[Url(except: 'semana')]
    public string $vista = 'semana';

    #[Url(except: '')]
    public string $fecha = '';

    #[Url(as: 'profesional')]
    public ?int $profesionalId = null;

    #[Url(as: 'cita')]
    public ?int $citaId = null;

    public function mount(): void
    {
        if ($this->centros->isEmpty()) {
            throw new ActuacionNoPermitida(app(CentroDeUsuario::class)->motivoSinActuacion(Auth::user(), null));
        }

        // Un centro fuera de su ámbito en la URL no se cambia por otro: se rechaza (TF-AGC-04)
        abort_if($this->centroId !== null && ! $this->centros->contains('id', $this->centroId), 403);

        $this->centroId ??= $this->centroPorDefecto()->id;
        $this->vista = in_array($this->vista, self::VISTAS, true) ? $this->vista : 'semana';
        $this->fecha = $this->fechaValida($this->fecha) ?? today()->toDateString();
    }

    /**
     * @return Collection<int, Centro>
     */
    #[Computed]
    public function centros(): Collection
    {
        return app(CentroDeUsuario::class)->centros(Auth::user());
    }

    #[Computed]
    public function centro(): Centro
    {
        $centro = $this->centros->firstWhere('id', $this->centroId);
        abort_if($centro === null, 403);

        return $centro;
    }

    public function elegirCentro(int $centroId): void
    {
        abort_unless($this->centros->contains('id', $centroId), 403);

        $this->centroId = $centroId;
        $this->citaId = null;
        unset($this->centro);
    }

    public function render(): View
    {
        return $this->vistaConLayout('agenda::livewire.citas.agenda-centro-page');
    }

    private function centroPorDefecto(): Centro
    {
        $activo = app(CentroDeUsuario::class)->centroActivo(Auth::user());

        return $this->centros->firstWhere('id', $activo?->id) ?? $this->centros->first();
    }

    private function fechaValida(string $fecha): ?string
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

        return $parsed !== false && $parsed->format('Y-m-d') === $fecha ? $fecha : null;
    }
}
