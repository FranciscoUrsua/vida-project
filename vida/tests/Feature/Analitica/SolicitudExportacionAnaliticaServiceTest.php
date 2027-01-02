<?php

namespace Tests\Feature\Analitica;

use App\Contracts\Analitica\ProveedorConjuntoAnalitico;
use App\Enums\Analitica\EstadoEjecucionExportacion;
use App\Jobs\Analitica\IniciarEjecucionExportacionAnalitica;
use App\Models\Analitica\EjecucionExportacionAnalitica;
use App\Models\Analitica\PerfilExportacion;
use App\Models\Api\PerfilAnonimizacion;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Services\Analitica\CatalogoConjuntosAnaliticos;
use App\Services\Analitica\ContextoLecturaAnalitica;
use App\Services\Analitica\CustodiaResultadoExportacionAnalitica;
use App\Services\Analitica\DefinicionConjuntoAnalitico;
use App\Services\Analitica\PerfilExportacionService;
use App\Services\Analitica\PreparadorConjuntosAnaliticos;
use App\Services\Analitica\RegistroOrigenAnalitico;
use App\Services\Analitica\SolicitudExportacionAnaliticaService;
use App\Services\Analitica\ValidadorConfiguracionPerfilExportacion;
use App\Services\Api\AnonimizadorService;
use App\Services\Api\ValidadorKAnonimato;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Documentos\Contracts\AlmacenDocumentos;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SolicitudExportacionAnaliticaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_encola_solo_el_id_y_el_worker_revalida_capacidad_y_perfil(): void
    {
        Queue::fake();
        [$perfil, $solicitante, $actorServicio, $uoId] = $this->preparar();

        $ejecucion = app(SolicitudExportacionAnaliticaService::class)->solicitar(
            $perfil,
            $solicitante,
            $actorServicio,
            'uo',
            [$uoId],
            null,
            null,
        );

        Queue::assertPushed(IniciarEjecucionExportacionAnalitica::class, fn (IniciarEjecucionExportacionAnalitica $job): bool => $job->ejecucionId === $ejecucion->getKey());
        $this->assertSame(EstadoEjecucionExportacion::Pendiente, $ejecucion->estado);
        $solicitante->revokePermissionTo('exportacion.solicitar');

        $iniciada = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());
        $this->assertSame(EstadoEjecucionExportacion::Cancelada, $iniciada->estado);
        $this->assertSame('autorizacion_no_vigente', $iniciada->codigo_resultado);
    }

    public function test_rechaza_un_ambito_mas_amplio_que_el_perfil_antes_de_crear_ejecucion(): void
    {
        [$perfil, $solicitante, $actorServicio, $uoId] = $this->preparar();

        try {
            app(SolicitudExportacionAnaliticaService::class)->solicitar($perfil, $solicitante, $actorServicio, 'uo', [$uoId, $uoId + 1], null, null);
            $this->fail('No debe aceptar UO fuera del perfil.');
        } catch (ValidationException) {
            $this->assertSame(0, EjecucionExportacionAnalitica::query()->count());
        }
    }

    public function test_worker_inicia_solo_con_perfil_y_actores_vigentes(): void
    {
        Queue::fake();
        [$perfil, $solicitante, $actorServicio, $uoId] = $this->preparar();
        $ejecucion = app(SolicitudExportacionAnaliticaService::class)->solicitar($perfil, $solicitante, $actorServicio, 'uo', [$uoId], null, null);

        $iniciada = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());

        $this->assertSame(EstadoEjecucionExportacion::Preparada, $iniciada->estado);
        $this->assertNotNull($iniciada->corte);
        $this->assertSame(1, $iniciada->intentos);
        $this->assertNotNull($iniciada->resultado_objeto);
        $this->assertNotNull($iniciada->resultado_expira_en);
        $objeto = app(AlmacenDocumentos::class)->leer($iniciada->resultado_objeto);
        $this->assertStringNotContainsString('mes', $objeto);
        $this->assertStringNotContainsString('2026-01', $objeto);
        $this->assertSame(hash('sha256', $objeto), $iniciada->resultado_sha256);

        $repetida = app(SolicitudExportacionAnaliticaService::class)->iniciar($iniciada->getKey());
        $this->assertSame($iniciada->resultado_objeto, $repetida->resultado_objeto);
        $this->assertSame(1, $repetida->intentos);
        $this->assertCount(1, Storage::disk('documentos')->allFiles());
    }

    public function test_worker_falla_cerrado_y_no_custodia_si_falta_identidad_canonica(): void
    {
        [$perfil, $solicitante, $actorServicio, $uoId] = $this->preparar();
        $definicion = new DefinicionConjuntoAnalitico('citas', 1, 'cita', 'fecha', ['cita_id'], [], [
            ['codigo' => 'mes', 'tipo' => 'M', 'nulable' => false, 'clasificacion' => 'O', 'exportable' => true, 'variantes' => ['mensual']],
        ]);
        $proveedor = new class($definicion) implements ProveedorConjuntoAnalitico
        {
            public function __construct(private readonly DefinicionConjuntoAnalitico $definicion) {}

            public function definicion(): DefinicionConjuntoAnalitico
            {
                return $this->definicion;
            }

            public function leer(ContextoLecturaAnalitica $contexto): iterable
            {
                return [new RegistroOrigenAnalitico(['mes' => '2026-01'], null)];
            }
        };
        $this->app->instance(CatalogoConjuntosAnaliticos::class, new CatalogoConjuntosAnaliticos([$proveedor]));
        $ejecucion = app(SolicitudExportacionAnaliticaService::class)->solicitar($perfil, $solicitante, $actorServicio, 'uo', [$uoId], null, null);

        $fallida = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());

        $this->assertSame(EstadoEjecucionExportacion::Fallida, $fallida->estado);
        $this->assertSame('preparacion_rechazada', $fallida->codigo_resultado);
        $this->assertNull($fallida->resultado_objeto);
        $this->assertSame([], Storage::disk('documentos')->allFiles());
    }

    public function test_cancela_y_retira_resultado_si_se_revoca_el_permiso_durante_la_lectura(): void
    {
        [$perfil, $solicitante, $actorServicio, $uoId] = $this->preparar();
        $definicion = new DefinicionConjuntoAnalitico('citas', 1, 'cita', 'fecha', ['cita_id'], [], [
            ['codigo' => 'mes', 'tipo' => 'M', 'nulable' => false, 'clasificacion' => 'O', 'exportable' => true, 'variantes' => ['mensual']],
        ]);
        $proveedor = new class($definicion, $solicitante) implements ProveedorConjuntoAnalitico
        {
            public function __construct(
                private readonly DefinicionConjuntoAnalitico $definicion,
                private readonly User $solicitante,
            ) {}

            public function definicion(): DefinicionConjuntoAnalitico
            {
                return $this->definicion;
            }

            public function leer(ContextoLecturaAnalitica $contexto): iterable
            {
                $this->solicitante->revokePermissionTo('exportacion.solicitar');

                return [
                    new RegistroOrigenAnalitico(['mes' => '2026-01'], 41),
                    new RegistroOrigenAnalitico(['mes' => '2026-01'], 42),
                ];
            }
        };
        $this->app->instance(CatalogoConjuntosAnaliticos::class, new CatalogoConjuntosAnaliticos([$proveedor]));
        $ejecucion = app(SolicitudExportacionAnaliticaService::class)->solicitar($perfil, $solicitante, $actorServicio, 'uo', [$uoId], null, null);

        $cancelada = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());

        $this->assertSame(EstadoEjecucionExportacion::Cancelada, $cancelada->estado);
        $this->assertSame('autorizacion_no_vigente', $cancelada->codigo_resultado);
        $this->assertNull($cancelada->resultado_objeto);
        $this->assertSame([], Storage::disk('documentos')->allFiles());
    }

    public function test_purga_el_resultado_cifrado_al_vencer_el_ttl_y_conserva_el_historial(): void
    {
        [$perfil, $solicitante, $actorServicio, $uoId] = $this->preparar();
        $ejecucion = app(SolicitudExportacionAnaliticaService::class)->solicitar($perfil, $solicitante, $actorServicio, 'uo', [$uoId], null, null);
        $preparada = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());
        $objeto = $preparada->resultado_objeto;
        $preparada->forceFill(['resultado_expira_en' => now()->subSecond()])->save();

        $purgados = app(CustodiaResultadoExportacionAnalitica::class)->purgarVencidos();
        $actualizada = $preparada->fresh();

        $this->assertSame(1, $purgados);
        $this->assertSame(EstadoEjecucionExportacion::Caducada, $actualizada->estado);
        $this->assertSame('resultado_caducado', $actualizada->codigo_resultado);
        $this->assertNull($actualizada->resultado_objeto);
        $this->assertNotNull($actualizada->resultado_purgado_en);
        $this->assertFalse(app(AlmacenDocumentos::class)->existe($objeto));
    }

    public function test_prepara_proyeccion_positiva_y_evalua_k_antes_de_devolver_el_conjunto(): void
    {
        [$perfil, $solicitante, $actorServicio, $uoId] = $this->preparar();
        $version = $perfil->versionActual();
        $definicion = new DefinicionConjuntoAnalitico('citas', 1, 'cita', 'fecha', ['cita_id'], [], [
            ['codigo' => 'mes', 'tipo' => 'M', 'nulable' => false, 'clasificacion' => 'O', 'exportable' => true, 'variantes' => ['mensual']],
        ]);
        $proveedor = new class($definicion) implements ProveedorConjuntoAnalitico
        {
            public function __construct(private readonly DefinicionConjuntoAnalitico $definicion) {}

            public function definicion(): DefinicionConjuntoAnalitico
            {
                return $this->definicion;
            }

            public function leer(ContextoLecturaAnalitica $contexto): iterable
            {
                return [
                    new RegistroOrigenAnalitico(['mes' => '2026-01', 'nombre' => 'Dato privado'], 41),
                    new RegistroOrigenAnalitico(['mes' => '2026-01', 'nombre' => 'Otro dato privado'], 42),
                ];
            }
        };
        $contexto = new ContextoLecturaAnalitica(
            $solicitante,
            $actorServicio,
            $version,
            'uo',
            [$uoId],
            null,
            null,
            now()->toDateTimeImmutable(),
            100,
            ['adultos'],
            ['mes'],
            ['mes'],
        );

        $preparados = (new PreparadorConjuntosAnaliticos(
            new CatalogoConjuntosAnaliticos([$proveedor]),
            app(AnonimizadorService::class),
            app(ValidadorKAnonimato::class),
        ))->preparar($version, $contexto);

        $this->assertCount(1, $preparados);
        $this->assertSame(['mes'], array_column($preparados[0]->esquema, 'codigo'));
        $this->assertSame([['mes' => '2026-01'], ['mes' => '2026-01']], $preparados[0]->filas);
    }

    /** @return array{PerfilExportacion, User, User, int} */
    private function preparar(): array
    {
        Storage::fake('documentos');
        config(['documentos.clave_maestra' => 'base64:'.base64_encode(random_bytes(32))]);
        $uo = UnidadOrganizativa::factory()->create();
        PerfilAnonimizacion::query()->create([
            'nombre' => 'perfil_prueba', 'nivel' => 2, 'version' => 1, 'estado' => 'activo',
            'es_sistema' => false,
            'campos' => [
                ['campo' => 'id', 'tecnica' => 'seudonimizar'],
                ['campo' => 'mes', 'tecnica' => 'mantener'],
            ],
            'k_valor' => null,
        ]);
        $definicion = new DefinicionConjuntoAnalitico('citas', 1, 'cita', 'fecha', ['cita_id'], [], [
            ['codigo' => 'mes', 'tipo' => 'M', 'nulable' => false, 'clasificacion' => 'O', 'exportable' => true, 'variantes' => ['mensual']],
        ]);
        $proveedor = new class($definicion) implements ProveedorConjuntoAnalitico
        {
            public function __construct(private readonly DefinicionConjuntoAnalitico $definicion) {}

            public function definicion(): DefinicionConjuntoAnalitico
            {
                return $this->definicion;
            }

            public function leer(ContextoLecturaAnalitica $contexto): iterable
            {
                return [
                    new RegistroOrigenAnalitico(['mes' => '2026-01', 'nombre' => 'Dato privado'], 41),
                    new RegistroOrigenAnalitico(['mes' => '2026-01', 'nombre' => 'Otro dato privado'], 42),
                ];
            }
        };
        $this->app->instance(CatalogoConjuntosAnaliticos::class, new CatalogoConjuntosAnaliticos([$proveedor]));
        $validador = new ValidadorConfiguracionPerfilExportacion(new CatalogoConjuntosAnaliticos([$proveedor]), ['falso']);
        $perfiles = new PerfilExportacionService($validador, app(AuditService::class));
        $solicitante = User::factory()->create();
        $autorizador = User::factory()->create();
        $actorServicio = User::factory()->create();
        DB::table('usuario_uo')->insert([
            'usuario_id' => $solicitante->getKey(),
            'unidad_organizativa_id' => $uo->getKey(),
            'tipo_vinculo' => 'principal',
            'fecha_inicio' => today(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $solicitante->givePermissionTo(Permission::findOrCreate('exportacion.perfil_configurar'));
        $solicitante->givePermissionTo(Permission::findOrCreate('exportacion.solicitar'));
        $autorizador->givePermissionTo(Permission::findOrCreate('exportacion.perfil_autorizar'));
        $actorServicio->givePermissionTo(Permission::findOrCreate('exportacion.ejecutar'));
        $perfil = $perfiles->crearBorrador('perfil-prueba', $this->configuracion($uo->getKey()), $solicitante);
        $perfil = $perfiles->solicitarAutorizacion($perfil, $solicitante);
        $perfil = $perfiles->autorizar($perfil, 'autorizacion-prueba', $autorizador);

        return [$perfil, $solicitante, $actorServicio, $uo->getKey()];
    }

    /** @return array<string, mixed> */
    private function configuracion(int $uoId): array
    {
        return [
            'finalidad' => 'Prueba ficticia',
            'destinatario' => 'Destinatario de prueba',
            'conjuntos' => ['citas'],
            'campos' => ['citas' => [['codigo' => 'mes', 'variante' => 'mensual']]],
            'ambito' => ['tipo' => 'uo', 'ids' => [$uoId]],
            'temporalidad' => ['periodo' => 'mes'],
            'territorios' => ['niveles' => ['uo']],
            'proteccion_reforzada' => ['regla' => 'cohorte'],
            'vinculacion' => ['dominio' => 'prueba', 'version_clave' => 1],
            'evaluacion' => ['poblacion' => ['adultos'], 'cuasi_identificadores' => ['mes'], 'escalones' => [], 'uniones' => [], 'k' => 2],
            'destinos' => ['falso'],
            'limites' => ['retencion_dias' => 1, 'filas_maximas' => 100],
            'perfil_anonimizacion_id' => PerfilAnonimizacion::query()->value('id'),
            'perfil_anonimizacion_version' => PerfilAnonimizacion::query()->value('version'),
            'caducidad_segundos' => 60,
        ];
    }
}
