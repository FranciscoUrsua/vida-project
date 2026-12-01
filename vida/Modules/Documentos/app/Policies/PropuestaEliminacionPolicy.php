<?php

namespace Modules\Documentos\Policies;

use App\Models\User;

/**
 * Quién ve y resuelve (aprueba o rechaza) las propuestas de destrucción de documentos.
 *
 * Solo la administración del sistema. Es la regla que tenían `DestruccionDocumentosService` y
 * `PropuestaEliminacionResource`, movida aquí sin cambios (autorización solo en policies,
 * Fase 1). Se llama con `PropuestaEliminacion::class`.
 *
 * Solo define esta acción: Filament no consulta la policy para los métodos que no existen.
 */
class PropuestaEliminacionPolicy
{
    /**
     * Si el usuario puede ver y resolver las propuestas de destrucción.
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function resolver(User $usuario): bool
    {
        // Pendiente D-0 (DS-2026-12-01-10): sustituir el rol por el permiso `documento.resolver_destruccion`
        return $usuario->hasRole('adm_sistema');
    }
}
