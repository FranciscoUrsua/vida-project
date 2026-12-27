<?php

namespace Modules\Consentimientos\Livewire;

use App\Models\Ciudadano;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\RolDocumentoConsentimiento;
use Modules\Consentimientos\Livewire\Concerns\PersonaDeLaTarjeta;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Services\PropuestaProteccion;
use Modules\Consentimientos\Services\RegistroFirmaService;
use Modules\Documentos\Models\Documento;
use Modules\Documentos\Services\LecturaDocumentoService;

/**
 * Tarjeta «Consentimientos» de la ficha (paso 7.1 y 7.2 de las instrucciones; §6 y §8 del diseño).
 *
 * Lista los consentimientos de la persona que el usuario puede ver (de todos los propietarios; los
 * reservados, solo con acceso a la Historia Social) y los revisa, revoca y anula. Generar la hoja,
 * subirla firmada o registrar una existente, y los requisitos de la persona, van en sus componentes
 * (`GenerarConsentimiento`, `RegistrarFirmado` y `RequisitosPersonaCard`; correcciones 11-14,
 * tarea 7), que avisan con `consentimiento-actualizado`. Cada acción autoriza aquí y otra vez en su
 * servicio.
 *
 * @property-read Collection<int, Consentimiento> $consentimientos
 * @property-read Collection<string, Collection<int, Consentimiento>> $hojasPendientes
 * @property-read Collection<int, Ciudadano> $candidatosProteccion
 */
class ConsentimientosPersona extends Component
{
    use PersonaDeLaTarjeta;
    use WithFileUploads;

    #[Locked]
    public int $ciudadanoId;

    /** revocar | anular */
    public ?string $modal = null;

    /** @var TemporaryUploadedFile|null Documento de la revocación. */
    public $soporte = null;

    #[Locked]
    public ?int $objetivoId = null;

    public string $motivo = '';

    public ?string $aviso = null;

    /** Consentimiento revisado cuya hoja propone proteger a alguien (art. 156, §6.2). */
    #[Locked]
    public ?int $propuestaId = null;

    /** @var array<int, string> Motivo de cada protección, por persona. */
    public array $motivosProteccion = [];

    #[Locked]
    public bool $personaMarcada = false;

    public function mount(int $ciudadanoId): void
    {
        $this->ciudadanoId = $ciudadanoId;
        Gate::authorize('view', $this->persona);
    }

    /** @return Collection<int, Consentimiento> */
    #[Computed]
    public function consentimientos(): Collection
    {
        return Consentimiento::where('titular_id', $this->ciudadanoId)
            ->with(['tipo.propietario', 'version', 'otorgantes.ciudadano', 'documentos.documento'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Consentimiento $c) => Gate::allows('view', $c))
            ->values()
            ->toBase();
    }

    /**
     * Hojas pendientes de firma que el usuario puede subir, por código: para el botón de cada fila.
     *
     * @return Collection<string, Collection<int, Consentimiento>>
     */
    #[Computed]
    public function hojasPendientes(): Collection
    {
        return $this->consentimientos
            ->filter(fn (Consentimiento $c) => $c->estado === EstadoConsentimiento::PendienteFirma && $c->codigo_hoja !== null && Gate::allows('registrar', $c))
            ->groupBy('codigo_hoja');
    }

    /** URL del documento firmado, si el usuario lo puede ver. */
    public function urlFirmado(Consentimiento $consentimiento): ?string
    {
        $documento = $consentimiento->documentos->firstWhere('rol', RolDocumentoConsentimiento::Firmado)?->documento;

        return $documento instanceof Documento && Gate::allows('view', $documento) ? app(LecturaDocumentoService::class)->urlTemporal($documento) : null;
    }

    public function revisar(int $id): void
    {
        $consentimiento = $this->deLaPersona($id);

        try {
            Gate::authorize('revisar', $consentimiento);
            app(RegistroFirmaService::class)->revisar($consentimiento, $this->usuario());
        } catch (DomainException|AuthorizationException $e) {
            $this->addError('accion', $e->getMessage());

            return;
        }

        $this->propuestaId = $id;
        $this->motivosProteccion = [];
        $this->terminar('Revisado.');
    }

    /**
     * A quién se propone proteger tras la revisión; vacío si no procede o el usuario no puede.
     *
     * @return Collection<int, Ciudadano>
     */
    #[Computed]
    public function candidatosProteccion(): Collection
    {
        $revisado = $this->propuestaId === null
            ? null
            : Consentimiento::where('titular_id', $this->ciudadanoId)->find($this->propuestaId);

        return $revisado === null ? collect() : app(PropuestaProteccion::class)->candidatos($revisado, $this->usuario());
    }

    public function proteger(int $personaId): void
    {
        $this->resetErrorBag();

        try {
            app(PropuestaProteccion::class)->proteger($this->deLaPersona((int) $this->propuestaId), $personaId, $this->usuario(), $this->motivosProteccion[$personaId] ?? '');
        } catch (ValidationException $e) {
            $this->addError("motivosProteccion.{$personaId}", $e->getMessage());

            return;
        } catch (AuthorizationException $e) {
            unset($this->candidatosProteccion);
            $this->addError('accion', $e->getMessage());

            return;
        }

        $this->personaMarcada = $this->personaMarcada || $personaId === $this->ciudadanoId;
        $this->aviso = 'Protección especial marcada.';
        unset($this->motivosProteccion[$personaId], $this->candidatosProteccion, $this->consentimientos, $this->hojasPendientes);

        if ($this->candidatosProteccion->isEmpty()) {
            $this->cerrarPropuesta();
        }
    }

    public function cerrarPropuesta(): void
    {
        $this->reset(['propuestaId', 'motivosProteccion']);
        unset($this->candidatosProteccion);

        if ($this->personaMarcada) {
            // La ficha y la cabecera se repintan con la nueva regla de acceso, como en ProteccionPersona
            $this->redirectRoute('ciudadania.ciudadano.ficha', $this->ciudadanoId, navigate: true);
        }
    }

    public function abrirRevocar(int $id): void
    {
        Gate::authorize('revocar', $this->deLaPersona($id));
        $this->cerrar();
        $this->objetivoId = $id;
        $this->modal = 'revocar';
    }

    public function revocar(): void
    {
        $this->resetErrorBag();
        $consentimiento = $this->deLaPersona((int) $this->objetivoId);

        try {
            Gate::authorize('revocar', $consentimiento);
            app(RegistroFirmaService::class)->revocar($consentimiento, $this->usuario(), trim($this->motivo), $this->soporte);
        } catch (DomainException|AuthorizationException $e) {
            $this->addError('motivo', $e->getMessage());

            return;
        }

        $this->cerrar();
        $this->terminar('Consentimiento revocado.');
    }

    public function abrirAnular(int $id): void
    {
        Gate::authorize('anular', $this->deLaPersona($id));
        $this->cerrar();
        $this->objetivoId = $id;
        $this->modal = 'anular';
    }

    public function anular(): void
    {
        $this->resetErrorBag();
        $consentimiento = $this->deLaPersona((int) $this->objetivoId);

        try {
            Gate::authorize('anular', $consentimiento);
            app(RegistroFirmaService::class)->anular($consentimiento, $this->usuario(), trim($this->motivo));
        } catch (DomainException|AuthorizationException $e) {
            $this->addError('motivo', $e->getMessage());

            return;
        }

        $this->cerrar();
        $this->terminar('Consentimiento anulado.');
    }

    /** Lo emiten la tarjeta y sus modales al cambiar un consentimiento; el aviso, si lo traen. */
    #[On('consentimiento-actualizado')]
    public function actualizado(?string $aviso = null): void
    {
        if ($aviso !== null) {
            $this->aviso = $aviso;
        }
        unset($this->consentimientos, $this->hojasPendientes);
    }

    public function cerrar(): void
    {
        $this->reset(['modal', 'soporte', 'objetivoId', 'motivo']);
        $this->resetErrorBag();
    }

    public function render(): View
    {
        return view('consentimientos::livewire.consentimientos-persona');
    }

    private function terminar(string $aviso): void
    {
        $this->aviso = $aviso;
        unset($this->consentimientos, $this->hojasPendientes);
        $this->dispatch('consentimiento-actualizado');
    }

    /** Un consentimiento de la persona de la tarjeta: ninguno de otra persona entra por aquí. */
    private function deLaPersona(int $id): Consentimiento
    {
        return Consentimiento::where('titular_id', $this->ciudadanoId)->findOrFail($id);
    }
}
