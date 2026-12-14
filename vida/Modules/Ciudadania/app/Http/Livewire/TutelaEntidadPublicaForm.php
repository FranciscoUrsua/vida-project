<?php

namespace Modules\Ciudadania\Http\Livewire;

use App\Models\Ciudadano;
use App\Models\User;
use App\Services\AccesoExpediente;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Ciudadania\Http\Livewire\Concerns\DocumentosDeLaPersona;
use Modules\Ciudadania\Models\TutelaEntidadPublica;
use Modules\Ciudadania\Services\TutelaEntidadPublicaService;

/**
 * Tutela de entidad pública de una persona en la ficha (docs/modulo-consentimientos.md §5): la
 * vigente, su alta y su cierre. Sale de `RelacionesPersona` (correcciones 11-14, tarea 14).
 *
 * Autoriza por su cuenta en cada petición, con la misma regla que las relaciones
 * (`CiudadanoPolicy::editarRelaciones`) y `AccesoExpediente` sin anotar otra lectura (PG-3). Tras
 * guardar o cerrar emite `tutela-cambiada` para que la tarjeta de relaciones dé el aviso.
 *
 * @property-read Ciudadano $ciudadano
 * @property-read bool $puedeEditar
 * @property-read TutelaEntidadPublica|null $tutelaVigente
 * @property-read array<int, string> $documentosPersona
 */
class TutelaEntidadPublicaForm extends Component
{
    use DocumentosDeLaPersona;

    #[Locked]
    public int $ciudadanoId;

    /** Titular que la página ya autorizó en esta petición (solo el primer pintado; no se serializa). */
    protected ?Ciudadano $titularAutorizado = null;

    public bool $modalTutelaAbierto = false;

    public string $tutelaOrgano = '';

    public string $tutelaFechaInicio = '';

    public ?int $tutelaDocumento = null;

    public string $tutelaObservaciones = '';

    public function mount(?Ciudadano $titular = null): void
    {
        $this->titularAutorizado = $titular?->id === $this->ciudadanoId ? $titular : null;
    }

    #[Computed]
    public function ciudadano(): Ciudadano
    {
        return $this->titularAutorizado
            ?? app(AccesoExpediente::class)->ciudadano($this->usuario(), $this->ciudadanoId, registrar: false);
    }

    #[Computed]
    public function puedeEditar(): bool
    {
        return Gate::allows('editarRelaciones', $this->ciudadano);
    }

    #[Computed]
    public function tutelaVigente(): ?TutelaEntidadPublica
    {
        return TutelaEntidadPublica::where('ciudadano_id', $this->ciudadanoId)->whereNull('fecha_fin')->first();
    }

    public function abrirModalTutela(): void
    {
        if (! $this->puedeEditar || $this->tutelaVigente !== null) {
            return;
        }

        $this->tutelaOrgano = '';
        $this->tutelaFechaInicio = today()->toDateString();
        $this->tutelaDocumento = null;
        $this->tutelaObservaciones = '';
        $this->resetErrorBag();
        $this->modalTutelaAbierto = true;
    }

    public function cerrarModalTutela(): void
    {
        $this->modalTutelaAbierto = false;
    }

    public function guardarTutela(): void
    {
        abort_unless($this->puedeEditar, 403);

        $this->validate([
            'tutelaOrgano' => 'required|string|max:200',
            'tutelaFechaInicio' => 'required|date',
            'tutelaDocumento' => 'nullable|integer',
            'tutelaObservaciones' => 'nullable|string|max:1000',
        ], ['tutelaOrgano.required' => 'Indica el órgano que ejerce la tutela.']);

        try {
            app(TutelaEntidadPublicaService::class)->registrar($this->ciudadano, $this->tutelaOrgano, Carbon::parse($this->tutelaFechaInicio), $this->tutelaDocumento, $this->tutelaObservaciones);
        } catch (DomainException $e) {
            $this->addError('tutelaOrgano', $e->getMessage());

            return;
        }

        $this->modalTutelaAbierto = false;
        $this->trasCambio('Tutela de entidad pública registrada.');
    }

    /** Cierra la tutela vigente con fecha de hoy: deja de tener efecto desde hoy. */
    public function cerrarTutela(): void
    {
        abort_unless($this->puedeEditar, 403);

        $tutela = $this->tutelaVigente;
        if ($tutela === null) {
            return;
        }

        try {
            app(TutelaEntidadPublicaService::class)->cerrar($tutela, today());
        } catch (DomainException $e) {
            $this->addError('tutelaOrgano', $e->getMessage());

            return;
        }

        $this->trasCambio('Tutela de entidad pública cerrada.');
    }

    public function render(): View
    {
        return view('ciudadania::livewire.tutela-entidad-publica-form');
    }

    private function trasCambio(string $mensaje): void
    {
        unset($this->tutelaVigente);
        $this->dispatch('tutela-cambiada', ciudadanoId: $this->ciudadanoId, mensaje: $mensaje);
    }

    private function usuario(): User
    {
        /** @var User */
        return auth()->user();
    }
}
