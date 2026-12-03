<?php

namespace Modules\Supervision\Http\Livewire;

use App\Livewire\Concerns\OrdenaPorColumnas;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Intervencion\Services\Asignacion\PendientesSalida;
use Modules\Intervencion\Services\Asignacion\SalidaCentroBloqueada;
use Modules\Intervencion\Services\Asignacion\SalidaCentroService;
use Modules\Usuarios\Models\Cargo;
use Modules\Usuarios\Models\Profesional;
use Modules\Usuarios\Models\TipoRelacionProfesional;
use Modules\Usuarios\Models\Titulacion;
use Modules\Usuarios\Rules\DniNie;

/**
 * Pantalla «Mi equipo» para el módulo de Supervisión.
 *
 * Gestión del ciclo de vida de los profesionales adscritos a la UO del supervisor:
 * alta, edición, desactivación (RN-20 y RN-22), reactivación desde el filtro
 * «Desactivados» (L9), cambio de perfil horario y suplencias. «Casos» despliega las
 * historias de las que cada profesional es referencia en el centro, con «Cambiar
 * referencia» en cada una (pieza compartida `supervision.casos-profesional`).
 * Solo gestiona la entidad Profesional, no la cuenta de Usuario (que gestiona adm_usuarios).
 * Las dos tablas (equipo y desactivados) se ordenan por nombre; no tienen columnas numéricas.
 *
 * @property-read Collection<int, Profesional> $profesionales
 * @property-read Collection<int, Profesional> $desactivados
 * @property bool $verDesactivados
 * @property int|null $casosDeProfesionalId
 * @property-read Centro|null $centroActivo
 * @property-read array<int, string> $estadosHorario
 * @property bool $modalAltaAbierto
 * @property string $nuevoNombre
 * @property int|null $nuevoCargo
 * @property string $nuevoDni
 * @property string $nuevaFechaIncorporacion
 * @property int|null $profesionalSeleccionadoId
 * @property bool $modalBajaAbierto
 * @property bool $modalHorarioAbierto
 * @property int|null $horarioUserId
 * @property string|null $horarioNombreProfesional
 * @property bool $modalEdicionAbierto
 * @property int|null $editandoProfesionalId
 * @property string $editNombre
 * @property string $editApellido1
 * @property string|null $editApellido2
 * @property string $editSexo
 * @property int|null $editCargoId
 * @property int|null $editTipoRelacionId
 * @property int|null $editTitulacionId
 * @property string|null $editCategoriaProfesional
 * @property string|null $editOrganizacion
 * @property string|null $editEmailProfesional
 * @property string|null $editTelefonoProfesional
 * @property string|null $editExtension
 * @property-read list<PendientesSalida> $pendientesBaja
 * @property-read array<string, string> $enlacesBaja
 * @property string $editFechaInicio
 */
#[Layout('layouts.supervision')]
class EquipoPage extends Component
{
    use OrdenaPorColumnas;

    /** @var bool Estado del modal de alta de profesional */
    public bool $modalAltaAbierto = false;

    /** @var string Nombre completo del nuevo profesional */
    public string $nuevoNombre = '';

    /** @var int|null ID del cargo seleccionado para el nuevo profesional */
    public ?int $nuevoCargo = null;

    /** DNI o NIE del profesional nuevo (B18): lo rellena quien da el alta (DS-2026-12-03-04). */
    public string $nuevoDni = '';

    /** @var string Fecha de incorporación del nuevo profesional */
    public string $nuevaFechaIncorporacion = '';

    /** @var int|null ID del profesional en proceso de baja */
    public ?int $profesionalSeleccionadoId = null;

    /** @var bool Estado del modal de confirmación de baja */
    public bool $modalBajaAbierto = false;

    /** @var bool Estado del modal de perfil horario */
    public bool $modalHorarioAbierto = false;

    /** @var int|null ID de usuario (User) del profesional en edición de horario */
    public ?int $horarioUserId = null;

    /** @var string|null Nombre del profesional cuyo perfil horario se está editando */
    public ?string $horarioNombreProfesional = null;

    /** @var string|null Aviso posterior al alta (cuenta de usuario pendiente de vinculación) */
    public ?string $avisoAlta = null;

    /** @var bool Estado del modal de edición de profesional */
    public bool $modalEdicionAbierto = false;

    /** @var int|null ID del profesional en edición */
    public ?int $editandoProfesionalId = null;

    public string $editNombre = '';

    public string $editApellido1 = '';

    public ?string $editApellido2 = null;

    public string $editSexo = 'D';

    public ?int $editCargoId = null;

    public ?int $editTipoRelacionId = null;

    public ?int $editTitulacionId = null;

    public ?string $editCategoriaProfesional = null;

    public ?string $editOrganizacion = null;

    public ?string $editEmailProfesional = null;

    public ?string $editTelefonoProfesional = null;

    public ?string $editExtension = null;

    public string $editFechaInicio = '';

    /** @var bool Filtro «Desactivados»: lista a los profesionales desactivados en lugar del equipo (L9 bis) */
    public bool $verDesactivados = false;

    /** @var int|null Profesional cuyos casos están desplegados («Casos») */
    public ?int $casosDeProfesionalId = null;

    /** @var string|null Aviso tras reactivar (recordatorio de adscribirlo de nuevo) */
    public ?string $avisoReactivacion = null;

    /**
     * Profesionales del centro supervisado (TF-TCE-44); sin centro, los de todo el ámbito.
     *
     * Incluye tanto los que tienen cuenta de usuario (con adscripciones vigentes)
     * como los creados directamente por el supervisor (sin cuenta, unidad_organizativa_id directo).
     * Quien trabaja en varios centros aparece en el equipo de cada uno.
     *
     * @return Collection<int, Profesional>
     */
    #[Computed]
    public function profesionales(): Collection
    {
        $uoIds = $this->centroActivo !== null
            ? [$this->centroActivo->unidad_organizativa_id]
            : auth()->user()->uoSubtreeIds();

        if (empty($uoIds)) {
            return collect();
        }

        // Los desactivados (RN-20) ya no forman parte del equipo
        return Profesional::activos()->where(function ($q) use ($uoIds) {
            $q->whereIn('unidad_organizativa_id', $uoIds)
                ->orWhereHas('usuario', function ($q2) use ($uoIds) {
                    $q2->whereHas('adscripcionesVigentes', function ($q3) use ($uoIds) {
                        $q3->whereIn('unidad_organizativa_id', $uoIds);
                    });
                });
        })->with('cargo', 'usuario')->get()
            ->pipe(fn (Collection $profesionales) => $this->ordenarPorNombre($profesionales));
    }

    /**
     * Profesionales desactivados que el supervisor puede reactivar (L9 bis): los que tenían en
     * su centro (o, sin centro, en su ámbito) alguna adscripción cerrada al desactivarlos, y
     * los creados sin cuenta en esas UO.
     *
     * @return Collection<int, Profesional>
     */
    #[Computed]
    public function desactivados(): Collection
    {
        $uoIds = $this->centroActivo !== null
            ? [$this->centroActivo->unidad_organizativa_id]
            : auth()->user()->uoSubtreeIds();

        if (empty($uoIds)) {
            return new Collection;
        }

        return Profesional::where('activo', false)
            ->where(function ($q) use ($uoIds) {
                $q->where(fn ($q2) => $q2->whereDoesntHave('usuario')->whereIn('unidad_organizativa_id', $uoIds))
                    // La adscripción cerrada el día de la desactivación (desactivarUsuario la cierra con fecha de hoy)
                    ->orWhereHas('usuario', fn ($q2) => $q2->whereHas('adscripciones', fn ($q3) => $q3
                        ->whereIn('unidad_organizativa_id', $uoIds)
                        ->whereRaw('usuario_uo.fecha_fin = CAST(users.desactivado_en AS date)')));
            })
            ->with('cargo', 'usuario')
            ->get()
            ->filter(fn (Profesional $profesional) => auth()->user()->can('reactivar', $profesional))
            ->pipe(fn (Collection $profesionales) => $this->ordenarPorNombre($profesionales));
    }

    /**
     * Columnas ordenables de las tablas del equipo.
     *
     * @return array<string, 'asc'|'desc'>
     */
    protected function columnasOrdenables(): array
    {
        return ['nombre' => 'asc'];
    }

    /**
     * Orden inicial: por nombre, de la A a la Z.
     *
     * @return array{0: string, 1: 'asc'|'desc'}
     */
    protected function ordenInicial(): array
    {
        return ['nombre', 'asc'];
    }

    /**
     * Ordena los profesionales por el nombre que muestra la tabla, sin tildes ni mayúsculas.
     *
     * @param Collection<int, Profesional> $profesionales
     *
     * @return Collection<int, Profesional>
     */
    private function ordenarPorNombre(Collection $profesionales): Collection
    {
        return $profesionales
            ->sortBy(fn (Profesional $p) => Str::lower(Str::ascii(trim($p->nombre_completo))), SORT_STRING, $this->direccionSql() === 'desc')
            ->values();
    }

    /**
     * Catálogo de cargos activos para los selectores del modal.
     *
     * @return Collection<int, Cargo>
     */
    #[Computed]
    public function cargos(): Collection
    {
        return Cargo::where('activo', true)->orderBy('nombre')->get();
    }

    /**
     * Catálogo de tipos de relación profesional activos para el selector de edición.
     *
     * @return Collection<int, TipoRelacionProfesional>
     */
    #[Computed]
    public function tiposRelacion(): Collection
    {
        return TipoRelacionProfesional::where('activo', true)->orderBy('nombre')->get();
    }

    /**
     * Catálogo de titulaciones activas para el selector de edición.
     *
     * @return Collection<int, Titulacion>
     */
    #[Computed]
    public function titulaciones(): Collection
    {
        return Titulacion::where('activo', true)->orderBy('nombre')->get();
    }

    /**
     * Centros en los que el profesional seleccionado aún tiene casos o citas, lo
     * que impide desactivarlo (RN-22).
     *
     * @return list<PendientesSalida>
     */
    #[Computed]
    public function pendientesBaja(): array
    {
        $usuario = $this->profesionalSeleccionadoId === null
            ? null
            : Profesional::find($this->profesionalSeleccionadoId)?->usuario;

        return $usuario === null ? [] : app(SalidaCentroService::class)->pendientesDeUsuario($usuario);
    }

    /**
     * Enlaces para resolver lo pendiente: reparto de casos y gestión de ausencias.
     *
     * @return array<string, string> Etiqueta => URL.
     */
    #[Computed]
    public function enlacesBaja(): array
    {
        return $this->pendientesBaja === [] ? [] : (new SalidaCentroBloqueada($this->pendientesBaja, 'desactivar al usuario'))->enlaces(auth()->user());
    }

    /**
     * Centro supervisado: el activo o el elegido en el selector de supervisión.
     *
     * @return Centro|null
     */
    #[Computed]
    public function centroActivo(): ?Centro
    {
        return app(CentroDeUsuario::class)->centroSupervisado(auth()->user());
    }

    /**
     * Estado del horario en el centro de cada cuenta del equipo que no lo tiene
     * confirmado: `no_personalizado` (el del centro, sin revisar) o
     * `sin_horario` (sin perfil activo). Quien no aparece tiene su horario verificado.
     *
     * @return array<int, string> Id de usuario => estado.
     */
    #[Computed]
    public function estadosHorario(): array
    {
        $centro = $this->centroActivo;
        $usuarioIds = $this->profesionales->pluck('usuario.id')->filter()->all();

        if ($centro === null || $usuarioIds === []) {
            return [];
        }

        $perfiles = PerfilHorarioProfesional::activos()
            ->delCentro($centro->id)
            ->whereIn('usuario_id', $usuarioIds)
            ->pluck('pendiente_verificar', 'usuario_id');

        return collect($usuarioIds)
            ->mapWithKeys(fn (int $id) => [$id => match (true) {
                ! $perfiles->has($id) => 'sin_horario',
                (bool) $perfiles[$id] => 'no_personalizado',
                default => null,
            }])
            ->filter()
            ->all();
    }

    /**
     * Abre el modal de perfil horario para el profesional indicado.
     *
     * Solo actúa si el profesional tiene cuenta de usuario vinculada,
     * requisito para asociar un PerfilHorarioProfesional.
     *
     * @param int $profesionalId ID del profesional
     *
     * @return void
     */
    public function abrirModalHorario(int $profesionalId): void
    {
        $prof = $this->profesionalEnAmbito($profesionalId);

        if ($prof === null || $prof->usuario === null) {
            return;
        }

        $this->horarioUserId = $prof->usuario->id;
        $this->horarioNombreProfesional = $prof->nombre_completo;
        $this->modalHorarioAbierto = true;
    }

    /**
     * Cierra el modal de perfil horario.
     *
     * Se invoca por el botón Cancelar del modal y por el evento
     * 'perfil-horario-guardado' que dispara el componente hijo al guardar.
     *
     * @return void
     */
    #[On('perfil-horario-guardado')]
    public function cerrarModalHorario(): void
    {
        $this->modalHorarioAbierto = false;
        $this->horarioUserId = null;
        $this->horarioNombreProfesional = null;
    }

    /**
     * Abre el modal de alta de profesional.
     *
     * @return void
     */
    public function abrirModalAlta(): void
    {
        $this->modalAltaAbierto = true;
        $this->avisoAlta = null;
        $this->reset(['nuevoNombre', 'nuevoCargo', 'nuevoDni', 'nuevaFechaIncorporacion']);
    }

    /**
     * Crea un nuevo profesional en la UO del supervisor sin cuenta de usuario vinculada.
     *
     * @return void
     */
    public function crearProfesional(): void
    {
        $this->validate([
            'nuevoNombre' => 'required|string|max:255',
            'nuevoCargo' => 'required|integer|exists:cargos,id',
            'nuevoDni' => ['nullable', 'string', 'max:20', new DniNie],
            'nuevaFechaIncorporacion' => 'required|date',
        ]);

        // El profesional se da de alta en la UO del centro supervisado
        $uoActiva = $this->centroActivo?->unidadOrganizativa;

        if ($uoActiva === null) {
            $this->addError('nuevoNombre', 'No hay un centro supervisado en el que dar de alta al profesional.');

            return;
        }

        $uoIds = auth()->user()->uoSubtreeIds();
        if (! in_array($uoActiva->id, $uoIds, true)) {
            abort(403, 'Sin permisos de gestión sobre esta unidad organizativa.');
        }

        $partes = explode(' ', trim($this->nuevoNombre), 3);

        $tipoRelacionDefault = TipoRelacionProfesional::where('activo', true)->orderBy('id')->value('id') ?? 1;

        Profesional::create([
            'nombre' => $partes[0],
            'apellido1' => $partes[1] ?? '',
            'apellido2' => $partes[2] ?? null,
            'dni' => $this->nuevoDni,
            'sexo' => 'D',
            'cargo_id' => $this->nuevoCargo,
            'tipo_relacion_id' => $tipoRelacionDefault,
            'fecha_inicio' => $this->nuevaFechaIncorporacion,
            'activo' => true,
            'unidad_organizativa_id' => $uoActiva->id,
        ]);

        $this->modalAltaAbierto = false;
        unset($this->profesionales);
        $this->avisoAlta = 'Este profesional no tiene cuenta de usuario en VIDA360 todavía. '
            .'Comunica al administrador de usuarios que vincule la cuenta cuando esté disponible.';
    }

    /**
     * Abre el modal de desactivación para el profesional indicado.
     *
     * Rechaza la desactivación si el profesional es el propio supervisor autenticado.
     *
     * @param int $profesionalId ID del profesional a desactivar.
     *
     * @return void
     */
    public function iniciarBaja(int $profesionalId): void
    {
        $profesional = Profesional::find($profesionalId);

        if ($profesional?->usuario?->id === auth()->id()) {
            return;
        }

        $this->resetErrorBag('baja');
        $this->profesionalSeleccionadoId = $profesionalId;
        $this->modalBajaAbierto = true;
        unset($this->pendientesBaja, $this->enlacesBaja);
    }

    /**
     * Desactiva al profesional y su cuenta (RN-20). No se puede con casos o citas
     * pendientes en alguno de sus centros (RN-22): hay que repartirlos y
     * reasignarlas antes. El servicio comprueba el ámbito del supervisor.
     *
     * @return void
     */
    public function confirmarBaja(): void
    {
        $profesional = Profesional::findOrFail($this->profesionalSeleccionadoId);

        try {
            app(SalidaCentroService::class)->desactivarProfesional($profesional, auth()->user());
        } catch (AuthorizationException) {
            $this->addError('baja', 'No tiene permisos para desactivar a este profesional.');

            return;
        } catch (SalidaCentroBloqueada $e) {
            unset($this->pendientesBaja, $this->enlacesBaja);
            $this->addError('baja', $e->getMessage());

            return;
        }

        $this->modalBajaAbierto = false;
        $this->profesionalSeleccionadoId = null;
        unset($this->profesionales);
    }

    /**
     * Cambia entre el equipo y los desactivados.
     *
     * @param bool $desactivados
     *
     * @return void
     */
    public function filtrar(bool $desactivados): void
    {
        $this->verDesactivados = $desactivados;
        $this->casosDeProfesionalId = null;
        $this->avisoReactivacion = null;
    }

    /**
     * Despliega o recoge los casos de un profesional del equipo.
     *
     * @param int $profesionalId
     *
     * @return void
     */
    public function verCasos(int $profesionalId): void
    {
        $this->casosDeProfesionalId = $this->casosDeProfesionalId === $profesionalId ? null : $profesionalId;
    }

    /**
     * Reactiva un profesional desactivado y su cuenta (L9). No restaura adscripciones: el
     * aviso recuerda que hay que adscribirlo de nuevo. El servicio comprueba quién puede.
     *
     * @param int $profesionalId
     *
     * @return void
     */
    public function reactivar(int $profesionalId): void
    {
        $profesional = Profesional::findOrFail($profesionalId);

        try {
            app(SalidaCentroService::class)->reactivarProfesional($profesional, auth()->user());
        } catch (AuthorizationException) {
            $this->addError('reactivar', 'No tiene permisos para reactivar a este profesional.');

            return;
        }

        $this->avisoReactivacion = "{$profesional->nombre_completo} está activo de nuevo. "
            .'No recupera sus adscripciones ni sus horarios: pide que lo adscriban a su unidad o centro.';
        unset($this->desactivados, $this->profesionales);
    }

    /**
     * Abre el modal de edición con los datos actuales del profesional indicado.
     *
     * Solo actúa si el profesional está dentro del ámbito de la UO del supervisor.
     *
     * @param int $profesionalId ID del profesional a editar.
     *
     * @return void
     */
    public function abrirEdicion(int $profesionalId): void
    {
        $profesional = $this->profesionalEnAmbito($profesionalId);

        if ($profesional === null) {
            return;
        }

        $this->editandoProfesionalId = $profesional->id;
        $this->editNombre = $profesional->nombre;
        $this->editApellido1 = $profesional->apellido1;
        $this->editApellido2 = $profesional->apellido2;
        $this->editSexo = $profesional->sexo;
        $this->editCargoId = $profesional->cargo_id;
        $this->editTipoRelacionId = $profesional->tipo_relacion_id;
        $this->editTitulacionId = $profesional->titulacion_id;
        $this->editCategoriaProfesional = $profesional->categoria_profesional;
        $this->editOrganizacion = $profesional->organizacion;
        $this->editEmailProfesional = $profesional->email_profesional;
        $this->editTelefonoProfesional = $profesional->telefono_profesional;
        $this->editExtension = $profesional->extension;
        $this->editFechaInicio = $profesional->fecha_inicio->toDateString();
        $this->modalEdicionAbierto = true;
    }

    /**
     * Valida y persiste los cambios sobre el profesional en edición.
     *
     * @return void
     */
    public function guardarEdicion(): void
    {
        $this->validate([
            'editNombre' => ['required', 'string', 'max:100'],
            'editApellido1' => ['required', 'string', 'max:100'],
            'editApellido2' => ['nullable', 'string', 'max:100'],
            'editSexo' => ['required', 'in:M,F,D'],
            'editCargoId' => ['required', 'integer', 'exists:cargos,id'],
            'editTipoRelacionId' => ['required', 'integer', 'exists:tipos_relacion_profesional,id'],
            'editTitulacionId' => ['nullable', 'integer', 'exists:titulaciones,id'],
            'editCategoriaProfesional' => ['nullable', 'string', 'max:150'],
            'editOrganizacion' => ['nullable', 'string', 'max:200'],
            'editEmailProfesional' => ['nullable', 'email', 'max:150'],
            'editTelefonoProfesional' => ['nullable', 'string', 'max:30'],
            'editExtension' => ['nullable', 'string', 'max:10'],
            'editFechaInicio' => ['required', 'date'],
        ]);

        $profesional = $this->profesionalEnAmbito($this->editandoProfesionalId);

        if ($profesional === null) {
            $this->addError('editNombre', 'No tiene permisos para editar este profesional.');

            return;
        }

        $profesional->update([
            'nombre' => trim($this->editNombre),
            'apellido1' => trim($this->editApellido1),
            'apellido2' => filled($this->editApellido2) ? trim($this->editApellido2) : null,
            'sexo' => $this->editSexo,
            'cargo_id' => $this->editCargoId,
            'tipo_relacion_id' => $this->editTipoRelacionId,
            'titulacion_id' => $this->editTitulacionId,
            'categoria_profesional' => filled($this->editCategoriaProfesional) ? trim($this->editCategoriaProfesional) : null,
            'organizacion' => filled($this->editOrganizacion) ? trim($this->editOrganizacion) : null,
            'email_profesional' => $this->editEmailProfesional ?: null,
            'telefono_profesional' => $this->editTelefonoProfesional ?: null,
            'extension' => $this->editExtension ?: null,
            'fecha_inicio' => $this->editFechaInicio,
        ]);

        $this->modalEdicionAbierto = false;
        unset($this->profesionales);
    }

    /**
     * Renderiza la pantalla de equipo.
     *
     * @return View
     */
    public function render(): View
    {
        return view('supervision::livewire.equipo-page');
    }

    /**
     * Devuelve el Profesional solo si pertenece al ámbito de UO del supervisor.
     *
     * Comprueba primero la adscripción vigente del usuario vinculado y,
     * si el profesional no tiene cuenta, verifica el campo unidad_organizativa_id.
     *
     * @param int|null $profesionalId
     *
     * @return Profesional|null
     */
    private function profesionalEnAmbito(?int $profesionalId): ?Profesional
    {
        if ($profesionalId === null) {
            return null;
        }

        $uoIds = auth()->user()->uoSubtreeIds();

        if (empty($uoIds)) {
            return null;
        }

        $profesional = Profesional::find($profesionalId);

        if ($profesional === null) {
            return null;
        }

        if ($profesional->usuario !== null) {
            $enAmbito = collect($uoIds)->intersect(
                $profesional->usuario->adscripcionesVigentes()->pluck('unidad_organizativa_id')
            )->isNotEmpty();

            return $enAmbito ? $profesional : null;
        }

        if ($profesional->unidad_organizativa_id !== null) {
            return in_array($profesional->unidad_organizativa_id, $uoIds, true) ? $profesional : null;
        }

        return null;
    }
}
