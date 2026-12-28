<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Usuarios\Models\Cargo;
use Spatie\Permission\Models\Role;

/**
 * Sugerencias iniciales de roles por cargo (sección 2.9 de modulo-usuarios-permisos).
 *
 * Idempotente y no destructivo: un cargo que ya tiene alguna sugerencia
 * configurada no se toca. No crea cargos ni roles: los que no existen se omiten
 * y se informa por consola.
 *
 * Las sugerencias reflejan las configuradas en la BD compartida el 2026-09-25.
 * Los cargos se buscan por el slug de {@see CargosSeeder}: cada municipio puede cambiarles
 * el nombre sin perder su sugerencia.
 *
 * @see docs/instrucciones-cli/2026-09-roles-sugeridos-cargo.md Fase 3
 */
class RolesSugeridosCargoSeeder extends Seeder
{
    /**
     * Roles sugeridos por slug de cargo del catálogo.
     *
     * @var array<string, list<string>>
     */
    private const SUGERENCIAS = [
        'ts' => ['intervencion'],
        'psicologo' => ['intervencion', 'consulta_profesional'],
        'educadorsocial' => ['intervencion', 'consulta_profesional'],
        'terapeutaocupacional' => ['consulta_profesional'],
        'auxss' => ['intervencion', 'consulta_basica'],
        'abogado' => ['consulta_profesional', 'intervencion'],
        'coordinador' => ['supervision', 'intervencion'],
        'administrativo' => ['tramitacion'],
        'auxadmin' => ['consulta_basica', 'tramitacion'],
    ];

    /**
     * Carga las sugerencias en los cargos que aún no tienen ninguna.
     *
     * @return void
     */
    public function run(): void
    {
        foreach (self::SUGERENCIAS as $slug => $roles) {
            $cargo = Cargo::where('slug', $slug)->first();

            if ($cargo === null) {
                $this->command->warn("El cargo con slug «{$slug}» no existe: se omite su sugerencia.");

                continue;
            }

            if ($cargo->rolesSugeridos()->exists()) {
                $this->command->line("Cargo «{$cargo->nombre}» ya tiene sugerencias: no se modifica.");

                continue;
            }

            $existentes = Role::whereIn('name', $roles)->pluck('name')->all();

            foreach (array_diff($roles, $existentes) as $rolAusente) {
                $this->command->warn("Rol «{$rolAusente}» no existe: se omite para «{$cargo->nombre}».");
            }

            $cargo->sincronizarRolesSugeridos($existentes);
        }
    }
}
