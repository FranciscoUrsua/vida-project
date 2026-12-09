<?php

namespace Modules\Comunicaciones\Tests\Feature;

use App\Filament\Resources\BandejaPruebasAvisosResource;
use App\Filament\Resources\BandejaPruebasAvisosResource\Pages\ListBandejaPruebasAvisos;
use App\Models\User;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Comunicaciones\Enums\CanalAviso;
use Modules\Comunicaciones\Enums\EstadoEnvio;
use Modules\Comunicaciones\Models\EnvioAviso;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cierre de la 1.0, P9b: la bandeja de pruebas del backoffice enseña a `adm_sistema` los avisos
 * simulados, con los enlaces con token enmascarados (TF-CIE-33).
 */
class BandejaPruebasTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = '0123456789abcdef0123456789abcdef';

    /** TF-CIE-33 — `adm_sistema` ve los simulados, con el token enmascarado; otro rol no abre la bandeja. [negativo] */
    #[Test]
    public function tf_cie_33_bandeja_de_pruebas(): void
    {
        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('adm_sistema');
        $admUsuarios = User::factory()->create();
        $admUsuarios->assignRole('adm_usuarios');

        $simulado = EnvioAviso::create([
            'tipo' => 'recuperacion_contrasena', 'canal' => CanalAviso::Sms, 'user_id' => $admUsuarios->id, 'estado' => EstadoEnvio::Simulado,
            'texto' => 'VIDA: restablece tu contraseña en https://vida.test/restablecer-contrasena/'.self::TOKEN.'?token='.self::TOKEN,
        ]);
        $correo = EnvioAviso::create(['tipo' => 'contrasena_cambiada', 'canal' => CanalAviso::Correo, 'user_id' => $admin->id, 'estado' => EstadoEnvio::Enviado]);

        $this->actingAs($admin)->get(BandejaPruebasAvisosResource::getUrl('index'))
            ->assertOk()
            ->assertSee('VIDA: restablece tu contraseña')
            ->assertSee($admUsuarios->name)
            ->assertDontSee(self::TOKEN);
        Livewire::actingAs($admin)->test(ListBandejaPruebasAvisos::class)
            ->assertCanSeeTableRecords([$simulado])
            ->assertCanNotSeeTableRecords([$correo]);

        $this->flushSession();
        $this->actingAs($admUsuarios)->get(BandejaPruebasAvisosResource::getUrl('index'))->assertForbidden();
    }
}
