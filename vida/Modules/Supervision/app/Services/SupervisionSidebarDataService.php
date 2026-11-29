<?php

namespace Modules\Supervision\Services;

use App\Models\AccesoProtegido;
use App\Models\User;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Intervencion\Models\Derivacion;
use Modules\Usuarios\Models\UsuarioRol;

/**
 * Servicio de datos para el sidebar del interfaz operativo de Supervisión.
 *
 * Proporciona los contadores para los badges del sidebar:
 * - Total de solicitudes de rol pendientes de aprobación en el ámbito del supervisor
 * - Total de accesos a expedientes protegidos pendientes de revisión (si aplica)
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
     *
     * @return int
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

        $totalRoles = UsuarioRol::resolublesPor($supervisor)
            ->count();

        $totalAccesosProtegidos = AccesoProtegido::where('estado', 'pendiente')
            ->count();

        return $totalRoles + $totalAccesosProtegidos;
    }

    /**
     * Derivaciones pendientes del centro supervisado: las mismas que lista la bandeja de
     * derivaciones de Supervisión (centro elegido en el selector, si lo supervisa).
     *
     * @param User $usuario Supervisor.
     *
     * @return int
     */
    public function derivacionesPendientes(User $usuario): int
    {
        $centros = app(CentroDeUsuario::class);
        $centro = $centros->centroSupervisado($usuario);

        if ($centro === null || ! $centros->supervisa($usuario, $centro)) {
            return 0;
        }

        return Derivacion::query()->pendientes()->where('centro_destino_id', $centro->id)->count();
    }
}
