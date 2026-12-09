<?php

namespace Tests\Feature\Sistema;

use App\Models\Callejero\CallejeroImportacion;
use App\Models\User;
use App\Services\Sistema\LatidoPlanificador;
use App\Services\Sistema\VigilanciaSistema;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Modules\Comunicaciones\Enums\CanalAviso;
use Modules\Comunicaciones\Models\EnvioAviso;
use Modules\Comunicaciones\Notifications\AvisoNotification;
use Modules\Mensajes\Models\Alerta;
use Modules\Mensajes\Models\AlertaDestinatario;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CatalogosVigilados;
use Tests\TestCase;

/**
 * TF-BLQ-60 a 62 — Vigilancia del sistema (`sistema:vigilar`, bloqueantes de la 1.0, fase 7).
 *
 * Datos: `$admSistema` (recibe los avisos) y `$intervencion` (no los recibe). qpdf y gs se
 * simulan con `Process::fake()` y el antivirus de tests es el falso, que no se comprueba.
 */
class VigilanciaSistemaTest extends TestCase
{
    use CatalogosVigilados;
    use RefreshDatabase;

    private User $admSistema;

    private User $intervencion;

    /** Salida de error simulada de qpdf; null, qpdf lee el fichero. */
    private ?string $errorQpdf = null;

    /**
     * Roles, un `adm_sistema`, un profesional y el resto de comprobaciones en verde.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->catalogosMinimosVigilados();

        $this->admSistema = User::factory()->create();
        $this->admSistema->assignRole('adm_sistema');
        $this->intervencion = User::factory()->create();
        $this->intervencion->assignRole('intervencion');

        Process::fake(fn ($proceso) => $this->errorQpdf !== null && str_contains(implode(' ', (array) $proceso->command), 'qpdf')
            ? Process::result(errorOutput: $this->errorQpdf, exitCode: 2)
            : Process::result());
        config(['sistema.vigilancia.disco_minimo_porcentaje' => 0]);
        CallejeroImportacion::create([
            'version' => '202611', 'origen' => 'prueba', 'numeros' => 10, 'importado_en' => now()->subDays(3),
        ]);
    }

    #[Test]
    public function tf_blq_60_sin_latido_avisa_a_adm_sistema_una_sola_vez(): void
    {
        $this->artisan('sistema:vigilar')->assertFailed();

        $avisos = $this->avisosDe($this->admSistema);
        $this->assertCount(1, $avisos);
        $this->assertSame(VigilanciaSistema::TITULO_PREFIJO.'el planificador no se ejecuta', $avisos->first()->titulo);
        $this->assertCount(0, $this->avisosDe($this->intervencion), 'Solo adm_sistema recibe la vigilancia.');

        // [negativo] El mismo fallo en la siguiente ejecución no repite el aviso.
        $this->artisan('sistema:vigilar')->assertFailed();
        $this->assertCount(1, $this->avisosDe($this->admSistema));
    }

    /** TF-CIE-39 — Un fallo nuevo avisa por correo a cada `adm_sistema`; el mismo fallo repetido no. [negativo] */
    #[Test]
    public function tf_cie_39_vigilancia_por_correo(): void
    {
        config(['comunicaciones.canales' => ['correo' => true, 'sms' => false, 'whatsapp' => false]]);
        Notification::fake();
        $otroAdm = User::factory()->create();
        $otroAdm->assignRole('adm_sistema');

        $this->artisan('sistema:vigilar')->assertFailed();

        $envios = EnvioAviso::where('tipo', 'vigilancia_sistema')->get();
        $this->assertEqualsCanonicalizing([$this->admSistema->id, $otroAdm->id], $envios->pluck('user_id')->all());
        $this->assertSame([CanalAviso::Correo], $envios->pluck('canal')->unique()->values()->all());
        Notification::assertSentOnDemandTimes(AvisoNotification::class, 2);

        $this->artisan('sistema:vigilar')->assertFailed();
        $this->assertSame(2, EnvioAviso::where('tipo', 'vigilancia_sistema')->count());
        $this->assertSame(0, EnvioAviso::where('user_id', $this->intervencion->id)->count());
    }

    #[Test]
    public function tf_blq_60_el_fallo_que_se_resuelve_y_vuelve_avisa_otra_vez(): void
    {
        $this->artisan('sistema:vigilar')->assertFailed();

        app(LatidoPlanificador::class)->registrar();
        $this->artisan('sistema:vigilar')->assertSuccessful();

        $this->travel(2)->hours();
        $this->artisan('sistema:vigilar')->assertFailed();

        $this->assertCount(2, $this->avisosDe($this->admSistema));
    }

    #[Test]
    public function tf_blq_61_callejero_de_hace_41_dias_avisa(): void
    {
        app(LatidoPlanificador::class)->registrar();
        CallejeroImportacion::query()->update(['importado_en' => now()->subDays(41)]);

        $this->artisan('sistema:vigilar')->assertFailed();

        $avisos = $this->avisosDe($this->admSistema);
        $this->assertCount(1, $avisos);
        $this->assertStringContainsString('callejero', $avisos->first()->titulo);
        $this->assertStringContainsString('41 días', $avisos->first()->cuerpo);
    }

    #[Test]
    public function tf_blq_61_callejero_de_hace_40_dias_no_avisa(): void
    {
        app(LatidoPlanificador::class)->registrar();
        CallejeroImportacion::query()->update(['importado_en' => now()->subDays(40)->addHour()]);

        $this->artisan('sistema:vigilar')->assertSuccessful();

        $this->assertCount(0, $this->avisosDe($this->admSistema));
    }

    #[Test]
    public function tf_blq_62_con_todo_bien_no_hay_avisos(): void
    {
        app(LatidoPlanificador::class)->registrar();

        $this->artisan('sistema:vigilar')->assertSuccessful();

        $this->assertSame(0, Alerta::count());
        Process::assertRan(fn ($proceso) => str_contains(implode(' ', (array) $proceso->command), 'qpdf'));
        Process::assertRan(fn ($proceso) => str_contains(implode(' ', (array) $proceso->command), 'gs'));
    }

    #[Test]
    public function avisa_de_los_trabajos_fallidos_y_de_los_nuevos_otra_vez(): void
    {
        app(LatidoPlanificador::class)->registrar();
        $this->trabajoFallido();

        $this->artisan('sistema:vigilar')->assertFailed();
        $this->artisan('sistema:vigilar')->assertFailed();
        $this->assertCount(1, $this->avisosDe($this->admSistema), 'Los mismos fallidos no repiten el aviso.');

        $this->trabajoFallido();
        $this->artisan('sistema:vigilar')->assertFailed();
        $this->assertCount(2, $this->avisosDe($this->admSistema), 'Un fallido nuevo sí avisa.');
    }

    #[Test]
    public function avisa_si_qpdf_o_gs_no_pueden_leer_la_zona_temporal(): void
    {
        app(LatidoPlanificador::class)->registrar();
        $this->errorQpdf = 'open: Permission denied';

        $this->artisan('sistema:vigilar')->assertFailed();

        $avisos = $this->avisosDe($this->admSistema);
        $this->assertCount(1, $avisos);
        $this->assertStringContainsString('qpdf', $avisos->first()->titulo);
        $this->assertStringContainsString('Permission denied', $avisos->first()->cuerpo);
        $this->assertSame([], glob(config('documentos.ingesta.directorio_temporal').'/vigilancia-*') ?: [], 'No deja ficheros de prueba.');
    }

    #[Test]
    public function avisa_si_queda_poco_disco(): void
    {
        app(LatidoPlanificador::class)->registrar();
        config(['sistema.vigilancia.disco_minimo_porcentaje' => 100]);

        $this->artisan('sistema:vigilar')->assertFailed();

        $this->assertStringContainsString('disco', $this->avisosDe($this->admSistema)->first()->titulo);
    }

    /**
     * Avisos recibidos por un usuario.
     *
     * @return Collection<int, Alerta>
     */
    private function avisosDe(User $usuario): Collection
    {
        $ids = AlertaDestinatario::where('usuario_id', $usuario->id)->pluck('alerta_id');

        return Alerta::whereIn('id', $ids)->orderBy('id')->get();
    }

    private function trabajoFallido(): void
    {
        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => '{}',
            'exception' => 'RuntimeException: prueba',
            'failed_at' => now(),
        ]);
    }
}
