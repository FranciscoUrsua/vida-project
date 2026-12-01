<?php

namespace Modules\Usuarios\Tests\Feature;

use App\Enums\AccionAuditEnum;
use App\Filament\Resources\ProfesionalResource\Pages\ListProfesionales;
use App\Filament\Resources\UsuarioResource\Pages\ListUsuarios;
use App\Models\Audit;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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
 * Reactivar un usuario desactivado (TF-LHF-29 y 30; fase 4 de low hanging fruit, L9 y L9 bis).
 *
 * Reactiva quien tenía en su ámbito las adscripciones que se cerraron al desactivarlo (o
 * `adm_sistema`), desde Mi equipo (filtro «Desactivados») y desde Filament. La reactivación
 * se audita y no devuelve las adscripciones.
 */
class ReactivarUsuarioTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    /**
     * Escenario de Tipo de Centro.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
    }

    /**
     * Profesional con cuenta adscrita al CSS Norte, ya desactivado por su directora.
     *
     * @param string $alias
     *
     * @return User
     */
    private function desactivadoDelNorte(string $alias): User
    {
        $profesional = Profesional::create([
            'nombre' => ucfirst($alias),
            'apellido1' => 'Desactivada',
            'sexo' => 'F',
            'cargo_id' => Cargo::firstOrCreate(['nombre' => 'Trabajador/a social'], ['activo' => true])->id,
            'tipo_relacion_id' => TipoRelacionProfesional::firstOrCreate(['nombre' => 'Funcionario/a de carrera'], ['es_externo' => false, 'activo' => true])->id,
            'fecha_inicio' => '2020-01-01',
            'activo' => true,
        ]);
        $usuario = $this->usuario($alias, 'intervencion', $this->cssNorte->unidadOrganizativa, $profesional);

        app(SalidaCentroService::class)->desactivarProfesional($profesional, $this->directoraNorte);

        return $usuario->fresh();
    }

    /** TF-LHF-29 — Quien puede desactivar reactiva: sin desactivación, auditado y sin adscripciones. */
    #[Test]
    public function tf_lhf_29_reactivar(): void
    {
        $desdeEquipo = $this->desactivadoDelNorte('lucia');
        $desdeFilament = $this->desactivadoDelNorte('marta');
        $this->assertTrue($desdeEquipo->estaDesactivado());

        // Mi equipo: el filtro «Desactivados» lo lista con la acción
        Livewire::actingAs($this->directoraNorte)->test(EquipoPage::class)
            ->assertDontSee($desdeEquipo->profesional->nombre_completo)
            ->call('filtrar', true)
            ->assertSee($desdeEquipo->profesional->nombre_completo)
            ->assertSee('Reactivar')
            ->call('reactivar', $desdeEquipo->profesional->id)
            ->assertHasNoErrors()
            ->assertSee('No recupera sus adscripciones');

        // Filament: adm_sistema desde la lista de usuarios
        Livewire::actingAs($this->admin)->test(ListUsuarios::class)
            ->filterTable('desactivado', true)
            ->assertTableActionVisible('reactivar', $desdeFilament)
            ->callTableAction('reactivar', $desdeFilament)
            ->assertHasNoTableActionErrors();

        foreach ([[$desdeEquipo, $this->directoraNorte], [$desdeFilament, $this->admin]] as [$usuario, $actor]) {
            $usuario->refresh();
            $this->assertNull($usuario->desactivado_en);
            $this->assertNull($usuario->desactivado_por_id);
            // No restaura adscripciones: hay que adscribirlo de nuevo (las cerradas hoy siguen
            // contando como vigentes hasta el final del día; ninguna queda abierta)
            $this->assertSame(0, $usuario->adscripciones()->whereNull('fecha_fin')->count());
            Carbon::setTestNow('2026-11-03 10:00');
            $this->assertSame(0, $usuario->adscripcionesVigentes()->count());
            Carbon::setTestNow('2026-11-02 10:00');
            $this->assertTrue(Audit::where('accion', AccionAuditEnum::Reactivacion->value)
                ->where('auditable_type', User::class)
                ->where('auditable_id', $usuario->id)
                ->where('user_id', $actor->id)
                ->exists());
        }

        // Desde Mi equipo también vuelve el profesional; desde la lista de usuarios, solo la cuenta
        $this->assertTrue($desdeEquipo->profesional->fresh()->activo);
        $this->assertFalse($desdeFilament->profesional->fresh()->activo);

        // El profesional se reactiva desde su recurso
        Livewire::actingAs($this->admin)->test(ListProfesionales::class)
            ->filterTable('activo', false)
            ->callTableAction('reactivar', $desdeFilament->profesional);
        $this->assertTrue($desdeFilament->profesional->fresh()->activo);
    }

    /** TF-LHF-30 — Quien no puede desactivar no ve la acción ni puede llamarla. [negativo] */
    #[Test]
    public function tf_lhf_30_reactivar_sin_permiso(): void
    {
        $desactivado = $this->desactivadoDelNorte('lucia');
        $admUsuariosSur = $this->usuario('admus.sur', 'adm_usuarios', $this->cssSur->unidadOrganizativa);
        $servicio = app(SalidaCentroService::class);

        // La supervisión de otro centro: no lo lista y la llamada directa se rechaza
        Livewire::actingAs($this->directoraSur)->test(EquipoPage::class)
            ->call('filtrar', true)
            ->assertDontSee($desactivado->profesional->nombre_completo)
            ->call('reactivar', $desactivado->profesional->id)
            ->assertHasErrors('reactivar');

        // adm_usuarios de otra UO: la acción no aparece en Filament
        Livewire::actingAs($admUsuariosSur)->test(ListUsuarios::class)
            ->filterTable('desactivado', true)
            ->assertTableActionHidden('reactivar', $desactivado);

        foreach ([$this->directoraSur, $admUsuariosSur, $this->psicologa] as $actor) {
            // La regla vive en UserPolicy::reactivar (autorización solo en policies)
            $this->assertFalse($actor->can('reactivar', $desactivado), $actor->email);

            try {
                $servicio->reactivarUsuario($desactivado, $actor);
                $this->fail("{$actor->email} no debería poder reactivar");
            } catch (AuthorizationException) {
                // esperado
            }
        }

        // Nadie se reactiva a sí mismo
        $this->assertFalse($desactivado->can('reactivar', $desactivado));

        $this->assertTrue($desactivado->fresh()->estaDesactivado());
        $this->assertFalse(Audit::where('accion', AccionAuditEnum::Reactivacion->value)->exists());
    }
}
