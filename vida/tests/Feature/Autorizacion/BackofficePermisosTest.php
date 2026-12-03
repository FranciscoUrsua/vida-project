<?php

namespace Tests\Feature\Autorizacion;

use App\Filament\Pages\DemoWorldsPage;
use App\Filament\Resources\AuditResource;
use App\Filament\Resources\DocumentoResource;
use App\Filament\Resources\EstiloInformeResource;
use App\Filament\Resources\HorarioCentroResource;
use App\Filament\Resources\InformeResource;
use App\Filament\Resources\LogAlertasResource;
use App\Filament\Resources\ParametroInformeResource;
use App\Filament\Resources\PlantillaInformeResource;
use App\Filament\Resources\ProfesionalResource;
use App\Filament\Resources\PropuestaEliminacionResource;
use App\Filament\Resources\RedResource;
use App\Filament\Resources\RelacionAcompananteResource;
use App\Filament\Resources\RolResource;
use App\Filament\Resources\TipoActividadResource;
use App\Filament\Resources\TipoRelacionResource;
use App\Filament\Resources\TipoSlotResource;
use App\Filament\Resources\UsuarioResource;
use App\Filament\Resources\UsuarioRolResource;
use App\Filament\Widgets\ActividadCatalogosWidget;
use App\Filament\Widgets\AlertasSistemaWidget;
use App\Filament\Widgets\EstadoSistemaWidget;
use App\Filament\Widgets\RolesPendientesWidget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-AUT-05 — Los recursos y widgets del backoffice que pasaron de lista de roles a permiso o a
 * `BackofficePolicy` dejan entrar a los mismos roles que antes, y `adm_usuarios` solo en su
 * ámbito.
 *
 * @see docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md
 */
class BackofficePermisosTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    /**
     * Organigrama de Tipo de Centro.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
    }

    /** TF-AUT-05 — adm_sistema, adm_usuarios, supervisión e intervención ven, crean y editan lo mismo que antes. [positivo + negativo] */
    #[Test]
    public function tf_aut_05_backoffice_con_los_mismos_roles(): void
    {
        $admUsuarios = $this->usuario('adm.usuarios.norte', 'adm_usuarios', $this->uoCssNorte);
        $roles = [
            'adm_sistema' => $this->admin,
            'adm_usuarios' => $admUsuarios,
            'supervision' => $this->directoraNorte,
            'intervencion' => $this->psicologa,
        ];

        // Comprobación => roles que la pasan (los de la lista de roles que había antes)
        $matriz = [
            'RolResource::canViewAny' => [fn () => RolResource::canViewAny(), ['adm_sistema']],
            'TipoRelacionResource::canCreate' => [fn () => TipoRelacionResource::canCreate(), ['adm_sistema']],
            'RelacionAcompananteResource::canViewAny' => [fn () => RelacionAcompananteResource::canViewAny(), ['adm_sistema']],
            'TipoActividadResource::canViewAny (AutorizaGestion)' => [fn () => TipoActividadResource::canViewAny(), ['adm_sistema']],
            'DemoWorldsPage::canAccess' => [fn () => DemoWorldsPage::canAccess(), ['adm_sistema']],
            'PropuestaEliminacionResource::canViewAny' => [fn () => PropuestaEliminacionResource::canViewAny(), ['adm_sistema']],
            'ParametroInformeResource::canViewAny' => [fn () => ParametroInformeResource::canViewAny(), ['adm_sistema', 'supervision']],
            'ParametroInformeResource::canCreate' => [fn () => ParametroInformeResource::canCreate(), ['adm_sistema']],
            // La supervisión del helper es además la directora del CSS Norte (§9)
            'HorarioCentroResource::canViewAny' => [fn () => HorarioCentroResource::canViewAny(), ['adm_sistema', 'supervision']],
            'UsuarioResource::canViewAny' => [fn () => UsuarioResource::canViewAny(), ['adm_sistema', 'adm_usuarios']],
            'UsuarioResource::canCreate' => [fn () => UsuarioResource::canCreate(), ['adm_sistema', 'adm_usuarios']],
            'ProfesionalResource::canCreate' => [fn () => ProfesionalResource::canCreate(), ['adm_sistema', 'adm_usuarios']],
            'UsuarioRolResource::canViewAny (AutorizaGestionUsuarios)' => [fn () => UsuarioRolResource::canViewAny(), ['adm_sistema', 'adm_usuarios']],
            'AuditResource::canAccess' => [fn () => AuditResource::canAccess(), ['adm_sistema', 'supervision']],
            // La supervisión sola, ya no (B4 de los bloqueantes de la 1.0, TF-BLQ-14)
            'DocumentoResource::canViewAny' => [fn () => DocumentoResource::canViewAny(), ['adm_sistema']],
            'InformeResource::canViewAny' => [fn () => InformeResource::canViewAny(), ['adm_sistema']],
            'PlantillaInformeResource::canCreate' => [fn () => PlantillaInformeResource::canCreate(), ['adm_sistema', 'supervision']],
            'EstiloInformeResource::canViewAny' => [fn () => EstiloInformeResource::canViewAny(), ['adm_sistema', 'supervision']],
            'RedResource::canViewAny' => [fn () => RedResource::canViewAny(), ['adm_sistema', 'supervision']],
            'LogAlertasResource::canViewAny' => [fn () => LogAlertasResource::canViewAny(), ['adm_sistema', 'supervision']],
            // Solo adm_sistema (B8 de los bloqueantes de la 1.0, TF-BLQ-19)
            'TipoSlotResource::canViewAny' => [fn () => TipoSlotResource::canViewAny(), ['adm_sistema']],
            'AlertasSistemaWidget::canView' => [fn () => AlertasSistemaWidget::canView(), ['adm_sistema', 'supervision']],
            'EstadoSistemaWidget::canView' => [fn () => EstadoSistemaWidget::canView(), ['adm_sistema', 'adm_usuarios']],
            'ActividadCatalogosWidget::canView' => [fn () => ActividadCatalogosWidget::canView(), ['adm_sistema', 'adm_usuarios']],
            'RolesPendientesWidget::canView' => [fn () => RolesPendientesWidget::canView(), ['adm_sistema', 'adm_usuarios']],
        ];

        foreach ($matriz as $comprobacion => [$puede, $permitidos]) {
            foreach ($roles as $rol => $usuario) {
                $this->actingAs($usuario);
                $this->assertSame(in_array($rol, $permitidos, true), $puede(), "{$comprobacion} con {$rol}");
            }
        }

        // [negativo] adm_usuarios edita usuarios de su ámbito y no los de otra UO; adm_sistema, todos
        $this->actingAs($admUsuarios);
        $this->assertTrue(UsuarioResource::canEdit($this->directoraNorte));
        $this->assertFalse(UsuarioResource::canEdit($this->directoraSur));
        $this->assertFalse(UsuarioResource::canEdit($admUsuarios), 'nadie se edita a sí mismo');

        $this->actingAs($this->admin);
        $this->assertTrue(UsuarioResource::canEdit($this->directoraSur));

        /** @var User $supervision */
        $supervision = $this->directoraNorte;
        $this->actingAs($supervision);
        $this->assertFalse(UsuarioResource::canEdit($this->directoraSur));
    }
}
