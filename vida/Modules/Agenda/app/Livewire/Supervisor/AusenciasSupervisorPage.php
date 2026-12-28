<?php

namespace Modules\Agenda\Livewire\Supervisor;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\ExcepcionProfesional;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Services\GestionAusenciaService;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;

/**
 * Página de ausencias del día para el supervisor de centro.
 *
 * Muestra dos secciones diferenciadas:
 * - Ausencias sobrevenidas: profesionales con excepción activa hoy y sus citas canceladas.
 * - No-shows de ciudadanos: citas donde el ciudadano no se presentó hoy.
 *
 * El panel lateral de reasignación se gestiona como offcanvas de Bootstrap.
 *
 * @property-read Collection<int, ExcepcionProfesional> $ausenciasHoy
 * @property-read Collection<int, Cita> $citasPendientes
 * @property-read Collection<int, Cita> $citasSinAusencia
 * @property int $citaSeleccionadaId
 * @property bool $panelAbierto
 */
#[Layout('agenda::layouts.agenda-supervisor')]
class AusenciasSupervisorPage extends Component
{
    /** ID de la cita seleccionada para reasignar (0 = ninguna) */
    public int $citaSeleccionadaId = 0;

    /** Indica si el panel lateral de reasignación está visible */
    public bool $panelAbierto = false;

    /** Abre el centro que trae el enlace, si lo trae y lo supervisa. */
    public function mount(): void
    {
        app(CentroDeUsuario::class)->abrirSupervisado(auth()->user(), request()->query('centro'));
    }

    // -------------------------------------------------------------------------
    // Computed
    // -------------------------------------------------------------------------

    /**
     * Excepciones profesionales activas hoy en el centro del supervisor.
     *
     * Solo incluye excepciones que afectan la disponibilidad y cuya franja
     * de inicio <= hoy y fin >= hoy.
     *
     * @return Collection<int, ExcepcionProfesional>
     */
    #[Computed]
    public function ausenciasHoy(): Collection
    {
        $centro = $this->centroDelSupervisor();
        if ($centro === null) {
            return new Collection;
        }

        $hoy = now()->toDateString();

        return ExcepcionProfesional::where('centro_id', $centro->id)
            ->where('afecta_disponibilidad', true)
            ->where('fecha_inicio', '<=', $hoy)
            ->where('fecha_fin', '>=', $hoy)
            ->with(['usuario', 'usuario.profesional'])
            ->get();
    }

    /**
     * Citas canceladas por ausencia hoy en el centro, pendientes de gestionar.
     *
     * Agrupadas por profesional_id para facilitar el renderizado por panel.
     *
     * @return Collection<int, Cita>
     */
    #[Computed]
    public function citasPendientes(): Collection
    {
        $centro = $this->centroDelSupervisor();
        if ($centro === null) {
            return new Collection;
        }

        return Cita::canceladasPorAusenciaSinGestionar($centro->id)
            ->with(['profesional', 'profesional.profesional', 'ciudadano', 'tipoSlot', 'reasignacion'])
            ->orderBy('hora_inicio')
            ->get();
    }

    /**
     * Las pendientes cuyo profesional ya no tiene una ausencia registrada hoy (se retiró después de
     * cancelarlas): siguen por gestionar y cuentan en el menú.
     *
     * @return Collection<int, Cita>
     */
    #[Computed]
    public function citasSinAusencia(): Collection
    {
        return $this->citasPendientes->whereNotIn('profesional_id', $this->ausenciasHoy->pluck('usuario_id')->all())->values();
    }

    /**
     * Citas en estado no-show ciudadano de hoy en el centro.
     *
     * @return Collection<int, Cita>
     */
    #[Computed]
    public function noshowsCiudadanos(): Collection
    {
        $centro = $this->centroDelSupervisor();
        if ($centro === null) {
            return new Collection;
        }

        return Cita::where('centro_id', $centro->id)
            ->where('fecha', now()->toDateString())
            ->where('estado', EstadoCita::NoShowCiudadano->value)
            ->with(['profesional', 'profesional.profesional', 'ciudadano', 'tipoSlot'])
            ->orderBy('hora_inicio')
            ->get();
    }

    // -------------------------------------------------------------------------
    // Acciones
    // -------------------------------------------------------------------------

    /** Abre el panel de reasignación para la cita indicada. */
    public function abrirReasignacion(int $citaId): void
    {
        $this->citaSeleccionadaId = $citaId;
        $this->panelAbierto = true;
    }

    /**
     * Descarta la cita cancelada sin reasignarla.
     *
     * La cita permanece cancelada con un motivo que indica el descarte explícito.
     * No crea ReasignacionCita.
     */
    public function descartar(int $citaId): void
    {
        $centro = $this->centroDelSupervisor();
        if ($centro === null) {
            return;
        }

        $cita = Cita::canceladasPorAusenciaSinGestionar($centro->id)->find($citaId);

        if ($cita === null) {
            return;
        }

        app(GestionAusenciaService::class)->descartarReasignacion($cita);

        unset($this->citasPendientes, $this->citasSinAusencia);
    }

    /** Libera el slot de un no-show ciudadano, devolviéndolo a estado disponible. */
    public function liberarSlot(int $citaId): void
    {
        $centro = $this->centroDelSupervisor();
        if ($centro === null) {
            return;
        }

        $cita = Cita::where('id', $citaId)
            ->where('centro_id', $centro->id)
            ->where('fecha', now()->toDateString())
            ->where('estado', EstadoCita::NoShowCiudadano->value)
            ->first();

        if ($cita === null) {
            return;
        }

        if ($cita->slot_id) {
            Slot::where('id', $cita->slot_id)->update(['estado' => EstadoSlot::Disponible->value]);
        }

        unset($this->noshowsCiudadanos);
    }

    /** Recibe el evento del panel hijo cuando se confirma una reasignación. */
    public function cerrarPanelReasignacion(): void
    {
        $this->panelAbierto = false;
        $this->citaSeleccionadaId = 0;
        unset($this->citasPendientes, $this->citasSinAusencia);
    }

    public function render(): View
    {
        return view('agenda::livewire.supervisor.ausencias-supervisor-page');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /** Centro supervisado por el usuario autenticado (activo o elegido en el selector). */
    private function centroDelSupervisor(): ?Centro
    {
        return app(CentroDeUsuario::class)->centroSupervisado(auth()->user());
    }
}
