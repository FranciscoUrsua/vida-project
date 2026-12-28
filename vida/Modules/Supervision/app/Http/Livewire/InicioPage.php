<?php

namespace Modules\Supervision\Http\Livewire;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Models\Slot;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Organizacion\Services\ConfiguracionService;
use Modules\Supervision\Services\IndicadoresCentroService;
use Modules\Supervision\Services\SupervisionSidebarDataService;
use Modules\Usuarios\Models\AmpliacionAdscripcion;
use Modules\Usuarios\Models\AmpliacionOrganigrama;
use Modules\Usuarios\Models\UsuarioRol;
use Modules\Usuarios\Services\SolicitudesAprobacion;

/**
 * Pantalla de inicio (dashboard) del módulo de Supervisión.
 *
 * Muestra los KPIs operativos del centro (ratio de carga, espera media,
 * profesionales sin agenda, actividades próximas) y las aprobaciones
 * pendientes más recientes. No es analítica histórica.
 *
 * @property-read float $ratioCarga
 * @property-read Collection<int, UsuarioRol|AmpliacionAdscripcion|AmpliacionOrganigrama> $aprobacionesPendientes
 * @property-read float $umbralRatio
 * @property-read Collection<int, array{nombre: string, inicio: string, fin: string, total: int, disponibles: int, reservados: int}> $cuadranteDeHoy
 */
#[Layout('layouts.supervision')]
class InicioPage extends Component
{
    /** Umbral de ratio personas/profesional para la advertencia: el del centro supervisado (P1). */
    #[Computed]
    public function umbralRatio(): float
    {
        $centro = app(CentroDeUsuario::class)->centroSupervisado(auth()->user());

        return $centro !== null
            ? app(ConfiguracionEfectivaCentro::class)->umbralRatioCarga($centro)
            : (float) app(ConfiguracionService::class)->get('umbral_ratio_carga', 5);
    }

    /**
     * Ratio actual personas/profesional en la UO del supervisor.
     */
    #[Computed]
    public function ratioCarga(): float
    {
        $uoId = $this->uoIdSupervisor();

        if ($uoId === null) {
            return 0.0;
        }

        return app(IndicadoresCentroService::class)->ratioCarga($uoId);
    }

    /**
     * Resumen compacto del cuadrante de hoy: una fila por profesional con slots activos.
     *
     * @return Collection<int, array{nombre: string, inicio: string, fin: string, total: int, disponibles: int, reservados: int}>
     */
    #[Computed]
    public function cuadranteDeHoy(): Collection
    {
        $centro = app(CentroDeUsuario::class)->centroSupervisado(auth()->user());

        if ($centro === null) {
            return collect();
        }

        $slots = Slot::sinSustituidos()
            ->where('centro_id', $centro->id)
            ->where('fecha', today()->toDateString())
            ->with(['usuario.profesional'])
            ->orderBy('hora_inicio')
            ->get();

        return $slots
            ->groupBy('usuario_id')
            ->map(function ($grupo) {
                $prof = $grupo->first()?->usuario?->profesional;

                return [
                    'nombre' => $prof->nombre_completo ?? $grupo->first()?->usuario->email ?? '—',
                    'inicio' => substr($grupo->min('hora_inicio'), 0, 5),
                    'fin' => substr($grupo->max('hora_fin'), 0, 5),
                    'total' => $grupo->count(),
                    'disponibles' => $grupo->filter(fn ($s) => $s->estado === EstadoSlot::Disponible)->count(),
                    'reservados' => $grupo->filter(fn ($s) => $s->estado === EstadoSlot::Reservado)->count(),
                ];
            })
            ->sortBy('nombre')
            ->values();
    }

    /**
     * Solicitudes de rol y adscripción que puede resolver (máximo 5).
     *
     * @return Collection<int, UsuarioRol|AmpliacionAdscripcion|AmpliacionOrganigrama>
     */
    #[Computed]
    public function aprobacionesPendientes(): Collection
    {
        /** @var User $usuario */
        $usuario = auth()->user();

        return app(SolicitudesAprobacion::class)->resolublesPor($usuario)->take(5);
    }

    /**
     * Total de aprobaciones pendientes para mostrar el enlace «Ver todas».
     */
    #[Computed]
    public function totalAprobacionesPendientes(): int
    {
        return app(SupervisionSidebarDataService::class)
            ->aprobacionesPendientes(auth()->id());
    }

    /**
     * Indica si el ratio de carga supera el umbral configurado.
     */
    #[Computed]
    public function ratioSuperaUmbral(): bool
    {
        return $this->ratioCarga > $this->umbralRatio;
    }

    public function render(): View
    {
        return view('supervision::livewire.inicio-page');
    }

    /**
     * UO del centro supervisado (activo o elegido en el selector), o null si no hay.
     */
    private function uoIdSupervisor(): ?int
    {
        return app(CentroDeUsuario::class)->centroSupervisado(auth()->user())?->unidad_organizativa_id;
    }
}
