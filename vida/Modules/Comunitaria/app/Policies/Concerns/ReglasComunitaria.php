<?php

namespace Modules\Comunitaria\Policies\Concerns;

use App\Models\User;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;

/**
 * Reglas comunes de las policies de intervención comunitaria (§6 del diseño, paso 5 de las
 * instrucciones, DS-2026-12-01-15 y 17). Combinan el permiso con el centro:
 *
 * - **Módulo disponible** para el usuario: su centro activo lo tiene activo, o es supervisión de
 *   UO superior con algún centro de su ámbito que lo tenga, o tiene `ambito.global`.
 * - **Gestiona el centro**: `comunitaria.gestionar` (supervisión) con adscripción directa a la UO
 *   del centro y el módulo activo en él. La supervisión de UO superior no gestiona.
 * - **Lee el centro**: el módulo activo en el centro y, o `comunitaria.ver` con adscripción
 *   directa (cualquier rol del centro), o `centro.supervisar` con el centro en su ámbito
 *   (supervisión de UO superior, en lectura). Otros centros, no (RN-11).
 */
trait ReglasComunitaria
{
    /**
     * Si el usuario puede usar el módulo (directorio y menú).
     *
     * @param User $usuario
     *
     * @return bool
     */
    protected function moduloDisponible(User $usuario): bool
    {
        if ($usuario->can('ambito.global')) {
            return true;
        }

        $centros = app(CentroDeUsuario::class);
        if ($centros->centroActivo($usuario)?->tieneComunitaria() ?? false) {
            return true;
        }

        return $usuario->can('centro.supervisar')
            && $centros->centrosSupervisables($usuario)->contains(fn (Centro $c) => $c->tieneComunitaria());
    }

    /**
     * Si el centro activo del usuario tiene el módulo (o el usuario tiene ámbito global): la
     * condición para editar el directorio.
     *
     * @param User $usuario
     *
     * @return bool
     */
    protected function moduloEnSuCentro(User $usuario): bool
    {
        return $usuario->can('ambito.global')
            || (app(CentroDeUsuario::class)->centroActivo($usuario)?->tieneComunitaria() ?? false);
    }

    /**
     * Si el usuario es la supervisión del centro con el módulo activo.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    protected function gestionaCentro(User $usuario, Centro $centro): bool
    {
        return $usuario->can('comunitaria.gestionar')
            && $centro->tieneComunitaria()
            && app(CentroDeUsuario::class)->adscritoA($usuario, $centro);
    }

    /**
     * Si el usuario ve lo comunitario del centro (vínculos, reuniones, actividades).
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    protected function leeCentro(User $usuario, Centro $centro): bool
    {
        if (! $centro->tieneComunitaria()) {
            return false;
        }

        $centros = app(CentroDeUsuario::class);

        return ($usuario->can('comunitaria.ver') && $centros->adscritoA($usuario, $centro))
            || $centros->supervisa($usuario, $centro);
    }
}
