<?php

namespace Tests\Feature\Analitica;

use App\Enums\Analitica\EstadoEjecucionExportacion;
use App\Models\Analitica\EjecucionExportacionAnalitica;
use App\Models\Analitica\PerfilExportacion;
use App\Models\Analitica\PerfilExportacionVersion;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schedule as ScheduleFacade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Documentos\Contracts\AlmacenDocumentos;
use Tests\TestCase;

class PurgarResultadosAnaliticosCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_comando_purga_solo_los_resultados_analiticos_vencidos(): void
    {
        Storage::fake('documentos');
        config(['documentos.clave_maestra' => 'base64:'.base64_encode(random_bytes(32))]);
        $actor = User::factory()->create();
        $perfil = (new PerfilExportacion)->forceFill([
            'codigo' => 'purga-'.Str::uuid(),
            'estado' => 'activo',
            'version_actual' => 1,
        ]);
        $perfil->save();
        $version = (new PerfilExportacionVersion)->forceFill([
            'perfil_id' => $perfil->getKey(),
            'numero_version' => 1,
            'configuracion' => [],
            'configurador_id' => $actor->getKey(),
            'created_at' => now(),
        ]);
        $version->save();
        $almacen = app(AlmacenDocumentos::class);
        $vencido = $this->ejecucion($version, $actor, $almacen, now()->subSecond());
        $vigente = $this->ejecucion($version, $actor, $almacen, now()->addMinute());

        $this->artisan('analitica:purgar-resultados')
            ->expectsOutput('Resultados analíticos purgados: 1.')
            ->assertSuccessful();

        $vencidoActual = $vencido->fresh();
        $vigenteActual = $vigente->fresh();
        $this->assertSame(EstadoEjecucionExportacion::Caducada, $vencidoActual->estado);
        $this->assertSame('resultado_caducado', $vencidoActual->codigo_resultado);
        $this->assertNull($vencidoActual->resultado_objeto);
        $this->assertFalse($almacen->existe($vencido->getRawOriginal('resultado_objeto')));
        $this->assertSame(EstadoEjecucionExportacion::Preparada, $vigenteActual->estado);
        $this->assertSame($vigente->getRawOriginal('resultado_objeto'), $vigenteActual->resultado_objeto);
        $this->assertTrue($almacen->existe($vigenteActual->resultado_objeto));
    }

    public function test_planificador_ejecuta_la_purga_cada_minuto_sin_solapamiento(): void
    {
        $eventos = $this->planificador()->events();
        $purga = collect($eventos)->first(fn ($evento): bool => str_contains((string) $evento->command, 'analitica:purgar-resultados'));
        $reconciliacion = collect($eventos)->first(fn ($evento): bool => str_contains((string) $evento->command, 'analitica:reconciliar-preparaciones'));

        $this->assertNotNull($purga);
        $this->assertSame('* * * * *', $purga->expression);
        $this->assertTrue($purga->withoutOverlapping);
        $this->assertNotNull($reconciliacion);
        $this->assertSame('* * * * *', $reconciliacion->expression);
        $this->assertTrue($reconciliacion->withoutOverlapping);
    }

    private function ejecucion(
        PerfilExportacionVersion $version,
        User $actor,
        AlmacenDocumentos $almacen,
        Carbon $caducidad,
    ): EjecucionExportacionAnalitica {
        $objeto = (string) Str::uuid();
        $almacen->guardar($objeto, 'objeto-cifrado-de-prueba');
        $ejecucion = (new EjecucionExportacionAnalitica)->forceFill([
            'identificador' => (string) Str::uuid(),
            'perfil_version_id' => $version->getKey(),
            'solicitante_id' => $actor->getKey(),
            'actor_servicio_id' => $actor->getKey(),
            'estado' => EstadoEjecucionExportacion::Preparada,
            'tipo_ambito' => 'global',
            'unidades_organizativas' => [],
            'resultado_objeto' => $objeto,
            'resultado_clave_cifrada' => 'clave-envuelta',
            'resultado_id_clave_maestra' => 'prueba',
            'resultado_sha256' => hash('sha256', 'objeto-cifrado-de-prueba'),
            'resultado_bytes' => strlen('objeto-cifrado-de-prueba'),
            'resultado_expira_en' => $caducidad,
        ]);
        $ejecucion->save();

        return $ejecucion;
    }

    private function planificador(): Schedule
    {
        $this->app->instance(Schedule::class, new Schedule);
        ScheduleFacade::clearResolvedInstances();
        require base_path('routes/console.php');

        return $this->app->make(Schedule::class);
    }
}
