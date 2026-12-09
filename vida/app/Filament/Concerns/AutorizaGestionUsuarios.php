<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Autorización de los Resources de gestión de usuarios: asignaciones de rol,
 * perfiles horarios, excepciones y cuadrantes de los profesionales.
 *
 * Abiertos a `adm_sistema` y a `adm_usuarios`, que gestiona usuarios,
 * adscripciones y agendas (docs/modulo-usuarios-permisos.md §2, rol 3).
 * El resto del backoffice usa {@see AutorizaGestion} (solo `adm_sistema`).
 */
trait AutorizaGestionUsuarios
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->can('usuario.editar') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('usuario.crear') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('usuario.editar') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('usuario.dar_baja') ?? false;
    }
}
