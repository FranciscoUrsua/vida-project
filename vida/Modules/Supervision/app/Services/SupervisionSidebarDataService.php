<?php

namespace Modules\Supervision\Services;

use App\Models\AccesoProtegido;
use App\Models\User;
use Modules\Agenda\Models\Cita;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Intervencion\Models\Derivacion;
use Modules\Usuarios\Services\SolicitudesAprobacion;

/**
 * Servicio de datos para el sidebar del interfaz operativo de Supervisión.
 *
 * Proporciona los contadores para los badges del sidebar:
 * - Total de solicitudes de rol pendientes de aprobación en el ámbito del supervisor
 * - Total de accesos a expedientes protegidos pendientes de revisión (si aplica)
 * - Citas por reasignar tras una ausencia en el centro supervisado
 * - Derivaciones pendientes del centro supervisado (fase 4 de low hanging fruit)
 */
class SupervisionSidebarDataService
{
    /**
     * Número total de solicitudes pendientes en el ámbito del supervisor.
     *
     * Suma asignaciones de rol con estado=pendiente_aprobacion cuyo usuario
     * está adscrito a una UO bajo el subárbol del supervisor, más accesos
     * a colectivos protegidos pendientes de ese mismo ámbito.
     *
     * @param int $usuarioId ID del usuario supervisor
     */
    public function aprobacionesPendientes(int $usuarioId): int
    {
        /** @var User|null $supervisor */
        $supervisor = User::find($usuarioId);

        if ($supervisor === null) {
            return 0;
        }

        $uoIds = $supervisor->uoSubtreeIds();

        if (empty($uoIds)) {
            return 0;
        }

        $totalRoles = app(SolicitudesAprobacion::class)->resolublesPor($supervisor)->count();

        $totalAccesosProtegidos = AccesoProtegido::where('estado', 'pendiente')
            ->count();

        return $totalRoles + $totalAccesosProtegidos;
    }

    /**
     * Citas de hoy canceladas por ausencia del profesional y sin reasignar ni descartar en el centro
     * supervisado: las mismas que lista «Ausencias» (DS-2026-12-27-07).
     */
    public function citasPorReasignar(User $usuario): int
    {
        $centro = $this->centroQueSupervisa($usuario);

        return $centro === null ? 0 : Cita::canceladasPorAusenciaSinGestionar($centro->id)->count();
    }

    /**
     * Derivaciones pendientes del centro supervisado: las mismas que lista la bandeja de
     * derivaciones de Supervisión (centro elegido en el selector, si lo supervisa).
     *
     * @param User $usuario Supervisor.
     */
    public function derivacionesPendientes(User $usuario): int
    {
        $centro = $this->centroQueSupervisa($usuario);

        return $centro === null ? 0 : Derivacion::query()->pendientes()->where('centro_destino_id', $centro->id)->count();
    }

    /** El centro elegido en el selector, si de verdad lo supervisa. */
    private function centroQueSupervisa(User $usuario): ?Centro
    {
        $centros = app(CentroDeUsuario::class);
        $centro = $centros->centroSupervisado($usuario);

        return $centro !== null && $centros->supervisa($usuario, $centro) ? $centro : null;
    }
}
