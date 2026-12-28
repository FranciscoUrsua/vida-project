<?php

namespace Modules\Usuarios\Tests\Feature\Autorizacion;

use App\Enums\AccionAuditEnum;
use App\Filament\Resources\UsuarioResource\Pages\ListUsuarios;
use App\Models\Audit;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Intervencion\Services\Asignacion\SalidaCentroService;
use Modules\Supervision\Http\Livewire\EquipoPage;
use Modules\Usuarios\Models\Cargo;
use Modules\Usuarios\Models\Profesional;
use Modules\Usuarios\Models\TipoRelacionProfesional;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-AUT-03 — Desactivar y reactivar se deciden en `UserPolicy` y `ProfesionalPolicy`, con la
 * misma regla de antes, y la Mi equipo, la acción de Filament y el servicio responden igual.
 *
 * @see docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md
 */
class DesactivarReactivarTest extends TestCase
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

    /** TF-AUT-03 — Supervisión y administración de usuarios con ámbito sí; de otra UO no; adm_sistema sí; uno mismo nunca. [positivo + negativo] */
    #[Test]
    public function tf_aut_03_desactivar_y_reactivar(): void
    {
        $admUsuariosNorte = $this->usuario('adm.usuarios.norte', 'adm_usuarios', $this->uoCssNorte);
        $admUsuariosSur = $this->usuario('adm.usuarios.sur', 'adm_usuarios', $this->uoCssSur);

        // Desactivar a una profesional activa del CSS Norte
        $activa = $this->profesionalDelNorte('activa');
        foreach ([[$this->directoraNorte, true], [$admUsuariosNorte, true], [$this->admin, true],
            [$this->directoraSur, false], [$admUsuariosSur, false], [$this->psicologa, false], [$activa, false]] as [$actor, $puede]) {
            $this->assertSame($puede, $actor->can('desactivar', $activa), "desactivar: {$actor->email}");
        }

        // Reactivar a una cuenta desactivada desde el CSS Norte
        $desactivada = $this->profesionalDelNorte('desactivada');
        app(SalidaCentroService::class)->desactivarProfesional($desactivada->profesional, $this->directoraNorte);
        $desactivada->refresh();

        // TF-LFM-16 — Queda auditada con quien la hace, como la reactivación, una sola vez y sin datos de casos
        $bajas = Audit::where('accion', AccionAuditEnum::Desactivacion->value)->get();
        $this->assertCount(1, $bajas);
        $this->assertSame([User::class, $desactivada->id, $this->directoraNorte->id, null], [
            $bajas[0]->auditable_type, $bajas[0]->auditable_id, $bajas[0]->user_id, $bajas[0]->ciudadano_id,
        ]);
        app(SalidaCentroService::class)->desactivarUsuario($desactivada, $this->directoraNorte);
        $this->assertSame(1, Audit::where('accion', AccionAuditEnum::Desactivacion->value)->count());

        foreach ([[$this->directoraNorte, true], [$admUsuariosNorte, true], [$this->admin, true],
            [$this->directoraSur, false], [$admUsuariosSur, false], [$desactivada, false]] as [$actor, $puede]) {
            $this->assertSame($puede, $actor->can('reactivar', $desactivada), "reactivar: {$actor->email}");
            $this->assertSame($puede, $actor->can('reactivar', $desactivada->profesional), "reactivar profesional: {$actor->email}");
        }

        // [negativo] La supervisión de otra UO: el servicio rechaza, Mi equipo no la lista y Filament oculta la acción
        try {
            app(SalidaCentroService::class)->reactivarUsuario($desactivada, $this->directoraSur);
            $this->fail('La supervisión del CSS Sur no debía poder reactivar');
        } catch (AuthorizationException) {
        }

        Livewire::actingAs($this->directoraSur)->test(EquipoPage::class)
            ->call('filtrar', true)
            ->assertDontSee($desactivada->profesional->nombre_completo)
            ->call('reactivar', $desactivada->profesional->id)
            ->assertHasErrors('reactivar');

        Livewire::actingAs($admUsuariosSur)->test(ListUsuarios::class)
            ->filterTable('desactivado', true)
            ->assertTableActionHidden('reactivar', $desactivada);

        $this->assertTrue($desactivada->fresh()->estaDesactivado());

        // Quien sí puede, desde Mi equipo
        Livewire::actingAs($this->directoraNorte)->test(EquipoPage::class)
            ->call('filtrar', true)
            ->call('reactivar', $desactivada->profesional->id)
            ->assertHasNoErrors();
        $this->assertFalse($desactivada->fresh()->estaDesactivado());
    }

    /**
     * Profesional con cuenta `intervencion` adscrita al CSS Norte.
     *
     * @param string $alias
     *
     * @return User
     */
    private function profesionalDelNorte(string $alias): User
    {
        $profesional = Profesional::create([
            'nombre' => ucfirst($alias),
            'apellido1' => 'Prueba',
            'sexo' => 'F',
            'cargo_id' => Cargo::firstOrCreate(['nombre' => 'Trabajador/a social'], ['activo' => true])->id,
            'tipo_relacion_id' => TipoRelacionProfesional::firstOrCreate(['nombre' => 'Funcionario/a de carrera'], ['es_externo' => false, 'activo' => true])->id,
            'fecha_inicio' => '2020-01-01',
            'activo' => true,
        ]);

        return $this->usuario($alias, 'intervencion', $this->uoCssNorte, $profesional);
    }
}
