<?php

namespace Modules\Comunitaria\Http\Livewire;

use App\Models\CatalogoSistema;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Comunitaria\Data\ReglasDirectorio;
use Modules\Comunitaria\Http\Livewire\Concerns\ResuelveCentroComunitario;
use Modules\Comunitaria\Models\ActividadComunitaria;
use Modules\Comunitaria\Models\ContactoComunitario;
use Modules\Comunitaria\Models\EntidadComunitaria;
use Modules\Comunitaria\Models\EspacioComunitario;
use Modules\Comunitaria\Models\ReunionComunitaria;
use Modules\Comunitaria\Models\VinculoComunitario;
use Modules\Comunitaria\Services\DirectorioService;
use Modules\Comunitaria\Services\VinculoService;

/**
 * Ficha de un espacio o una entidad del directorio (paso 6.3): datos, contactos (referencia
 * destacada; alta, edición y baja con elección de nueva referencia), entidades participantes y la
 * sección «Mi centro» con el vínculo, sus reuniones y actividades. El directorio lo ve cualquiera
 * con el módulo; «Mi centro», solo quien lee ese centro (RN-11). Cada acción vuelve a autorizar
 * en el servicio.
 *
 * @property-read EspacioComunitario|EntidadComunitaria $elemento
 * @property-read Centro|null $centro
 * @property-read VinculoComunitario|null $vinculo
 * @property-read Collection<int, ContactoComunitario> $contactos
 * @property-read Collection<int, ReunionComunitaria> $reuniones
 * @property-read Collection<int, ActividadComunitaria> $actividadesVinculo
 */
class FichaPage extends Component
{
    use ResuelveCentroComunitario;

    /** @var string espacio / entidad */
    #[Locked]
    public string $tipo = 'entidad';

    /** @var int Id del espacio o la entidad */
    #[Locked]
    public int $elementoId;

    /** @var int|null Centro del selector */
    #[Url(as: 'centro')]
    public ?int $centroId = null;

    /** @var string|null Modal abierto: datos, contacto, baja_contacto, baja, vinculo, baja_vinculo */
    public ?string $modal = null;

    /** @var array<string, mixed> Campos del formulario abierto */
    public array $form = [];

    /** @var int|null Contacto del formulario abierto */
    public ?int $contactoId = null;

    /** @var string|null Mensaje tras una acción */
    public ?string $aviso = null;

    /**
     * Carga el espacio o la entidad y comprueba que el usuario ve el directorio.
     *
     * @param string $tipo
     * @param int $id
     *
     * @return void
     */
    public function mount(string $tipo, int $id): void
    {
        $this->tipo = $tipo === 'espacio' ? 'espacio' : 'entidad';
        $this->elementoId = $id;
        Gate::authorize('view', $this->elemento);
    }

    /**
     * Espacio o entidad de la ficha.
     *
     * @return EspacioComunitario|EntidadComunitaria
     */
    #[Computed]
    public function elemento(): EspacioComunitario|EntidadComunitaria
    {
        return $this->tipo === 'espacio' ? EspacioComunitario::findOrFail($this->elementoId) : EntidadComunitaria::findOrFail($this->elementoId);
    }

    /** Máximo por trayecto del centro, para el `max` del formulario; el rango lo valida el servicio. */
    #[Computed]
    public function desplazamientoMaximo(): ?int
    {
        return $this->centro === null ? null : app(ConfiguracionEfectivaCentro::class)->desplazamientoMaximo($this->centro);
    }

    /**
     * Centro de «Mi centro» (null si el usuario no lee ninguno: otro centro, solo directorio).
     *
     * @return Centro|null
     */
    #[Computed]
    public function centro(): ?Centro
    {
        return $this->centroTrabajo();
    }

    /**
     * Vínculo activo de mi centro con el espacio o la entidad.
     *
     * @return VinculoComunitario|null
     */
    #[Computed]
    public function vinculo(): ?VinculoComunitario
    {
        if ($this->centro === null) {
            return null;
        }

        return $this->elemento->vinculos()->where('activo', true)->where('centro_id', $this->centro->id)->with('referente')->first();
    }

    /**
     * Contactos activos, la referencia primero.
     *
     * @return Collection<int, ContactoComunitario>
     */
    #[Computed]
    public function contactos(): Collection
    {
        return $this->elemento->contactosActivos()->get();
    }

    /**
     * Reuniones del vínculo de mi centro (las canceladas, no), de la más reciente a la más antigua.
     *
     * @return Collection<int, ReunionComunitaria>
     */
    #[Computed]
    public function reuniones(): Collection
    {
        if ($this->vinculo === null) {
            return new Collection;
        }

        return ReunionComunitaria::where('vinculo_comunitario_id', $this->vinculo->id)
            ->whereHas('evento', fn ($q) => $q->where('estado', '!=', 'cancelado'))
            ->with('evento')
            ->get()
            ->sortByDesc(fn (ReunionComunitaria $r) => $r->evento->fecha->toDateString().$r->evento->hora_inicio)
            ->values();
    }

    /**
     * Actividades de mi centro organizadas con este vínculo.
     *
     * @return Collection<int, ActividadComunitaria>
     */
    #[Computed]
    public function actividadesVinculo(): Collection
    {
        if ($this->vinculo === null) {
            return new Collection;
        }

        return $this->vinculo->actividades()->orderByDesc('actividades_comunitarias.id')->get();
    }

    /**
     * Si el usuario edita el directorio.
     *
     * @return bool
     */
    public function puedeEditar(): bool
    {
        return Gate::allows('update', $this->elemento);
    }

    /**
     * Si el usuario gestiona vínculos de su centro (o los administra).
     *
     * @return bool
     */
    public function puedeVincular(): bool
    {
        return $this->centro !== null && Gate::allows('create', [VinculoComunitario::class, $this->centro]);
    }

    /**
     * Si el usuario programa reuniones en su centro.
     *
     * @return bool
     */
    public function puedeProgramar(): bool
    {
        return $this->centro !== null && Gate::allows('programar', [ReunionComunitaria::class, $this->centro]);
    }

    /**
     * Abre un formulario.
     *
     * @param string $modal
     * @param int|null $contactoId
     *
     * @return void
     */
    public function abrir(string $modal, ?int $contactoId = null): void
    {
        $this->resetErrorBag();
        $this->modal = $modal;
        $this->contactoId = $contactoId;
        $this->form = match ($modal) {
            'datos' => $this->elemento->only(['nombre', 'tipo_espacio', 'tipo_entidad', 'sector', 'nif', 'direccion', 'telefono', 'email', 'web', 'descripcion', 'convoca_texto', 'periodicidad_texto']),
            'contacto' => $contactoId === null ? [] : ContactoComunitario::findOrFail($contactoId)->only(['nombre', 'apellidos', 'cargo', 'telefono', 'email', 'observaciones']),
            'vinculo' => $this->vinculo?->only(['rol_centro', 'referente_usuario_id', 'desplazamiento_ida_min', 'desplazamiento_vuelta_min', 'observaciones']) ?? [],
            default => [],
        };
    }

    /**
     * Cierra el formulario abierto.
     *
     * @return void
     */
    public function cerrar(): void
    {
        $this->modal = null;
    }

    /**
     * Guarda los datos del espacio o la entidad.
     *
     * @return void
     */
    public function guardarDatos(): void
    {
        $this->validate(ReglasDirectorio::comunes('form.'), [], ReglasDirectorio::atributos('form.'));
        $this->ejecutar(fn () => app(DirectorioService::class)->actualizar($this->elemento, $this->form, Auth::user()), 'Datos guardados.');
    }

    /**
     * Añade o edita un contacto.
     *
     * @return void
     */
    public function guardarContacto(): void
    {
        $this->validate(ReglasDirectorio::contacto('form.'), [], ReglasDirectorio::atributos('form.'));
        $servicio = app(DirectorioService::class);
        $this->ejecutar(fn () => $this->contactoId === null
            ? $servicio->anadirContacto($this->elemento, $this->form, Auth::user())
            : $servicio->actualizarContacto($this->contactoDelElemento($this->contactoId), $this->form, Auth::user()), 'Contacto guardado.');
    }

    /**
     * Marca un contacto como la referencia.
     *
     * @param int $contactoId
     *
     * @return void
     */
    public function marcarReferencia(int $contactoId): void
    {
        $this->ejecutar(fn () => app(DirectorioService::class)->marcarReferencia($this->contactoDelElemento($contactoId), Auth::user()), 'Referencia cambiada.');
    }

    /**
     * Da de baja el contacto del formulario (con nueva referencia si era la referencia).
     *
     * @return void
     */
    public function darDeBajaContacto(): void
    {
        $nueva = filled($this->form['nueva_referencia_id'] ?? null) ? $this->contactoDelElemento((int) $this->form['nueva_referencia_id']) : null;
        $this->ejecutar(fn () => app(DirectorioService::class)->darDeBajaContacto($this->contactoDelElemento((int) $this->contactoId), (string) ($this->form['motivo'] ?? ''), $nueva, Auth::user()), 'Contacto dado de baja.');
    }

    /**
     * Da de baja el espacio o la entidad del directorio.
     *
     * @return void
     */
    public function darDeBaja(): void
    {
        $this->ejecutar(fn () => app(DirectorioService::class)->darDeBaja($this->elemento, (string) ($this->form['motivo'] ?? ''), Auth::user()), 'Dado de baja en el directorio.');
    }

    /**
     * Crea o edita el vínculo de mi centro.
     *
     * @return void
     */
    public function guardarVinculo(): void
    {
        $this->validate([
            'form.desplazamiento_ida_min' => 'nullable|integer',
            'form.desplazamiento_vuelta_min' => 'nullable|integer',
        ], [], ['form.desplazamiento_ida_min' => 'desplazamiento de ida', 'form.desplazamiento_vuelta_min' => 'desplazamiento de vuelta']);
        $datos = array_map(fn ($v) => $v === '' ? null : $v, $this->form);
        $servicio = app(VinculoService::class);
        $centro = $this->centro;
        abort_if($centro === null, 403);

        $this->ejecutar(fn () => $this->vinculo === null
            ? $servicio->crear($centro, $this->elemento, $datos, Auth::user())
            : $servicio->actualizar($this->vinculo, $datos, Auth::user()), 'Vínculo guardado.');
    }

    /**
     * Da de baja el vínculo de mi centro (no si tiene reuniones o sesiones futuras).
     *
     * @return void
     */
    public function darDeBajaVinculo(): void
    {
        $vinculo = $this->vinculo;
        abort_if($vinculo === null, 404);
        $this->ejecutar(fn () => app(VinculoService::class)->darDeBaja($vinculo, (string) ($this->form['motivo'] ?? ''), Auth::user()), 'Vínculo dado de baja.');
    }

    /**
     * Opciones de un catálogo del módulo.
     *
     * @param string $grupo
     *
     * @return array<string, string>
     */
    public function catalogo(string $grupo): array
    {
        return CatalogoSistema::deGrupo('comunitaria.'.$grupo)->pluck('etiqueta', 'clave')->all();
    }

    /**
     * Profesionales del centro que pueden ser referentes del vínculo.
     *
     * @return array<int, string>
     */
    public function referentesPosibles(): array
    {
        if ($this->centro === null) {
            return [];
        }

        return User::whereHas('adscripcionesVigentes', fn ($q) => $q->where('unidad_organizativa_id', $this->centro->unidad_organizativa_id))
            ->whereNull('desactivado_en')->get()
            ->mapWithKeys(fn (User $u) => [$u->id => $u->nombreVisible()])->sort()->all();
    }

    /**
     * Si el evento de una reunión ya ha pasado.
     *
     * @param EventoAgenda $evento
     *
     * @return bool
     */
    public function pasado(EventoAgenda $evento): bool
    {
        return $evento->fecha->toDateString() < today()->toDateString();
    }

    /**
     * Pinta la ficha.
     *
     * @return View
     */
    public function render(): View
    {
        return view('comunitaria::livewire.ficha-page')->layout(Auth::user()?->layoutOperativo() ?? 'layouts.operativo');
    }

    /**
     * Ejecuta una acción del servicio: los errores de dominio se enseñan en el formulario.
     *
     * @param callable $accion
     * @param string $ok
     *
     * @return void
     */
    private function ejecutar(callable $accion, string $ok): void
    {
        try {
            $accion();
        } catch (DomainException $e) {
            $this->addError('form', $e->getMessage());

            return;
        }

        $this->modal = null;
        $this->aviso = $ok;
        unset($this->elemento, $this->vinculo, $this->contactos, $this->reuniones, $this->actividadesVinculo);
    }

    /**
     * Contacto de este espacio o entidad (404 si es de otro).
     *
     * @param int $id
     *
     * @return ContactoComunitario
     */
    private function contactoDelElemento(int $id): ContactoComunitario
    {
        return ContactoComunitario::where('contactable_type', $this->elemento->getMorphClass())
            ->where('contactable_id', $this->elemento->id)
            ->findOrFail($id);
    }
}
