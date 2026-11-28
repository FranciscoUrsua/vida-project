<?php

namespace App\Services\Auditoria;

use Database\Seeders\RolesSeeder;
use Spatie\Permission\Models\Role;

/**
 * Compara los permisos de cada rol en la BD con los que define `RolesSeeder` (L6 de
 * docs/instrucciones-cli/2026-11-low-hanging-fruit.md).
 *
 * Solo lee. Sirve para detectar permisos añadidos o quitados a mano en el backoffice sin
 * pasar por una migración (así entraron `centro.gestionar` y `configuracion.acceder` en
 * `supervision`). Un rol que no está en el seeder sale con todos sus permisos «de más».
 */
class ComparadorPermisosSeeder
{
    /**
     * Diferencias por rol: permisos de más (en la BD y no en el seeder) y de menos (al revés).
     *
     * Solo incluye los roles con alguna diferencia.
     *
     * @return array<string, array{de_mas: list<string>, de_menos: list<string>}>
     */
    public function diferencias(): array
    {
        $diferencias = [];

        foreach (Role::with('permissions')->orderBy('name')->get() as $rol) {
            $diferencia = $this->diferenciaDe($rol);
            if ($diferencia['de_mas'] !== [] || $diferencia['de_menos'] !== []) {
                $diferencias[$rol->name] = $diferencia;
            }
        }

        return $diferencias;
    }

    /**
     * Diferencias de un rol con el seeder.
     *
     * @param Role $rol
     *
     * @return array{de_mas: list<string>, de_menos: list<string>}
     */
    public function diferenciaDe(Role $rol): array
    {
        $enBd = $rol->permissions()->pluck('name')->all();
        $enSeeder = RolesSeeder::ROLES[$rol->name] ?? [];

        $deMas = array_values(array_diff($enBd, $enSeeder));
        $deMenos = array_values(array_diff($enSeeder, $enBd));
        sort($deMas);
        sort($deMenos);

        return ['de_mas' => $deMas, 'de_menos' => $deMenos];
    }
}
