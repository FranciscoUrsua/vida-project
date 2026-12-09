<?php

namespace Tests\Feature\Auth;

use App\Filament\Resources\UsuarioResource\Pages\EditUsuario;
use App\Livewire\CambiarContrasena;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Comunicaciones\Enums\CanalAviso;
use Modules\Comunicaciones\Enums\EstadoEnvio;
use Modules\Comunicaciones\Models\EnvioAviso;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cierre de la 1.0, P9d: aviso «Tu contraseña se ha cambiado» tras el cambio propio y tras la
 * asignación por `adm_usuarios` (TF-CIE-38). La recuperación por enlace lo cubre `RecuperacionContrasenaTest`.
 */
class AvisoContrasenaCambiadaTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    private const ACTUAL = 'ClaveDePrueba2026';

    private const NUEVA = 'ClaveNueva2026xyz';

    private User $ts;

    private User $admUsuarios;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
        config(['comunicaciones.canales' => ['correo' => true, 'sms' => false, 'whatsapp' => false]]);

        $this->ts = $this->usuario('ts.cambio', 'intervencion', $this->uoArea);
        $this->ts->forceFill(['password' => self::ACTUAL])->save();
        $this->admUsuarios = $this->usuario('adm.cambio', 'adm_usuarios', $this->uoArea);
    }

    /** TF-CIE-38 — Aviso tras el cambio propio y tras la asignación por `adm_usuarios`; sin cambio de contraseña, ninguno. [negativo] */
    #[Test]
    public function tf_cie_38_contrasena_cambiada(): void
    {
        $this->actingAs($this->ts);
        Livewire::test(CambiarContrasena::class)
            ->set('actual', self::ACTUAL)
            ->set('nueva', self::NUEVA)
            ->set('nuevaConfirmacion', self::NUEVA)
            ->call('guardar')
            ->assertHasNoErrors();
        $this->assertSame(1, $this->avisos());

        // Editar el usuario sin tocar la contraseña no avisa
        Livewire::actingAs($this->admUsuarios)->test(EditUsuario::class, ['record' => $this->ts->getKey()])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(1, $this->avisos());

        Livewire::actingAs($this->admUsuarios)->test(EditUsuario::class, ['record' => $this->ts->getKey()])
            ->fillForm(['password' => 'Asignada2026abc'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(2, $this->avisos());

        $this->assertSame([CanalAviso::Correo], EnvioAviso::pluck('canal')->unique()->values()->all());
        $this->assertNotContains(EstadoEnvio::SinCanal, EnvioAviso::pluck('estado')->all());
    }

    /** @phpstan-impure */
    private function avisos(): int
    {
        return EnvioAviso::where('tipo', 'contrasena_cambiada')->where('user_id', $this->ts->id)->count();
    }
}
