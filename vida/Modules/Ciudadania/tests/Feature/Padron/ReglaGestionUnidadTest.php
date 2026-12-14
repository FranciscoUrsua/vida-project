<?php

namespace Modules\Ciudadania\Tests\Feature\Padron;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Centro\Models\Centro;
use Modules\Ciudadania\Database\Seeders\TipoRelacionSeeder;
use Modules\Ciudadania\Http\Livewire\UnidadConvivenciaPanel;
use Modules\Ciudadania\Services\Padron\ConvivientesPadronService;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * TF-PAD-33 — Quién gestiona la unidad de convivencia, en un solo sitio
 * (`CiudadanoPolicy::gestionarUnidadConvivencia`): el panel y el Padrón dan lo mismo que la
 * regla (correcciones 11-14, tarea 11.1).
 */
class ReglaGestionUnidadTest extends TestCase
{
    use RefreshDatabase;

    private UnidadOrganizativa $uo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->seed(TipoRelacionSeeder::class);

        $this->uo = UnidadOrganizativa::create(['nombre' => 'CSS Regla UC', 'tipo' => 'centro', 'parent_id' => null, 'activa' => true]);
        Centro::create([
            'tipo_centro_id' => $this->tipoCentroId(),
            'nombre' => 'Centro Regla UC',
            'tipo_gestion' => 'municipal_directo',
            'unidad_organizativa_id' => $this->uo->id,
            'activo' => true,
            'fecha_alta' => today()->toDateString(),
        ]);
    }

    /** TF-PAD-33 — Matriz de usuarios, superficies y personas: el panel y el Padrón siguen la regla única. [negativo] */
    #[Test]
    public function tf_pad_33_el_panel_y_el_padron_siguen_la_regla_unica(): void
    {
        // Con `update` sin `gestionarConvivencia`, al revés y sin ninguna (ningún rol sembrado da la primera)
        $usuarios = [
            'solo_update' => $this->usuario('solo_update', 'intervencion', sin: ['ciudadano.editar_relaciones']),
            'solo_convivencia' => $this->usuario('solo_convivencia', 'consulta_basica', sin: ['ciudadano.editar']),
            'ninguna' => $this->usuario('ninguna', 'consulta_basica', sin: ['ciudadano.editar', 'ciudadano.editar_relaciones']),
        ];
        $personas = ['comun' => $this->persona(false), 'protegida' => $this->persona(true)];

        $obtenido = [];
        foreach ($usuarios as $u => $usuario) {
            foreach ($personas as $p => $persona) {
                foreach (['historia', 'ficha', 'plan'] as $superficie) {
                    $regla = Gate::forUser($usuario)->allows('gestionarUnidadConvivencia', [$persona, $superficie]);
                    $panel = $this->panelGestiona($usuario, $persona, $superficie);
                    $this->assertSame($regla, $panel, "Panel en {$superficie}, {$u}, {$p}: como la regla.");
                    $obtenido["{$u}.{$p}.{$superficie}"] = $panel;
                }
                $regla = Gate::forUser($usuario)->allows('gestionarUnidadConvivencia', [$persona, 'padron']);
                $padron = app(ConvivientesPadronService::class)->puedeGestionar($usuario, $persona);
                $this->assertSame($regla, $padron, "Padrón (alta), {$u}, {$p}: como la regla.");
                $obtenido["{$u}.{$p}.alta"] = $padron;
            }
        }

        $esperado = [];
        foreach (['comun', 'protegida'] as $p) {
            $esperado += [
                "solo_update.{$p}.historia" => true, "solo_update.{$p}.ficha" => false, "solo_update.{$p}.plan" => false, "solo_update.{$p}.alta" => false,
                "solo_convivencia.{$p}.historia" => false, "solo_convivencia.{$p}.ficha" => true, "solo_convivencia.{$p}.plan" => false, "solo_convivencia.{$p}.alta" => true,
                "ninguna.{$p}.historia" => false, "ninguna.{$p}.ficha" => false, "ninguna.{$p}.plan" => false, "ninguna.{$p}.alta" => false,
            ];
        }
        ksort($esperado);
        ksort($obtenido);
        $this->assertSame($esperado, $obtenido, 'Quién gestiona no cambia: Historia Social con `update`, ficha y alta con `gestionarConvivencia`, plan nunca.');
    }

    private function panelGestiona(User $usuario, Ciudadano $titular, string $superficie): bool
    {
        try {
            return (bool) Livewire::actingAs($usuario)
                ->test(UnidadConvivenciaPanel::class, ['ciudadanoId' => $titular->id, 'superficie' => $superficie])
                ->get('puedeGestionar');
        } catch (HttpException) {
            return false;
        }
    }

    /** @param list<string> $sin */
    private function usuario(string $nombre, string $rolBase, array $sin): User
    {
        $rol = Role::create(['name' => 'test_'.$nombre, 'guard_name' => 'web']);
        $rol->syncPermissions(Role::findByName($rolBase, 'web')->permissions->pluck('name')->diff($sin)->all());

        $usuario = User::create(['name' => $nombre, 'email' => $nombre.'@vida360.test', 'password' => 'secreto', 'email_verified_at' => now(), 'primer_acceso' => false]);
        $usuario->assignRole($rol);
        UsuarioUo::create(['usuario_id' => $usuario->id, 'unidad_organizativa_id' => $this->uo->id, 'tipo_vinculo' => 'interno', 'fecha_inicio' => today()->toDateString()]);

        return $usuario;
    }

    private function persona(bool $protegida): Ciudadano
    {
        $persona = Ciudadano::factory()->create(['nivel_identificacion' => 'identificado', 'activo' => true, 'colectivo_extra_protegido' => false]);
        HistoriaSocial::create(['ciudadano_id' => $persona->id, 'unidad_organizativa_id' => $this->uo->id, 'ciudadano_protegido' => $protegida, 'estado' => 'abierta']);

        return $persona;
    }
}
