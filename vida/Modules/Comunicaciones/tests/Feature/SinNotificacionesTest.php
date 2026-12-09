<?php

namespace Modules\Comunicaciones\Tests\Feature;

use App\Filament\Resources\BandejaPruebasAvisosResource;
use App\Models\User;
use App\Services\Auth\AvisosContrasena;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Modules\Comunicaciones\Enums\CanalAviso;
use Modules\Comunicaciones\Notifications\AvisoNotification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cierre de la 1.0, P9f: lo que envía VIDA es un aviso; «notificación» queda para las notificaciones
 * formales de la Ley 39/2015, que VIDA no hace (TF-CIE-40).
 */
class SinNotificacionesTest extends TestCase
{
    use RefreshDatabase;

    /** TF-CIE-40 — Ni las vistas y traducciones del módulo, ni los correos ni la bandeja de pruebas dicen «notificación». [negativo] */
    #[Test]
    public function tf_cie_40_sin_notificacion_en_la_interfaz(): void
    {
        $ficheros = collect(['resources/views', 'lang'])
            ->map(fn (string $carpeta) => module_path('Comunicaciones', $carpeta))
            ->filter(fn (string $carpeta) => File::isDirectory($carpeta))
            ->flatMap(fn (string $carpeta) => File::allFiles($carpeta));
        $this->assertNotEmpty($ficheros);
        foreach ($ficheros as $fichero) {
            $this->assertDoesNotMatchRegularExpression('/notificaci/iu', $fichero->getContents(), $fichero->getRelativePathname());
        }

        foreach ([AvisosContrasena::recuperacion('https://vida.test/restablecer-contrasena/x'), AvisosContrasena::cambiada()] as $aviso) {
            $correo = (new AvisoNotification($aviso, CanalAviso::Correo, 1))->toMail(Notification::route('mail', 'a@vida.test'));
            $this->assertDoesNotMatchRegularExpression('/notificaci/iu', $correo->subject.' '.$correo->render(), $aviso->tipo);
        }

        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('adm_sistema');
        $pagina = $this->actingAs($admin)->get(BandejaPruebasAvisosResource::getUrl('index'))->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/notificaci/iu', strip_tags((string) $pagina));
    }
}
