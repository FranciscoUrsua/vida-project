<?php

namespace Modules\Consentimientos\Livewire;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Services\PresentacionPersona;
use App\Support\FolioGenerator;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Modules\Centro\Models\AsignacionCentro;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\InscripcionCentro;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\RolDocumentoConsentimiento;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\ApartadoConsentimiento;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Services\GeneracionConsentimientoService;
use Modules\Consentimientos\Services\RegistroFirmaService;
use Modules\Consentimientos\Support\DatosFirma;
use Modules\Consentimientos\Support\HuecoFirma;
use Modules\Consentimientos\Support\Indeterminado;
use Modules\Consentimientos\Support\OtorgantesElegidos;
use Modules\Consentimientos\Support\OtorgantesEsperados;
use Modules\Documentos\Models\Documento;
use Modules\Documentos\Services\LecturaDocumentoService;
use Modules\Requisitos\Services\RequisitosDePersona;
use Modules\Requisitos\Support\RequisitoEnCentro;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tarjeta «Consentimientos» de la ficha (paso 7.1 y 7.2 de las instrucciones; §6 y §8 del diseño).
 *
 * Lista los consentimientos de la persona que el usuario puede ver (de todos los propietarios; los
 * reservados, solo con acceso a la Historia Social) y los requisitos que le aplican en los centros
 * donde está asignada o inscrita. Genera la hoja, sube el firmado, registra uno existente, revisa,
 * revoca y anula. Cada acción autoriza aquí y otra vez en su servicio.
 *
 * Las personas que pueden firmar viajan al navegador por su posición en la lista, nunca por su id:
 * una protegida que el usuario no ve sale como «Persona con protección especial».
 *
 * @property-read Ciudadano $persona
 * @property-read Collection<int, Consentimiento> $consentimientos
 * @property-read list<RequisitoEnCentro> $requisitos
 * @property-read Collection<int, TipoConsentimiento> $tiposDisponibles
 * @property-read TipoConsentimiento|null $tipoElegido
 * @property-read OtorgantesEsperados|Indeterminado|null $propuesta
 * @property-read Collection<int, Ciudadano> $hermanosPosibles
 * @property-read Collection<string, Collection<int, Consentimiento>> $hojasPendientes
 * @property-read Collection<int, Consentimiento> $hojaElegida
 * @property-read list<array{id: int|null, nombre: string, rol: string}> $firmantesPosibles
 * @property-read Collection<int, ApartadoConsentimiento> $apartados
 * @property-read ViaAlternativa|null $viaDelRegistro
 * @property-read bool $hayEntidad
 */
class ConsentimientosPersona extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $ciudadanoId;

    /** generar | subir | existente | revocar | anular */
    public ?string $modal = null;

    public ?int $tipoId = null;

    public string $via = '';

    /** @var array<int, string> Hueco => posición del candidato elegido. */
    public array $elegidos = [];

    /** @var array<int, string> Hueco libre (resolución judicial) => posición en la lista de relacionados. */
    public array $libres = [];

    /** @var list<string> Posiciones de los hermanos añadidos a la hoja. */
    public array $hermanos = [];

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

    #[Locked]
    public ?int $objetivoId = null;

    public string $motivo = '';

    public ?string $aviso = null;

    public function mount(int $ciudadanoId): void
    {
        $this->ciudadanoId = $ciudadanoId;
        Gate::authorize('view', $this->persona);
    }

    // -------------------------------------------------------------------------
    // Lo que se muestra
    // -------------------------------------------------------------------------

    #[Computed]
    public function persona(): Ciudadano
    {
        return Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->findOrFail($this->ciudadanoId);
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
     * Los requisitos que aplican a la persona en los centros donde está asignada o inscrita.
     *
     * @return list<RequisitoEnCentro>
     */
    #[Computed]
    public function requisitos(): array
    {
        $ids = AsignacionCentro::where('ciudadano_id', $this->ciudadanoId)->vigentes()->pluck('centro_id')
            ->merge(InscripcionCentro::where('ciudadano_id', $this->ciudadanoId)->activas()->pluck('centro_id'))
            ->unique();

        return app(RequisitosDePersona::class)->enCentros($this->persona, Centro::whereIn('id', $ids)->orderBy('nombre')->get(), $this->usuario());
    }

    /** @return Collection<int, TipoConsentimiento> */
    #[Computed]
    public function tiposDisponibles(): Collection
    {
        $tipos = app(GeneracionConsentimientoService::class)->tiposDisponibles($this->usuario(), $this->persona);

        return (new EloquentCollection($tipos->all()))->load(['propietario', 'versionPublicada.apartados', 'vias'])->toBase();
    }

    #[Computed]
    public function tipoElegido(): ?TipoConsentimiento
    {
        return $this->tiposDisponibles->firstWhere('id', $this->tipoId);
    }

    /** Quién debe firmar por la persona hoy con el tipo y la vía elegidos. */
    #[Computed]
    public function propuesta(): OtorgantesEsperados|Indeterminado|null
    {
        $tipo = $this->tipoElegido;

        return $tipo === null ? null : app(GeneracionConsentimientoService::class)->propuesta($tipo, $this->persona, $this->usuario(), $this->viaElegida());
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

        return Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->whereIn('id', $ids)->orderBy('id')->get()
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

    /**
     * Hojas pendientes de firma de la persona que el usuario puede subir, por código.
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

    /**
     * Personas relacionadas con la persona, para el hueco libre de una resolución judicial.
     *
     * @return Collection<int, Ciudadano>
     */
    public function relacionados(): Collection
    {
        $ids = CiudadanoRelacion::activas()->where('ciudadano_id', $this->ciudadanoId)->pluck('ciudadano_relacionado_id');

        return Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->whereIn('id', $ids)->orderBy('id')->get()->toBase();
    }

    /** Nombre de una persona tal como el usuario la puede ver. */
    public function nombre(?Ciudadano $persona): string
    {
        return PresentacionPersona::paraListado($persona, $this->usuario())['nombre'];
    }

    /** URL del documento firmado, si el usuario lo puede ver. */
    public function urlFirmado(Consentimiento $consentimiento): ?string
    {
        $documento = $consentimiento->documentos->firstWhere('rol', RolDocumentoConsentimiento::Firmado)?->documento;

        return $documento instanceof Documento && Gate::allows('view', $documento) ? app(LecturaDocumentoService::class)->urlTemporal($documento) : null;
    }

    // -------------------------------------------------------------------------
    // Generar
    // -------------------------------------------------------------------------

    public function abrirGenerar(): void
    {
        $this->cerrar();
        $this->modal = 'generar';
    }

    public function updatedTipoId(): void
    {
        $this->reset(['via', 'elegidos', 'libres', 'hermanos', 'firmaron', 'resultados']);
        $this->limpiarCalculos();
    }

    public function updatedVia(): void
    {
        $this->reset(['elegidos', 'libres', 'hermanos', 'firmaron']);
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

        $this->aviso = "Hoja {$pdf->codigoHoja} generada: queda pendiente de firma 30 días.";
        $this->cerrar();
        unset($this->consentimientos, $this->hojasPendientes);

        return response()->streamDownload(fn () => print ($pdf->contenido), $pdf->nombreFichero, ['Content-Type' => 'application/pdf']);
    }

    // -------------------------------------------------------------------------
    // Subir firmado y registrar existente
    // -------------------------------------------------------------------------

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

        $this->aviso = 'Hoja firmada registrada: queda pendiente de revisión.';
        $this->cerrar();
        unset($this->consentimientos, $this->hojasPendientes);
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

        $this->aviso = 'Consentimiento registrado: queda pendiente de revisión.';
        $this->cerrar();
        unset($this->consentimientos, $this->hojasPendientes);
    }

    // -------------------------------------------------------------------------
    // Revisar, revocar y anular
    // -------------------------------------------------------------------------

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

        $this->aviso = 'Revisado.';
        unset($this->consentimientos, $this->hojasPendientes, $this->requisitos);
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

        $this->aviso = 'Consentimiento revocado.';
        $this->cerrar();
        unset($this->consentimientos, $this->requisitos);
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

        $this->aviso = 'Consentimiento anulado.';
        $this->cerrar();
        unset($this->consentimientos, $this->hojasPendientes, $this->requisitos);
    }

    public function cerrar(): void
    {
        $this->reset(['modal', 'tipoId', 'via', 'elegidos', 'libres', 'hermanos', 'codigoHoja', 'firmaron', 'resultados', 'fechaFirma',
            'firmaEntidad', 'informadoFecha', 'informadoMedio', 'escaneo', 'soporte', 'objetivoId', 'motivo']);
        $this->resetErrorBag();
        $this->limpiarCalculos();
    }

    public function render(): View
    {
        return view('consentimientos::livewire.consentimientos-persona');
    }

    // -------------------------------------------------------------------------
    // Privados
    // -------------------------------------------------------------------------

    private function usuario(): User
    {
        /** @var User */
        return Auth::user();
    }

    private function viaElegida(): ?ViaAlternativa
    {
        $via = ViaAlternativa::tryFrom($this->via);

        return $via !== null && $this->tipoElegido?->vias->contains('via', $via) ? $via : null;
    }

    /** Un consentimiento de la persona de la tarjeta: ninguno de otra persona entra por aquí. */
    private function deLaPersona(int $id): Consentimiento
    {
        return Consentimiento::where('titular_id', $this->ciudadanoId)->findOrFail($id);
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
        unset($this->tipoElegido, $this->propuesta, $this->hermanosPosibles, $this->hojaElegida, $this->firmantesPosibles, $this->apartados, $this->viaDelRegistro, $this->hayEntidad);
    }
}
