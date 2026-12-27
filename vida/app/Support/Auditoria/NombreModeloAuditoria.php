<?php

namespace App\Support\Auditoria;

use Modules\Intervencion\Models\TipoPlan;
use Modules\Organizacion\Services\IdentidadMunicipio;

/**
 * Nombre de un modelo en la auditoría (`auditoria.modelos`), con la entidad y el plan principal
 * que tenga configurados la instalación (DS-2026-12-15-02).
 */
final class NombreModeloAuditoria
{
    public static function de(string $clase): string
    {
        $nombre = ((array) __('auditoria.modelos'))[$clase] ?? 'un registro';

        // Se consulta la configuración solo si el nombre la usa: esto corre en cada escritura auditada
        if (str_contains($nombre, ':de_la_entidad')) {
            return str_replace(':de_la_entidad', app(IdentidadMunicipio::class)->deLaEntidad(), $nombre);
        }
        if (str_contains($nombre, ':plan_principal')) {
            return str_replace(':plan_principal', TipoPlan::principal()?->nombreCorto() ?? 'plan principal', $nombre);
        }

        return $nombre;
    }
}
