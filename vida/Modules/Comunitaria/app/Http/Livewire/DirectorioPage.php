<?php

namespace Modules\Comunitaria\Http\Livewire;

use App\Models\CatalogoSistema;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Comunitaria\Models\EntidadComunitaria;
use Modules\Comunitaria\Models\EspacioComunitario;
use Modules\Comunitaria\Services\DirectorioService;
use Modules\Comunitaria\Support\EnlaceComunitario;
use Modules\Organizacion\Models\Barrio;
use Modules\Organizacion\Models\Distrito;

/**
 * Directorio comunitario común (paso 6.2): buscador de espacios y entidades con filtros (tipo,
 * sector, temática, «con vínculo de mi centro») y alta en dos pasos (datos y primer contacto) con
 * el aviso de posibles duplicados antes de guardar (RN-02, RN-04). Lo ven todos los centros con
 * el módulo; lo editan quienes tienen `comunitaria.directorio_editar`.
 *
 * @property-read Collection<int, EspacioComunitario|EntidadComunitaria> $resultados
 * @property-read bool $puedeCrear
 */
class DirectorioPage extends Component
{
    /** @var string Texto de búsqueda */
    public string $busqueda = '';

    /** @var string todos / espacio / entidad */
    public string $filtroTipo = 'todos';

    /** @var string Sector (entidades) */
    public string $filtroSector = '';

    /** @var string Temática (espacios) */
    public string $filtroTematica = '';

    /** @var bool Solo los que tienen vínculo activo con mi centro */
    public bool $soloMiCentro = false;

    /** @var bool Formulario de alta abierto */
    public bool $altaAbierta = false;

    /** @var string espacio / entidad */
    public string $altaTipo = 'entidad';

    /** @var int 1 = datos, 2 = primer contacto */
    public int $paso = 1;

    /** @var array<string, mixed> Datos del espacio o la entidad */
    public array $datos = [];

    /** @var list<string> Temáticas del espacio */
    public array $tematicas = [];

    /** @var array<string, string|null> Primer contacto */
    public array $contacto = [];

    /** @var list<array{nombre: string, url: string}> Posibles duplicados del alta */
    public array $duplicados = [];

    /**
     * Comprueba que el usuario puede ver el directorio.
     *
     * @return void
     */
    public function mount(): void
    {
        Gate::authorize('viewAny', EspacioComunitario::class);
    }

    /**
     * Espacios y entidades que cumplen los filtros.
     *
     * @return Collection<int, EspacioComunitario|EntidadComunitaria>
     */
    #[Computed]
    public function resultados(): Collection
    {
        $resultados = collect();

        if ($this->filtroTipo !== 'entidad') {
            $espacios = $this->filtrar(EspacioComunitario::query());
            if ($this->filtroTematica !== '') {
                $espacios->whereIn('id', DB::table('espacio_comunitario_tematica')->where('tematica', $this->filtroTematica)->select('espacio_comunitario_id'));
            }
            $resultados = $resultados->concat($espacios->get());
        }

        if ($this->filtroTipo !== 'espacio' && $this->filtroTematica === '') {
            $entidades = $this->filtrar(EntidadComunitaria::query());
            if ($this->filtroSector !== '') {
                $entidades->where('sector', $this->filtroSector);
            }
            $resultados = $resultados->concat($entidades->get());
        }

        return $resultados->sortBy('nombre', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /**
     * Si el usuario puede dar de alta en el directorio.
     *
     * @return bool
     */
    #[Computed]
    public function puedeCrear(): bool
    {
        return Gate::allows('create', EntidadComunitaria::class);
    }

    /**
     * Abre el alta de un espacio o una entidad.
     *
     * @param string $tipo espacio / entidad
     *
     * @return void
     */
    public function abrirAlta(string $tipo): void
    {
        Gate::authorize('create', EntidadComunitaria::class);
        $this->resetErrorBag();
        $this->altaTipo = $tipo === 'espacio' ? 'espacio' : 'entidad';
        $this->paso = 1;
        $this->datos = ['ambito_tipo' => ''];
        $this->tematicas = [];
        $this->contacto = [];
        $this->duplicados = [];
        $this->altaAbierta = true;
    }

    /**
     * Cierra el alta sin guardar.
     *
     * @return void
     */
    public function cerrarAlta(): void
    {
        $this->altaAbierta = false;
    }

    /**
     * Pasa a los datos del primer contacto, enseñando antes los posibles duplicados (avisan, no impiden).
     *
     * @return void
     */
    public function siguiente(): void
    {
        $obligatorios = $this->altaTipo === 'espacio'
            ? ['datos.nombre' => 'required|string|max:255', 'datos.tipo_espacio' => 'required|string']
            : ['datos.nombre' => 'required|string|max:255', 'datos.tipo_entidad' => 'required|string', 'datos.sector' => 'required|string'];
        $this->validate($obligatorios + ['datos.email' => 'nullable|email'], [], ['datos.nombre' => 'nombre', 'datos.tipo_espacio' => 'tipo de espacio', 'datos.tipo_entidad' => 'tipo de entidad', 'datos.sector' => 'sector']);

        $this->duplicados = array_map(fn ($m) => ['nombre' => $m->nombre, 'url' => EnlaceComunitario::deElemento($m)], app(DirectorioService::class)->posiblesDuplicados($this->altaTipo, $this->datos));
        $this->paso = 2;
    }

    /**
     * Vuelve a los datos.
     *
     * @return void
     */
    public function anterior(): void
    {
        $this->paso = 1;
    }

    /**
     * Guarda el alta con su primer contacto y abre la ficha.
     *
     * @return mixed
     */
    public function guardarAlta(): mixed
    {
        $this->validate(['contacto.nombre' => 'required|string|max:255', 'contacto.email' => 'nullable|email'], [], ['contacto.nombre' => 'nombre del contacto']);

        $datos = $this->datos;
        $datos['ambito_tipo'] = filled($datos['ambito_tipo'] ?? null) ? $datos['ambito_tipo'] : null;
        $datos['ambito_id'] = $datos['ambito_tipo'] === null ? null : ($datos['ambito_id'] ?? null);

        try {
            $servicio = app(DirectorioService::class);
            $elemento = $this->altaTipo === 'espacio'
                ? $servicio->crearEspacio($datos, $this->contacto, Auth::user(), $this->tematicas)
                : $servicio->crearEntidad($datos, $this->contacto, Auth::user());
        } catch (DomainException $e) {
            $this->addError('contacto', $e->getMessage());

            return null;
        }

        return $this->redirect(EnlaceComunitario::deElemento($elemento), navigate: true);
    }

    /**
     * Opciones de un catálogo del módulo.
     *
     * @param string $grupo Sufijo del grupo (`tipo_espacio`, `sector`…).
     *
     * @return array<string, string>
     */
    public function catalogo(string $grupo): array
    {
        return CatalogoSistema::deGrupo('comunitaria.'.$grupo)->pluck('etiqueta', 'clave')->all();
    }

    /**
     * Distritos y barrios para el ámbito territorial.
     *
     * @return array<string, array<int, string>>
     */
    public function ambitos(): array
    {
        return [
            'distrito' => Distrito::orderBy('nombre')->pluck('nombre', 'id')->all(),
            'barrio' => Barrio::orderBy('nombre')->pluck('nombre', 'id')->all(),
        ];
    }

    /**
     * Pinta el directorio.
     *
     * @return View
     */
    public function render(): View
    {
        return view('comunitaria::livewire.directorio-page')->layout(Auth::user()?->layoutOperativo() ?? 'layouts.operativo');
    }

    /**
     * Filtros comunes (texto, activos y vínculo de mi centro).
     *
     * @template TModelo of EspacioComunitario|EntidadComunitaria
     *
     * @param Builder<TModelo> $query
     *
     * @return Builder<TModelo>
     */
    private function filtrar(Builder $query): Builder
    {
        $query->where('activo', true);

        if (trim($this->busqueda) !== '') {
            $query->where('nombre', 'ilike', '%'.trim($this->busqueda).'%');
        }

        if ($this->soloMiCentro) {
            $centroId = app(CentroDeUsuario::class)->centroActivo(Auth::user())?->id;
            $query->whereHas('vinculos', fn ($v) => $v->where('activo', true)->where('centro_id', (int) $centroId));
        }

        return $query;
    }
}
