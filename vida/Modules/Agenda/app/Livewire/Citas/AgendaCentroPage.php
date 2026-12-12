<?php

namespace Modules\Agenda\Livewire\Citas;

use App\Exceptions\ActuacionNoPermitida;
use App\Models\Ciudadano;
use App\Services\AccesoExpediente;
use App\Services\PresentacionPersona;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use LogicException;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Livewire\Citas\Concerns\BuscaCitasEnAgenda;
use Modules\Agenda\Livewire\Citas\Concerns\BuscaPersonas;
use Modules\Agenda\Livewire\Citas\Concerns\ConLayoutDeCitas;
use Modules\Agenda\Livewire\Citas\Concerns\DaCitasEnAgenda;
use Modules\Agenda\Livewire\Citas\Concerns\FormularioSolicitudCita;
use Modules\Agenda\Livewire\Citas\Concerns\MueveCitasEnAgenda;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\TipoCita;
use Modules\Agenda\Services\Citas\AgendaCentro\AgendaCentro;
use Modules\Agenda\Services\Citas\AgendaCentro\AgendaCentroQuery;
use Modules\Agenda\Services\Citas\AgendaCentro\BloqueAgenda;
use Modules\Agenda\Services\Citas\AgendaCentro\FiltrosAgendaCentro;
use Modules\Agenda\Services\Citas\AgendaCentro\PermisosAgendaCentro;
use Modules\Agenda\Services\Citas\AgendaCentro\ProfesionalAgenda;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Requisitos\Livewire\Concerns\VerificaRequisitos;
use Modules\Requisitos\Support\ResultadoVerificacion;
use Modules\Usuarios\Models\Cargo;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Agenda del centro para la recepción (docs/modulo-agenda-centro.md, paso 3 de
 * docs/instrucciones-cli/2026-12-agenda-centro.md).
 *
 * Los centros que se pueden abrir son los de las UO a las que el usuario está adscrito
 * (RN-AC-01, el ámbito de RN-05 ter), sin mirar si tiene `citas.gestionar`: abrir la pantalla
 * lo decide `agenda.ver_centro` y cada acción, `CitaPolicy` en CitacionService. Lo que se pinta
 * sale de AgendaCentroQuery, que ya aplica la privacidad (RN-AC-04). Pintar la rejilla no
 * registra accesos; abrir el detalle de una cita sí (AC-5, DS-2026-12-02-08).
 *
 * @property-read Collection<int, Centro> $centros
 * @property-read Centro $centro
 * @property-read AgendaCentro $agenda
 * @property-read array<string, mixed>|null $detalleCita
 * @property-read BloqueAgenda|null $bloqueEvento
 * @property-read ProfesionalAgenda|null $diaProfesional
 * @property-read bool $modoBasico
 * @property-read array<int, string> $opcionesPerfil
 * @property-read array<int, string> $opcionesTipoSlot
 * @property-read list<int> $huecosResaltados
 * @property-read HorarioCentro|null $horario
 * @property-read array<int, string> $opcionesProfesional
 * @property-read array<string, mixed>|null $hueco
 * @property-read array<int, string> $tiposDelHueco
 * @property-read Ciudadano|null $personaDar
 * @property-read array{solicitud: array{id: int, citable: bool, etiqueta: string}|null, referencia: string|null, otra_cita: string|null} $avisosDar
 * @property-read ResultadoVerificacion|null $requisitosDar
 */
class AgendaCentroPage extends Component
{
    use BuscaCitasEnAgenda;
    use BuscaPersonas;
    use ConLayoutDeCitas;
    use DaCitasEnAgenda;
    use FormularioSolicitudCita;
    use MueveCitasEnAgenda;
    use VerificaRequisitos;

    public const VISTAS = ['semana', 'dia', 'profesional'];

    public const MENSAJE_HUECO_OCUPADO = 'Este hueco acaba de ocuparse. La agenda se ha actualizado.';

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

    public ?int $perfilId = null;

    public ?int $tipoSlotId = null;

    public bool $soloLibres = false;

    public bool $mostrarAnuladas = false;

    public bool $mostrarDinamizadora = true;

    /** Panel lateral: 'cita', 'evento', 'dar', 'nueva', 'reprogramar', 'cancelar', 'buscar' o null. */
    public ?string $panel = null;

    public ?int $eventoId = null;

    public ?string $eventoFecha = null;

    public ?string $aviso = null;

    /** Ventana con el día de un profesional, abierta desde una celda de la semana del centro. */
    public ?int $diaProfesionalId = null;

    public ?string $diaProfesionalFecha = null;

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
        $this->profesionalId ??= session('agenda_centro.profesional');

        if ($this->citaId !== null) {
            $this->abrirCita($this->citaId);
        }
    }

    // ------------------------------------------------------------------
    // Datos
    // ------------------------------------------------------------------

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

    #[Computed]
    public function agenda(): AgendaCentro
    {
        [$desde, $hasta] = $this->rango();

        // La semana del centro solo ofrece el perfil: el resumen de la celda y la ventana del
        // día cuentan todos los huecos, aunque en el día se haya dejado puesto otro filtro.
        $filtros = $this->vista === 'semana'
            ? new FiltrosAgendaCentro(perfilId: $this->perfilId)
            : new FiltrosAgendaCentro(
                perfilId: $this->vista === 'profesional' ? null : $this->perfilId,
                tipoSlotId: $this->modoBasico ? null : $this->tipoSlotId,
                soloLibres: $this->soloLibres,
                mostrarAnuladas: $this->mostrarAnuladas,
                mostrarDinamizadora: $this->mostrarDinamizadora,
            );

        $agenda = app(AgendaCentroQuery::class)->cargar($this->centro, $desde, $hasta, Auth::user(), $filtros);

        if ($this->vista !== 'profesional') {
            return $agenda;
        }

        $elegido = $agenda->profesional((int) $this->profesionalId) ?? $agenda->profesionales[0] ?? null;

        return new AgendaCentro($agenda->dias, $agenda->horaInicio, $agenda->horaFin, $elegido !== null ? [$elegido] : []);
    }

    /**
     * Profesionales del centro para el selector de la semana de un profesional (sin filtros).
     *
     * @return array<int, string>
     */
    #[Computed]
    public function opcionesProfesional(): array
    {
        [$desde, $hasta] = $this->rango();
        $agenda = app(AgendaCentroQuery::class)->cargar($this->centro, $desde, $hasta, Auth::user(), new FiltrosAgendaCentro(soloLibres: true));

        $opciones = [];
        foreach ($agenda->profesionales as $profesional) {
            $opciones[$profesional->id] = $profesional->nombre.' · '.$profesional->perfil;
        }

        return $opciones;
    }

    /**
     * @return array<int, string>
     */
    #[Computed]
    public function opcionesPerfil(): array
    {
        return Cargo::query()
            ->whereIn('id', fn ($q) => $q->select('profesionales.cargo_id')->from('perfiles_horario_profesional')
                ->join('users', 'users.id', '=', 'perfiles_horario_profesional.usuario_id')
                ->join('profesionales', 'profesionales.id', '=', 'users.profesional_id')
                ->where('perfiles_horario_profesional.centro_id', $this->centroId)
                ->where('perfiles_horario_profesional.activo', true))
            ->orderBy('nombre')
            ->pluck('nombre', 'id')
            ->all();
    }

    /**
     * Tipos de cita de «Nueva cita» con su etiqueta pública también para supervisión: en esta
     * pantalla nunca sale el nombre interno (RN-AC-04).
     *
     * @return array<int, string>
     */
    #[Computed]
    public function opcionesTiposCita(): array
    {
        return TipoCita::activos()->orderBy('etiqueta_publica')->pluck('etiqueta_publica', 'id')->all();
    }

    #[Computed]
    public function horario(): ?HorarioCentro
    {
        return HorarioCentro::vigenteDelCentro((int) $this->centroId, Carbon::parse($this->fecha));
    }

    /** Modo `basico`: sin tipos de slot ni urgencias; no se ofrece el filtro de tipo (§5). */
    #[Computed]
    public function modoBasico(): bool
    {
        return $this->horario?->esModoBasico() ?? false;
    }

    /**
     * Tipos de slot permitidos del tipo de centro (P6 del cierre de la 1.0, B8); sin ellos no hay filtro.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function opcionesTipoSlot(): array
    {
        return $this->modoBasico ? [] : app(ConfiguracionEfectivaCentro::class)->tiposSlot($this->centro)->pluck('nombre', 'id')->all();
    }

    /**
     * Detalle de la cita abierta. Lo que pinta el panel y nada más: sin motivo, sin nombre
     * interno del tipo ni intervención vinculada (RN-AC-04).
     *
     * @return array<string, mixed>|null
     */
    #[Computed]
    public function detalleCita(): ?array
    {
        if ($this->citaId === null) {
            return null;
        }

        $cita = $this->citaDelCentro($this->citaId);
        $ciudadano = $cita->ciudadano;
        $usuario = Auth::user();
        $visible = $ciudadano !== null && PresentacionPersona::visible($ciudadano, $usuario);
        $permisos = new PermisosAgendaCentro($usuario, $this->centro);
        $futura = $cita->estado === EstadoCita::Confirmada && now()->lt(CarbonImmutable::parse($cita->fecha->toDateString().' '.$cita->hora_inicio));

        $reprogramaciones = 0;
        for ($anterior = $cita->cita_anterior_id; $anterior !== null && $reprogramaciones < 50; $reprogramaciones++) {
            $anterior = Cita::whereKey($anterior)->value('cita_anterior_id');
        }

        return [
            'id' => $cita->id,
            'fecha' => $cita->fecha->locale('es')->isoFormat('dddd D [de] MMMM YYYY'),
            'hora' => substr((string) $cita->hora_inicio, 0, 5).'–'.substr((string) $cita->hora_fin, 0, 5),
            'profesional' => $cita->profesional?->nombreVisible(),
            'protegida' => $ciudadano !== null && ! $visible,
            'pendiente_identificar' => $ciudadano === null,
            'ciudadano' => $visible ? $ciudadano->nombre_completo : null,
            'telefono' => $visible ? $ciudadano->telefono : null,
            'ciudadano_id' => $visible ? $ciudadano->id : null,
            'etiqueta' => $cita->tipoCita->etiqueta_publica,
            'modalidad' => $cita->modalidad->label(),
            'estado' => $cita->estado->label(),
            'canal' => $cita->solicitud?->canal->label(),
            'observaciones' => $cita->solicitud?->observaciones_citacion,
            'reprogramaciones' => $reprogramaciones,
            'puede_reprogramar' => $futura && $permisos->reprogramar($cita),
            'puede_cancelar' => $futura && $permisos->cancelar($cita),
        ];
    }

    #[Computed]
    public function bloqueEvento(): ?BloqueAgenda
    {
        if ($this->eventoId === null) {
            return null;
        }

        return $this->agenda->bloque(fn (BloqueAgenda $b) => $b->eventoId === $this->eventoId && $b->categoria->value !== 'desplazamiento');
    }

    #[Computed]
    public function diaProfesional(): ?ProfesionalAgenda
    {
        if ($this->vista !== 'semana' || $this->diaProfesionalId === null || ! in_array($this->diaProfesionalFecha, $this->agenda->dias, true)) {
            return null;
        }

        return $this->agenda->profesional($this->diaProfesionalId);
    }

    /**
     * Lo que hace el clic en un bloque, o null si no admite ninguno. Lo comparten la rejilla
     * por horas y la ventana del día.
     *
     * @param list<int> $resaltados
     */
    public function accionBloque(BloqueAgenda $bloque, string $fecha, array $resaltados): ?string
    {
        $resaltado = $this->bloqueResaltado($bloque, $resaltados);

        return match (true) {
            $bloque->slotId !== null && ($bloque->admite(BloqueAgenda::DAR_CITA) || $resaltado) => "elegirHueco({$bloque->slotId})",
            $bloque->citaId !== null => "abrirCita({$bloque->citaId})",
            $bloque->eventoId !== null => "abrirEvento({$bloque->eventoId}, '{$fecha}')",
            default => null,
        };
    }

    /**
     * @param list<int> $resaltados
     */
    public function bloqueResaltado(BloqueAgenda $bloque, array $resaltados): bool
    {
        return ($bloque->slotId !== null && in_array($bloque->slotId, $resaltados, true))
            || ($bloque->citaId !== null && $bloque->citaId === $this->moviendoCitaId);
    }

    /**
     * Huecos que se resaltan en la rejilla: los propuestos al pedir una cita nueva o los
     * compatibles con la cita que se mueve.
     *
     * @return list<int>
     */
    #[Computed]
    public function huecosResaltados(): array
    {
        return match (true) {
            $this->moviendoCitaId !== null => $this->huecosCompatibles(),
            $this->panel === 'nueva' => array_map(fn (array $p) => (int) $p['slot_id'], $this->propuestas ?? []),
            default => [],
        };
    }

    // ------------------------------------------------------------------
    // Navegación y filtros
    // ------------------------------------------------------------------

    public function anterior(): void
    {
        $this->moverFecha(-1);
    }

    public function siguiente(): void
    {
        $this->moverFecha(1);
    }

    public function hoy(): void
    {
        $this->cerrarDiaProfesional();
        $this->fecha = today()->toDateString();
    }

    public function irAFecha(string $fecha): void
    {
        $this->cerrarDiaProfesional();
        $this->fecha = $this->fechaValida($fecha) ?? $this->fecha;
    }

    public function verVista(string $vista): void
    {
        $this->cerrarDiaProfesional();
        $this->vista = in_array($vista, self::VISTAS, true) ? $vista : 'semana';
    }

    public function verDia(string $fecha): void
    {
        $this->irAFecha($fecha);
        $this->vista = 'dia';
    }

    /** Clic en una celda de la semana: el día de ese profesional, en una ventana sobre la semana. */
    public function abrirDiaProfesional(int $profesionalId, string $fecha): void
    {
        $this->diaProfesionalId = $profesionalId;
        $this->diaProfesionalFecha = $fecha;
        unset($this->diaProfesional);

        // Un profesional que no está en la semana o una fecha fuera de ella no abren nada
        if ($this->diaProfesional === null) {
            $this->cerrarDiaProfesional();
        }
    }

    public function cerrarDiaProfesional(): void
    {
        $this->diaProfesionalId = null;
        $this->diaProfesionalFecha = null;
        unset($this->diaProfesional);
    }

    public function verProfesional(int $profesionalId): void
    {
        $this->profesionalId = $profesionalId;
        session(['agenda_centro.profesional' => $profesionalId]);
        $this->vista = 'profesional';
    }

    public function updatedProfesionalId(?int $valor): void
    {
        session(['agenda_centro.profesional' => $valor]);
    }

    public function elegirCentro(int $centroId): void
    {
        abort_unless($this->centros->contains('id', $centroId), 403);

        $this->centroId = $centroId;
        $this->cerrarPanel();
        $this->cerrarDiaProfesional();
        $this->reset('perfilId', 'tipoSlotId', 'profesionalId');
        unset($this->centro, $this->horario);
    }

    /** Salta a la semana del siguiente hueco libre del profesional (cuadrantes publicados). */
    public function primerHuecoLibre(): void
    {
        $profesional = $this->agenda->profesionales[0] ?? null;
        $slot = $profesional === null ? null : Slot::query()
            ->where('centro_id', $this->centroId)
            ->where('usuario_id', $profesional->id)
            ->where('estado', EstadoSlot::Disponible)
            ->where(fn ($q) => $q->where('fecha', '>', today()->toDateString())
                ->orWhere(fn ($q) => $q->where('fecha', today()->toDateString())->where('hora_inicio', '>', now()->format('H:i'))))
            ->orderBy('fecha')->orderBy('hora_inicio')
            ->first(['id', 'fecha']);

        if ($slot === null) {
            $this->aviso = 'No hay huecos libres en los cuadrantes publicados.';

            return;
        }

        $this->fecha = $slot->fecha->toDateString();
        $this->aviso = null;
    }

    /** Refresco periódico (60 s) y al volver a la pestaña: conserva el panel y el modo mover. */
    public function refrescar(): void {}

    // ------------------------------------------------------------------
    // Paneles
    // ------------------------------------------------------------------

    /** Abre el detalle de una cita del centro y registra el acceso a la persona (AC-5). */
    public function abrirCita(int $citaId): void
    {
        $cita = $this->citaDelCentro($citaId);
        $usuario = Auth::user();
        $this->cerrarDiaProfesional();

        if ($cita->ciudadano !== null && PresentacionPersona::visible($cita->ciudadano, $usuario)) {
            app(AccesoExpediente::class)->ciudadano($usuario, $cita->ciudadano_id, contexto: ['pantalla' => 'agenda_centro', 'cita_id' => $cita->id]);
        }

        $this->resetErrorBag();
        $this->citaId = $citaId;
        $this->panel = 'cita';
        unset($this->detalleCita);
    }

    public function abrirEvento(int $eventoId, string $fecha): void
    {
        $this->resetErrorBag();
        $this->cerrarDiaProfesional();
        $this->eventoId = $eventoId;
        $this->eventoFecha = $fecha;
        $this->panel = 'evento';
    }

    /** Clic en un hueco libre: elegir el destino si se está moviendo o pidiendo una cita; si no, dar cita. */
    public function elegirHueco(int $slotId): void
    {
        $this->cerrarDiaProfesional();

        if ($this->moviendoCitaId !== null) {
            $this->elegirDestino($slotId);

            return;
        }

        if ($this->panel === 'nueva' && in_array($slotId, $this->huecosResaltados, true)) {
            $this->citarPropuesta($slotId);

            return;
        }

        $this->abrirDarCita($slotId);
    }

    /** `Esc`: cierra la ventana del día, sale del modo mover o cierra el panel, por este orden. */
    public function escape(): void
    {
        if ($this->diaProfesionalId !== null) {
            $this->cerrarDiaProfesional();

            return;
        }

        if ($this->moviendoCitaId !== null) {
            $this->salirModoMover();

            return;
        }

        $this->cerrarPanel();
    }

    public function cerrarPanel(): void
    {
        $this->panel = null;
        $this->citaId = null;
        $this->eventoId = null;
        $this->moviendoCitaId = null;
        $this->resetErrorBag();
        $this->reiniciarDarCita();
        $this->reiniciarNuevaCita();
        unset($this->detalleCita);
    }

    public function render(): View
    {
        return $this->vistaConLayout('agenda::livewire.citas.agenda-centro-page');
    }

    // ------------------------------------------------------------------
    // Apoyo
    // ------------------------------------------------------------------

    /**
     * Ejecuta una acción de CitacionService. Si el hueco se ha ocupado entretanto, lo dice con
     * el mensaje de RN-AC-08; si falla otra regla del dominio, muestra su mensaje. Siempre
     * vuelve a pintar la agenda.
     */
    protected function ejecutar(callable $accion, string $campo, ?int $slotId = null): bool
    {
        try {
            $accion();
        } catch (LogicException|InvalidArgumentException $e) {
            $ocupado = $slotId !== null && ! in_array(Slot::whereKey($slotId)->value('estado'), [EstadoSlot::Disponible->value, EstadoSlot::BloqueadoUrgencia->value], true);
            $this->addError($campo, $ocupado ? self::MENSAJE_HUECO_OCUPADO : $e->getMessage());

            return false;
        } catch (AuthorizationException|HttpException) {
            $this->addError($campo, 'No tienes permiso para hacer esto.');

            return false;
        } finally {
            unset($this->agenda, $this->detalleCita, $this->huecosResaltados);
        }

        return true;
    }

    protected function citaDelCentro(int $citaId): Cita
    {
        return Cita::query()
            ->where('centro_id', $this->centroId)
            ->with(['ciudadano', 'profesional.profesional', 'tipoCita:id,etiqueta_publica', 'solicitud:id,canal,urgencia,observaciones_citacion'])
            ->findOrFail($citaId, ['id', 'ciudadano_id', 'profesional_id', 'centro_id', 'tipo_cita_id', 'solicitud_cita_id', 'slot_id', 'fecha', 'hora_inicio', 'hora_fin', 'estado', 'modalidad', 'cita_anterior_id']);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    protected function rango(): array
    {
        $fecha = CarbonImmutable::parse($this->fecha);

        return $this->vista === 'dia'
            ? [$fecha, $fecha]
            : [$fecha->startOfWeek(), $fecha->startOfWeek()->addDays(6)];
    }

    private function moverFecha(int $sentido): void
    {
        $this->cerrarDiaProfesional();
        $fecha = CarbonImmutable::parse($this->fecha);
        $this->fecha = ($this->vista === 'dia' ? $fecha->addDays($sentido) : $fecha->addWeeks($sentido))->toDateString();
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
