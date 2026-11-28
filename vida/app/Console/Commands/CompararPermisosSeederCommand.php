<?php

namespace App\Console\Commands;

use App\Services\Auditoria\ComparadorPermisosSeeder;
use Illuminate\Console\Command;

/**
 * Lista, por rol, los permisos de más y de menos en la BD respecto a `RolesSeeder` (L6).
 * Solo lectura: no cambia nada en la BD.
 */
class CompararPermisosSeederCommand extends Command
{
    /** @var string */
    protected $signature = 'permisos:comparar-seeder';

    /** @var string */
    protected $description = 'Compara los permisos de cada rol en la BD con RolesSeeder (solo lectura)';

    /**
     * Imprime las diferencias por rol.
     *
     * @param ComparadorPermisosSeeder $comparador
     *
     * @return int
     */
    public function handle(ComparadorPermisosSeeder $comparador): int
    {
        $diferencias = $comparador->diferencias();

        if ($diferencias === []) {
            $this->info('Los permisos de la BD coinciden con RolesSeeder.');

            return self::SUCCESS;
        }

        foreach ($diferencias as $rol => $diferencia) {
            $this->line("<options=bold>{$rol}</>");
            foreach ($diferencia['de_mas'] as $permiso) {
                $this->line("  + {$permiso}  (en la BD, no en el seeder)");
            }
            foreach ($diferencia['de_menos'] as $permiso) {
                $this->line("  - {$permiso}  (en el seeder, no en la BD)");
            }
        }

        return self::SUCCESS;
    }
}
