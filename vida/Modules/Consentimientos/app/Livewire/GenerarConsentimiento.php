<?php

namespace Modules\Consentimientos\Livewire;

use App\Models\Ciudadano;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Consentimientos\Livewire\Concerns\EligeTipoDeConsentimiento;
use Modules\Consentimientos\Livewire\Concerns\PersonaDeLaTarjeta;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Services\GeneracionConsentimientoService;
use Modules\Consentimientos\Support\HuecoFirma;
use Modules\Consentimientos\Support\OtorgantesElegidos;
use Modules\Consentimientos\Support\OtorgantesEsperados;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * «Generar documento» de la tarjeta «Consentimientos»: tipo, vía, quién firma y hermanos con los
 * mismos otorgantes (paso 7.2; correcciones 11-14, tarea 7). Autoriza por su cuenta: se puede
 * llamar desde el navegador sin pasar por la tarjeta.
 *
 * Las personas que pueden firmar viajan al navegador por su posición en la lista, nunca por su id.
 *
 * @property-read Collection<int, Ciudadano> $hermanosPosibles
 */
class GenerarConsentimiento extends Component
{
    use EligeTipoDeConsentimiento;
    use PersonaDeLaTarjeta;

    #[Locked]
    public int $ciudadanoId;

    public bool $abierto = false;

    /** @var array<int, string> Hueco => posición del candidato elegido. */
    public array $elegidos = [];

    /** @var array<int, string> Hueco libre (resolución judicial) => posición en la lista de relacionados. */
    public array $libres = [];

    /** @var list<string> Posiciones de los hermanos añadidos a la hoja. */
    public array $hermanos = [];

    public function mount(int $ciudadanoId): void
    {
        $this->ciudadanoId = $ciudadanoId;
        Gate::authorize('view', $this->persona);
    }

    /**
     * Hermanos que se pueden añadir a la hoja (RN-04): personas relacionadas con quienes firman, que el
     * usuario puede ver y para las que el tipo propone exactamente los mismos huecos y personas.
     *
     * @return Collection<int, Ciudadano>
     */
    #[Computed]
    public function hermanosPosibles(): Collection
    {
        $propuesta = $this->propuesta;
        $tipo = $this->tipoElegido;
        if (! $propuesta instanceof OtorgantesEsperados || $tipo === null) {
            return collect();
        }

        $candidatos = collect($propuesta->huecos)->flatMap(fn (HuecoFirma $h) => array_map(fn ($c) => $c->persona->id, $h->candidatos))->unique();
        if ($candidatos->isEmpty()) {
            return collect();
        }

        $ids = CiudadanoRelacion::activas()->whereIn('ciudadano_relacionado_id', $candidatos)->pluck('ciudadano_id')
            ->unique()
            ->reject(fn (int $id) => $id === $this->ciudadanoId || $candidatos->contains($id));

        $servicio = app(GeneracionConsentimientoService::class);

        return Ciudadano::sinAmbito()->whereIn('id', $ids)->orderBy('id')->get()
            ->filter(function (Ciudadano $hermano) use ($tipo, $propuesta, $servicio): bool {
                if (! Gate::allows('generar', [Consentimiento::class, $tipo, $hermano])) {
                    return false;
                }
                $suya = $servicio->propuesta($tipo, $hermano, $this->usuario(), $this->viaElegida());

                return $suya instanceof OtorgantesEsperados && $suya->equivaleA($propuesta);
            })
            ->values()
            ->toBase();
    }

    public function abrirGenerar(): void
    {
        $this->cerrar();
        $this->abierto = true;
    }

    public function updatedTipoId(): void
    {
        $this->reset(['via', 'elegidos', 'libres', 'hermanos']);
        $this->limpiarCalculos();
    }

    public function updatedVia(): void
    {
        $this->reset(['elegidos', 'libres', 'hermanos']);
        $this->limpiarCalculos();
    }

    /** Genera la hoja y la descarga para imprimirla. */
    public function generar(): ?StreamedResponse
    {
        $this->resetErrorBag();
        $tipo = $this->tipoElegido;
        if ($tipo === null) {
            $this->addError('tipoId', 'Elige el tipo de consentimiento.');

            return null;
        }

        $titulares = [$this->persona];
        foreach ($this->hermanos as $posicion) {
            $hermano = $this->hermanosPosibles->get((int) $posicion);
            if ($hermano !== null) {
                $titulares[] = $hermano;
            }
        }

        try {
            foreach ($titulares as $titular) {
                Gate::authorize('generar', [Consentimiento::class, $tipo, $titular]);
            }
            $pdf = app(GeneracionConsentimientoService::class)->generar($tipo, $titulares, $this->otorgantesElegidos(), $this->viaElegida(), $this->usuario());
        } catch (DomainException|AuthorizationException $e) {
            $this->addError('generar', $e->getMessage());

            return null;
        }

        $this->cerrar();
        $this->dispatch('consentimiento-actualizado', aviso: "Hoja {$pdf->codigoHoja} generada: queda pendiente de firma 30 días.");

        return response()->streamDownload(fn () => print ($pdf->contenido), $pdf->nombreFichero, ['Content-Type' => 'application/pdf']);
    }

    public function cerrar(): void
    {
        $this->reset(['abierto', 'tipoId', 'via', 'elegidos', 'libres', 'hermanos']);
        $this->resetErrorBag();
        $this->limpiarCalculos();
    }

    public function render(): View
    {
        return view('consentimientos::livewire.generar-consentimiento');
    }

    /** Las posiciones elegidas en el formulario, traducidas a personas. */
    private function otorgantesElegidos(): OtorgantesElegidos
    {
        $propuesta = $this->propuesta;
        $porHueco = [];
        if ($propuesta instanceof OtorgantesEsperados) {
            foreach ($propuesta->huecos as $n => $hueco) {
                if ($hueco->libre) {
                    $porHueco[$n] = isset($this->libres[$n]) ? $this->relacionados()->get((int) $this->libres[$n])?->id : null;
                } elseif (isset($this->elegidos[$n])) {
                    $porHueco[$n] = ($hueco->candidatos[(int) $this->elegidos[$n]] ?? null)?->persona->id;
                }
            }
        }

        return new OtorgantesElegidos($porHueco);
    }

    private function limpiarCalculos(): void
    {
        unset($this->tipoElegido, $this->propuesta, $this->hermanosPosibles);
    }
}
