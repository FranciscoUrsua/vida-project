<?php

namespace Tests\Feature\Analitica;

use App\Enums\AccionAuditEnum;
use App\Filament\Resources\ConfiguracionOrganizacionResource\Pages\CreateConfiguracion;
use App\Filament\Resources\ConfiguracionOrganizacionResource\Pages\ListConfiguracion;
use App\Models\Audit;
use App\Models\User;
use App\Services\Analitica\ConfiguracionReconciliacionAnalitica;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Organizacion\Models\Configuracion;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ConfiguracionReconciliacionAnaliticaTest extends TestCase
{
    use RefreshDatabase;

    public function test_adm_sistema_configura_desde_filament_y_el_cambio_queda_auditado(): void
    {
        $administracion = $this->administracionSistema();
        $configuracion = app(ConfiguracionReconciliacionAnalitica::class);

        $this->assertSame(30, $configuracion->minutos());
        Livewire::actingAs($administracion)->test(ListConfiguracion::class)
            ->callAction('limite_preparacion_analitica', ['minutos' => 45])
            ->assertHasNoActionErrors();

        $this->assertSame(45, $configuracion->minutos());
        $registro = Configuracion::query()->where('clave', ConfiguracionReconciliacionAnalitica::CLAVE)->sole();
        $auditoria = Audit::query()->where('accion', AccionAuditEnum::Editar->value)->where('auditable_id', $registro->getKey())->sole();
        $this->assertSame($administracion->getKey(), $auditoria->user_id);
        $this->assertSame('analitica_limite_preparacion_cambiado', $auditoria->contexto['evento']);
        $this->assertSame(30, $auditoria->contexto['antes_minutos']);
        $this->assertSame(45, $auditoria->contexto['despues_minutos']);
    }

    public function test_solo_quien_tiene_la_capacidad_de_configuracion_puede_modificarlo(): void
    {
        $administracion = $this->administracionSistema();
        $otroUsuario = User::factory()->create();
        $configuracion = app(ConfiguracionReconciliacionAnalitica::class);

        $this->assertTrue(Gate::forUser($administracion)->allows('gestionarReconciliacionAnalitica'));
        $this->assertFalse(Gate::forUser($otroUsuario)->allows('gestionarReconciliacionAnalitica'));
        $this->expectException(AuthorizationException::class);
        $configuracion->guardar($otroUsuario, 45);
    }

    public function test_rechaza_un_limite_que_no_supera_la_reserva_de_la_cola(): void
    {
        $administracion = $this->administracionSistema();
        $configuracion = app(ConfiguracionReconciliacionAnalitica::class);

        try {
            $configuracion->guardar($administracion, $configuracion->minimoMinutos() - 1);
            $this->fail('El límite no puede vencer mientras la cola aún reserva el job.');
        } catch (ValidationException) {
            $this->assertSame(30, $configuracion->minutos());
            $this->assertSame(0, Configuracion::query()->where('clave', ConfiguracionReconciliacionAnalitica::CLAVE)->count());
        }
    }

    public function test_el_formulario_generico_no_puede_editar_borrar_ni_crear_este_parametro(): void
    {
        $administracion = $this->administracionSistema();
        app(ConfiguracionReconciliacionAnalitica::class)->guardar($administracion, 45);
        $registro = Configuracion::query()->where('clave', ConfiguracionReconciliacionAnalitica::CLAVE)->sole();

        Livewire::actingAs($administracion)->test(ListConfiguracion::class)
            ->assertTableActionHidden('edit', $registro)
            ->assertTableActionHidden('delete', $registro);
        Livewire::actingAs($administracion)->test(CreateConfiguracion::class)
            ->fillForm([
                'clave' => ConfiguracionReconciliacionAnalitica::CLAVE,
                'tipo' => 'numero',
                'valor' => '10',
            ])
            ->call('create')
            ->assertHasFormErrors(['clave']);
    }

    private function administracionSistema(): User
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(Permission::findOrCreate('configuracion.acceder'));

        return $usuario;
    }
}
