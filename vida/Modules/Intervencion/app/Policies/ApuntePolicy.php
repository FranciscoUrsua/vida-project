<?php

namespace Modules\Intervencion\Policies;

use App\Models\HistoriaSocial;
use App\Models\User;
use Modules\Intervencion\Enums\VisibilidadApunte;
use Modules\Intervencion\Models\Apunte;
use Modules\Intervencion\Services\ActuacionesEncargo;

/**
 * Policy de autorización para Apunte del módulo Intervención.
 *
 * Implementa las tres reglas de visibilidad descritas en docs/modulo-intervencion.md §7.2:
 * - privada: solo el autor, sin excepción de rol ni jerarquía (precedencia absoluta)
 * - profesionales: quien puede ver la Historia Social del apunte; el autor puede editar
 * - ciudadano: igual que profesionales y, en el futuro, el ciudadano vía carpeta ciudadana
 *
 * Vía de encargo (EA-7 de docs/instrucciones-cli/2026-11-encargo-actuaciones.md): el
 * profesional de encargo no lee la Historia Social. Qué apuntes le llegan lo decide el scope
 * `ambito_uo` (solo los suyos, condición B) y, dentro de un encargo, `ActuacionesEncargo::visibles()`;
 * `view` le deja ver lo suyo dentro del encargo (`ActuacionesEncargo::esVisible()`) y nada más.
 *
 * Regla adicional de eliminación: solo los apuntes privados pueden eliminarse
 * (son notas personales del profesional). Los apuntes de visibilidad profesionales
 * o ciudadano son registro permanente e ineliminable por diseño.
 */
class ApuntePolicy
{
    /**
     * Determina si el usuario puede ver el apunte (L1 de instrucciones-cli/2026-11-low-hanging-fruit.md).
     *
     * Privado: solo su autor, sin excepción de rol ni jerarquía (precedencia absoluta).
     * No privado: su autor, quien pasa `HistoriaSocialPolicy::view` sobre su historia o
     * quien lo ve por un encargo (`ActuacionesEncargo::esVisible()`). La policy no se fía
     * del scope `ambito_uo`: un apunte cargado con `withoutGlobalScopes()` de una historia
     * ajena queda denegado. Supervisión sin `intervencion` no lo ve (R2).
     *
     * @param User $usuario
     * @param Apunte $apunte
     *
     * @return bool
     */
    public function view(User $usuario, Apunte $apunte): bool
    {
        if ($usuario->id === $apunte->autor_id) {
            return true;
        }

        if ($apunte->visibilidad === VisibilidadApunte::Privada) {
            return false;
        }

        $historia = HistoriaSocial::withoutGlobalScopes()->find($apunte->historia_id);

        if ($historia !== null && $usuario->can('view', $historia)) {
            return true;
        }

        return app(ActuacionesEncargo::class)->esVisible($usuario, $apunte);
    }

    /**
     * Determina si el usuario puede editar el apunte.
     *
     * Solo el autor puede editar sus propios apuntes.
     */
    public function update(User $usuario, Apunte $apunte): bool
    {
        return $usuario->id === $apunte->autor_id;
    }

    /**
     * Determina si el usuario puede eliminar el apunte.
     *
     * Solo se pueden eliminar apuntes privados (notas personales del profesional).
     * Los apuntes de visibilidad profesionales o ciudadano son registro permanente.
     */
    public function delete(User $usuario, Apunte $apunte): bool
    {
        return $apunte->visibilidad === VisibilidadApunte::Privada
            && $usuario->id === $apunte->autor_id;
    }
}
