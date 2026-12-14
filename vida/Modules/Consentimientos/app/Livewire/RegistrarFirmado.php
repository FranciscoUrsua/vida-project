<?php

namespace Modules\Consentimientos\Livewire;

use App\Services\PresentacionPersona;
use App\Support\FolioGenerator;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Livewire\Concerns\EligeTipoDeConsentimiento;
use Modules\Consentimientos\Livewire\Concerns\PersonaDeLaTarjeta;
use Modules\Consentimientos\Models\ApartadoConsentimiento;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Services\RegistroFirmaService;
use Modules\Consentimientos\Support\DatosFirma;
use Modules\Consentimientos\Support\HuecoFirma;
use Modules\Consentimientos\Support\OtorgantesEsperados;

/**
 * «Subir firmado» y «Registrar existente» de la tarjeta «Consentimientos»: lo que figura en la hoja
 * firmada (§6.2; correcciones 11-14, tarea 7). Autoriza por su cuenta: se puede llamar desde el
 * navegador sin pasar por la tarjeta.
 *
 * Quien firmó viaja al navegador por su posición en la lista, nunca por su id.
 *
 * @property-read Collection<string, Collection<int, Consentimiento>> $hojasPendientes
 * @property-read Collection<int, Consentimiento> $hojaElegida
 * @property-read list<array{id: int|null, nombre: string, rol: string}> $firmantesPosibles
 * @property-read Collection<int, ApartadoConsentimiento> $apartados
 * @property-read ViaAlternativa|null $viaDelRegistro
 * @property-read bool $hayEntidad
 */
class RegistrarFirmado extends Component
{
    use EligeTipoDeConsentimiento;
    use PersonaDeLaTarjeta;
    use WithFileUploads;

    #[Locked]
    public int $ciudadanoId;

    /** subir | existente */
    public ?string $modal = null;

    public string $codigoHoja = '';

    /** @var list<string> Posiciones de quienes firmaron. */
    public array $firmaron = [];

    /** @var array<string, string> Código del apartado (o `sin_apartados`) => si | no. */
    public array $resultados = [];

    public string $fechaFirma = '';

    public bool $firmaEntidad = false;

    public string $informadoFecha = '';

    public string $informadoMedio = '';

    /** @var TemporaryUploadedFile|null */
    public $escaneo = null;

    /** @var TemporaryUploadedFile|null */
    public $soporte = null;

    public function mount(int $ciudadanoId): void
    {
        $this->ciudadanoId = $ciudadanoId;
        Gate::authorize('view', $this->persona);
    }

    /**
     * Hojas pendientes de firma de la persona que el usuario puede subir, por código.
     *
     * @return Collection<string, Collection<int, Consentimiento>>
     */
    #[Computed]
    public function hojasPendientes(): Collection
    {
        return Consentimiento::where('titular_id', $this->ciudadanoId)
            ->where('estado', EstadoConsentimiento::PendienteFirma)
            ->whereNotNull('codigo_hoja')
            ->with('tipo')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Consentimiento $c) => Gate::allows('view', $c) && Gate::allows('registrar', $c))
            ->toBase()
            ->groupBy('codigo_hoja');
    }

    /**
     * Registros de la hoja elegida para subirla, si el usuario los puede registrar todos.
     *
     * @return Collection<int, Consentimiento>
     */
    #[Computed]
    public function hojaElegida(): Collection
    {
        $codigo = FolioGenerator::normalizar($this->codigoHoja);
        if ($codigo === null) {
            return collect();
        }

        $hoja = Consentimiento::deHoja($codigo)->with(['tipo', 'version.apartados', 'otorgantes.ciudadano'])->orderBy('id')->get();

        return $hoja->every(fn (Consentimiento $c) => Gate::allows('registrar', $c)) ? $hoja->toBase() : collect();
    }

    /**
     * Quién puede figurar como firmante: los otorgantes previstos de la hoja elegida o, al registrar
     * uno existente, los candidatos de la propuesta (y, en un hueco libre, las personas relacionadas).
     *
     * @return list<array{id: int|null, nombre: string, rol: string}>
     */
    #[Computed]
    public function firmantesPosibles(): array
    {
        $usuario = $this->usuario();
        $filas = [];

        if ($this->modal === 'subir') {
            foreach ($this->hojaElegida->flatMap(fn (Consentimiento $c) => $c->otorgantes) as $otorgante) {
                if ($otorgante->ciudadano !== null && ! isset($filas[$otorgante->ciudadano_id])) {
                    $filas[$otorgante->ciudadano_id] = ['id' => $otorgante->ciudadano_id, 'nombre' => PresentacionPersona::paraListado($otorgante->ciudadano, $usuario)['nombre'], 'rol' => $otorgante->rol_otorgante->etiqueta()];
                }
            }

            return array_values($filas);
        }

        $propuesta = $this->propuesta;
        if (! $propuesta instanceof OtorgantesEsperados) {
            return [];
        }
        foreach ($propuesta->huecos as $hueco) {
            $personas = $hueco->libre ? $this->relacionados()->all() : array_map(fn ($c) => $c->persona, $hueco->candidatos);
            foreach ($personas as $persona) {
                $filas[$persona->id] ??= ['id' => $persona->id, 'nombre' => PresentacionPersona::paraListado($persona, $usuario)['nombre'], 'rol' => $hueco->etiqueta()];
            }
        }

        return array_values($filas);
    }

    /** @return Collection<int, ApartadoConsentimiento> */
    #[Computed]
    public function apartados(): Collection
    {
        $version = $this->modal === 'subir' ? $this->hojaElegida->first()?->version : $this->tipoElegido?->versionPublicada;

        return $version === null ? collect() : $version->apartados->sortBy('orden')->values()->toBase();
    }

    #[Computed]
    public function viaDelRegistro(): ?ViaAlternativa
    {
        return $this->modal === 'subir' ? $this->hojaElegida->first()?->via : $this->viaElegida();
    }

    /** La hoja (o la propuesta) tiene un hueco de una entidad pública tutora. */
    #[Computed]
    public function hayEntidad(): bool
    {
        if ($this->modal === 'subir') {
            return $this->hojaElegida->flatMap(fn (Consentimiento $c) => $c->otorgantes)->contains(fn ($o) => $o->entidad !== null);
        }

        return $this->propuesta instanceof OtorgantesEsperados && collect($this->propuesta->huecos)->contains(fn (HuecoFirma $h) => $h->esDeEntidad());
    }

    /** Desde el botón propio o desde la fila de la tarjeta, con el código de la hoja. */
    #[On('abrir-subir')]
    public function abrirSubir(?string $codigo = null): void
    {
        $this->cerrar();
        $this->modal = 'subir';
        $this->codigoHoja = $codigo === null ? '' : FolioGenerator::formatear($codigo);
        $this->fechaFirma = today()->toDateString();
    }

    public function updatedCodigoHoja(): void
    {
        $this->reset(['firmaron', 'resultados', 'firmaEntidad']);
        $this->limpiarCalculos();
    }

    public function updatedTipoId(): void
    {
        $this->reset(['via', 'firmaron', 'resultados']);
        $this->limpiarCalculos();
    }

    public function updatedVia(): void
    {
        $this->reset(['firmaron']);
        $this->limpiarCalculos();
    }

    public function subir(): void
    {
        $this->resetErrorBag();
        $hoja = $this->hojaElegida;
        if ($hoja->isEmpty()) {
            $this->addError('codigoHoja', 'No hay ninguna hoja pendiente con ese código que puedas registrar.');

            return;
        }

        try {
            foreach ($hoja as $consentimiento) {
                Gate::authorize('registrar', $consentimiento);
            }
            app(RegistroFirmaService::class)->subirFirmado($this->codigoHoja, $this->escaneo, $this->datosFirma(), $this->usuario());
        } catch (DomainException|AuthorizationException|\InvalidArgumentException $e) {
            $this->addError('registro', $e->getMessage());

            return;
        }

        $this->terminar('Hoja firmada registrada: queda pendiente de revisión.');
    }

    public function abrirExistente(): void
    {
        $this->cerrar();
        $this->modal = 'existente';
        $this->fechaFirma = today()->toDateString();
    }

    public function registrarExistente(): void
    {
        $this->resetErrorBag();
        $tipo = $this->tipoElegido;
        if ($tipo === null) {
            $this->addError('tipoId', 'Elige el tipo de consentimiento.');

            return;
        }

        try {
            Gate::authorize('generar', [Consentimiento::class, $tipo, $this->persona]);
            app(RegistroFirmaService::class)->registrarExistente($tipo, [$this->persona], $this->escaneo, $this->datosFirma(), $this->viaElegida(), $this->usuario());
        } catch (DomainException|AuthorizationException|\InvalidArgumentException $e) {
            $this->addError('registro', $e->getMessage());

            return;
        }

        $this->terminar('Consentimiento registrado: queda pendiente de revisión.');
    }

    public function cerrar(): void
    {
        $this->reset(['modal', 'tipoId', 'via', 'codigoHoja', 'firmaron', 'resultados', 'fechaFirma',
            'firmaEntidad', 'informadoFecha', 'informadoMedio', 'escaneo', 'soporte']);
        $this->resetErrorBag();
        $this->limpiarCalculos();
    }

    public function render(): View
    {
        return view('consentimientos::livewire.registrar-firmado');
    }

    private function terminar(string $aviso): void
    {
        $this->cerrar();
        unset($this->hojasPendientes);
        $this->dispatch('consentimiento-actualizado', aviso: $aviso);
    }

    private function datosFirma(): DatosFirma
    {
        $resultados = [];
        if ($this->apartados->isEmpty()) {
            if (isset($this->resultados['sin_apartados'])) {
                $resultados[DatosFirma::SIN_APARTADOS] = $this->resultados['sin_apartados'] === 'si';
            }
        } else {
            foreach ($this->apartados as $apartado) {
                if (isset($this->resultados[$apartado->codigo])) {
                    $resultados[$apartado->codigo] = $this->resultados[$apartado->codigo] === 'si';
                }
            }
        }

        $posibles = $this->firmantesPosibles;
        $firmantes = array_values(array_filter(array_map(fn (string $p) => $posibles[(int) $p]['id'] ?? null, $this->firmaron)));
        $informado = $this->viaDelRegistro === ViaAlternativa::Art156 && $this->informadoFecha !== ''
            ? ['fecha' => $this->informadoFecha, 'medio' => trim($this->informadoMedio)]
            : null;

        try {
            $fecha = Carbon::parse($this->fechaFirma)->startOfDay();
        } catch (\Throwable) {
            throw new \InvalidArgumentException('La fecha de la firma no es válida.');
        }

        return new DatosFirma($fecha, $resultados, $firmantes, $this->firmaEntidad, $this->soporte, $informado);
    }

    private function limpiarCalculos(): void
    {
        unset($this->tipoElegido, $this->propuesta, $this->hojaElegida, $this->firmantesPosibles, $this->apartados, $this->viaDelRegistro, $this->hayEntidad);
    }
}
