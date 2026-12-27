<?php

namespace Modules\Usuarios\Tests\Concerns;

use App\Models\UnidadOrganizativa;
use App\Models\User;
use Database\Seeders\ConfiguracionRolesSeeder;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Usuarios\Models\UsuarioRol;
use Modules\Usuarios\Services\AsignacionRolesService;
use Modules\Usuarios\Services\RequisitosAprobacion;
use Modules\Usuarios\Services\ResolucionRolesService;
use Spatie\Permission\Models\Role;

/**
 * Aprobación independiente (§2.8) sobre el escenario de Tipo de Centro: la Junta Norte es la UO
 * orgánicamente superior al CSS Norte y al CSS Sur; los CIAM cuelgan de otras juntas, sin superior común.
 */
trait AprobacionRolesTestSetup
{
    use TipoCentroTestSetup;

    protected User $asignador;

    protected User $coordinador;

    protected function montarAprobaciones(): void
    {
        $this->montarTipoCentro();
        $this->seed(ConfiguracionRolesSeeder::class);

        $this->asignador = $this->usuario('adm.css.norte', 'adm_usuarios', $this->uoCssNorte);
        $this->coordinador = $this->usuario('coord.css.norte', 'intervencion', $this->uoCssNorte);
    }

    /** Usuario con los dos roles que exige la aprobación ordinaria. */
    protected function aprobador(string $alias, UnidadOrganizativa $uo): User
    {
        $usuario = $this->usuario($alias, 'supervision', $uo);
        $usuario->syncRoles(['supervision', 'adm_usuarios']);

        return $usuario;
    }

    protected function solicitar(User $usuario, ?User $asignador = null, string $rol = 'supervision', ?UnidadOrganizativa $origen = null): UsuarioRol
    {
        $solicitud = app(AsignacionRolesService::class)->asignar($usuario, Role::where('name', $rol)->firstOrFail(), $asignador ?? $this->asignador, $origen?->id);
        $this->assertSame('pendiente_aprobacion', $solicitud->estado);

        return $solicitud;
    }

    protected function resolucion(): ResolucionRolesService
    {
        return app(ResolucionRolesService::class);
    }

    protected function requisitos(): RequisitosAprobacion
    {
        return app(RequisitosAprobacion::class);
    }

    protected function assertSinRol(User $usuario, string $rol = 'supervision'): void
    {
        $this->assertFalse($usuario->fresh()->hasRole($rol));
    }
}
