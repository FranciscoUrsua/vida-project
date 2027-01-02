<?php

namespace Tests\Feature\Analitica;

use App\Contracts\Analitica\ProveedorConjuntoAnalitico;
use App\Enums\Analitica\EstadoEjecucionExportacion;
use App\Exceptions\Analitica\FalloTransitorioPreparacionAnalitica;
use App\Exceptions\Anonimizacion\KAnonimatoValidacionException;
use App\Jobs\Analitica\IniciarEjecucionExportacionAnalitica;
use App\Models\Analitica\EjecucionExportacionAnalitica;
use App\Models\Analitica\PerfilExportacion;
use App\Models\Analitica\PerfilExportacionVersion;
use App\Models\Api\PerfilAnonimizacion;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Services\Analitica\CatalogoConjuntosAnaliticos;
use App\Services\Analitica\ContextoLecturaAnalitica;
use App\Services\Analitica\CustodiaResultadoExportacionAnalitica;
use App\Services\Analitica\DefinicionConjuntoAnalitico;
use App\Services\Analitica\PerfilExportacionService;
use App\Services\Analitica\PreparadorConjuntosAnaliticos;
use App\Services\Analitica\ReconciliadorPreparacionesAnaliticas;
use App\Services\Analitica\RegistroOrigenAnalitico;
use App\Services\Analitica\SolicitudExportacionAnaliticaService;
use App\Services\Analitica\ValidadorConfiguracionPerfilExportacion;
use App\Services\Api\AnonimizadorService;
use App\Services\Api\ValidadorKAnonimato;
use App\Services\AuditService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Documentos\Contracts\AlmacenDocumentos;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SolicitudExportacionAnaliticaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_reintenta_fallos_transitorios_hasta_el_limite_con_esperas_crecientes(): void
    {
        Queue::fake();
        [$perfil, $solicitante, $actorServicio, $uoId] = $this->preparar();
        $this->registrarProveedor(fn () => throw new FalloTransitorioPreparacionAnalitica('Reintento'));
        $ejecucion = app(SolicitudExportacionAnaliticaService::class)->solicitar($perfil, $solicitante, $actorServicio, 'uo', [$uoId], null, null);
        Queue::fake();

        $primerIntento = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());
        $this->assertSame(EstadoEjecucionExportacion::Pendiente, $primerIntento->estado);
        $this->assertSame('reintento_programado', $primerIntento->codigo_resultado);
        Queue::assertPushed(IniciarEjecucionExportacionAnalitica::class, fn (IniciarEjecucionExportacionAnalitica $job): bool => $job->ejecucionId === $ejecucion->getKey());
        $this->assertEqualsWithDelta(30, abs(Queue::pushed(IniciarEjecucionExportacionAnalitica::class)->first()->delay->diffInSeconds(now())), 1);

        Queue::fake();
        $segundoIntento = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());
        $this->assertSame(EstadoEjecucionExportacion::Pendiente, $segundoIntento->estado);
        $this->assertSame('reintento_programado', $segundoIntento->codigo_resultado);
        Queue::assertPushed(IniciarEjecucionExportacionAnalitica::class, fn (IniciarEjecucionExportacionAnalitica $job): bool => $job->ejecucionId === $ejecucion->getKey());
        $this->assertEqualsWithDelta(120, abs(Queue::pushed(IniciarEjecucionExportacionAnalitica::class)->first()->delay->diffInSeconds(now())), 1);

        Queue::fake();
        $tercerIntento = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());
        $this->assertSame(EstadoEjecucionExportacion::Fallida, $tercerIntento->estado);
        $this->assertSame('fallo_tecnico', $tercerIntento->codigo_resultado);
        $this->assertSame(3, $tercerIntento->intentos);
        Queue::assertNothingPushed();
        $repetida = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());
        $this->assertSame(EstadoEjecucionExportacion::Fallida, $repetida->estado);
        $this->assertSame(3, $repetida->intentos);
    }

    public function test_reintento_conserva_el_corte_y_custodia_un_solo_objeto(): void
    {
        Queue::fake();
        [$perfil, $solicitante, $actorServicio, $uoId] = $this->preparar();
        $cortes = [];
        $llamadas = 0;
        $this->registrarProveedor(function (ContextoLecturaAnalitica $contexto) use (&$cortes, &$llamadas): array {
            $cortes[] = $contexto->corte;
            if ($llamadas++ === 0) {
                throw new FalloTransitorioPreparacionAnalitica('Reintento');
            }

            return [new RegistroOrigenAnalitico(['mes' => '2026-01'], 41), new RegistroOrigenAnalitico(['mes' => '2026-01'], 42)];
        });
        $ejecucion = app(SolicitudExportacionAnaliticaService::class)->solicitar($perfil, $solicitante, $actorServicio, 'uo', [$uoId], null, null);
        Queue::fake();
        $pendiente = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());
        $corteInicial = $pendiente->corte;
        Queue::fake();
        $preparada = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());

        $this->assertSame(EstadoEjecucionExportacion::Preparada, $preparada->estado);
        $this->assertSame(2, $preparada->intentos);
        $this->assertEquals($corteInicial, $cortes[0]);
        $this->assertEquals($corteInicial, $cortes[1]);
        $this->assertEquals($corteInicial, $preparada->corte);
        $this->assertCount(1, Storage::disk('documentos')->allFiles());
        $this->assertStringEndsWith($preparada->resultado_objeto, Storage::disk('documentos')->allFiles()[0]);
    }

    public function test_no_reintenta_validacion_autorizacion_ni_fallo_tecnico_no_transitorio(): void
    {
        foreach ([
            [fn () => throw $this->validacionConCausaTransitoria(), EstadoEjecucionExportacion::Fallida, 'preparacion_rechazada'],
            [fn () => throw new AuthorizationException('Revocado'), EstadoEjecucionExportacion::Cancelada, 'autorizacion_no_vigente'],
            [fn () => throw new RuntimeException('Fallo'), EstadoEjecucionExportacion::Fallida, 'fallo_tecnico'],
        ] as [$lector, $estado, $codigo]) {
            Queue::fake();
            [$perfil, $solicitante, $actorServicio, $uoId] = $this->preparar();
            $this->registrarProveedor($lector);
            $ejecucion = app(SolicitudExportacionAnaliticaService::class)->solicitar($perfil, $solicitante, $actorServicio, 'uo', [$uoId], null, null);
            Queue::fake();

            $resultado = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());

            $this->assertSame($estado, $resultado->estado);
            $this->assertSame($codigo, $resultado->codigo_resultado);
            Queue::assertNothingPushed();
        }
    }

    public function test_reconoce_fallo_transitorio_en_la_cadena_de_causas(): void
    {
        Queue::fake();
        [$perfil, $solicitante, $actorServicio, $uoId] = $this->preparar();
        $this->registrarProveedor(fn () => throw new RuntimeException('Envoltorio', 0, new FalloTransitorioPreparacionAnalitica('Temporal')));
        $ejecucion = app(SolicitudExportacionAnaliticaService::class)->solicitar($perfil, $solicitante, $actorServicio, 'uo', [$uoId], null, null);
        Queue::fake();

        $resultado = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());

        $this->assertSame(EstadoEjecucionExportacion::Pendiente, $resultado->estado);
        $this->assertSame('reintento_programado', $resultado->codigo_resultado);
        Queue::assertPushed(IniciarEjecucionExportacionAnalitica::class);
    }

    public function test_audita_cada_intento_reintento_y_resultado_final(): void
    {
        Queue::fake();
        [$perfil, $solicitante, $actorServicio, $uoId] = $this->preparar();
        $this->registrarProveedor(fn () => throw new FalloTransitorioPreparacionAnalitica('Reintento'));
        $ejecucion = app(SolicitudExportacionAnaliticaService::class)->solicitar($perfil, $solicitante, $actorServicio, 'uo', [$uoId], null, null);
        Queue::fake();
        app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());
        Queue::fake();
        app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());
        Queue::fake();
        app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());

        $contextos = DB::table('audits')->where('auditable_type', $ejecucion->getMorphClass())->where('auditable_id', $ejecucion->getKey())->pluck('contexto')->map(fn ($valor): array => json_decode($valor, true))->all();
        $inicios = collect($contextos)->where('evento', 'exportacion_preparacion_iniciada')->pluck('intento')->sort()->values()->all();
        $this->assertSame([1, 2, 3], $inicios);
        $this->assertCount(2, collect($contextos)->where('evento', 'exportacion_reintento_programado'));
        $this->assertCount(1, collect($contextos)->where('evento', 'exportacion_preparacion_fallida'));
    }

    public function test_perfil_tecnico_vigente_se_revalida_en_solicitud_inicio_y_preparacion(): void
    {
        Queue::fake();
        [$perfil, $solicitante, $actorServicio, $uoId] = $this->preparar();
        $version = $perfil->versionActual();
        $tecnico = PerfilAnonimizacion::query()->findOrFail($version->configuracion['perfil_anonimizacion_id']);

        foreach (['inactivo', 'activo'] as $estadoTecnico) {
            if ($estadoTecnico === 'activo') {
                $tecnico->forceFill(['estado' => 'activo'])->save();
            }
            $ejecucion = app(SolicitudExportacionAnaliticaService::class)->solicitar($perfil, $solicitante, $actorServicio, 'uo', [$uoId], null, null);
            if ($estadoTecnico === 'inactivo') {
                $tecnico->forceFill(['estado' => 'inactivo'])->save();
            } else {
                $tecnico->forceFill(['version' => 2])->save();
            }
            $cantidadAntes = EjecucionExportacionAnalitica::query()->count();

            try {
                app(SolicitudExportacionAnaliticaService::class)->solicitar($perfil, $solicitante, $actorServicio, 'uo', [$uoId], null, null);
                $this->fail('La solicitud no debe aceptar un perfil técnico fuera de vigencia.');
            } catch (ValidationException) {
                $this->assertSame($cantidadAntes, EjecucionExportacionAnalitica::query()->count());
            }

            $cancelada = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());
            $this->assertSame(EstadoEjecucionExportacion::Cancelada, $cancelada->estado);
            $this->assertSame('autorizacion_no_vigente', $cancelada->codigo_resultado);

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
            try {
                app(PreparadorConjuntosAnaliticos::class)->preparar($version, $contexto);
                $this->fail('La preparación no debe aceptar un perfil técnico fuera de vigencia.');
            } catch (ValidationException) {
            }
        }
    }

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

    public function test_solicitante_cancela_ejecucion_pendiente_y_conserva_historial(): void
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

        $cancelada = app(SolicitudExportacionAnaliticaService::class)->cancelar($ejecucion->getKey(), $solicitante);

        $this->assertSame(EstadoEjecucionExportacion::Cancelada, $cancelada->estado);
        $this->assertSame('cancelada_por_solicitante', $cancelada->codigo_resultado);
        $this->assertNotNull($cancelada->finalizada_en);
        $this->assertSame($ejecucion->getKey(), $cancelada->getKey());
        $this->assertSame(1, EjecucionExportacionAnalitica::query()->count());
        $this->assertSame(1, DB::table('audits')
            ->where('auditable_type', $cancelada->getMorphClass())
            ->where('auditable_id', $cancelada->getKey())
            ->where('contexto', 'like', '%exportacion_cancelada_por_solicitante%')
            ->count());
        $this->assertSame(EstadoEjecucionExportacion::Cancelada, app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey())->estado);
    }

    public function test_solo_el_solicitante_puede_cancelar_y_estado_terminal_no_admite_cancelacion(): void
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

        try {
            app(SolicitudExportacionAnaliticaService::class)->cancelar($ejecucion->getKey(), $actorServicio);
            $this->fail('El actor de servicio no puede cancelar una solicitud ajena.');
        } catch (AuthorizationException) {
            $this->assertSame(EstadoEjecucionExportacion::Pendiente, $ejecucion->fresh()->estado);
        }

        app(SolicitudExportacionAnaliticaService::class)->cancelar($ejecucion->getKey(), $solicitante);
        try {
            app(SolicitudExportacionAnaliticaService::class)->cancelar($ejecucion->getKey(), $solicitante);
            $this->fail('Una ejecución cancelada no admite otra cancelación.');
        } catch (AuthorizationException) {
            $this->assertSame(EstadoEjecucionExportacion::Cancelada, $ejecucion->fresh()->estado);
        }
    }

    public function test_solicitante_cancela_preparacion_en_curso_y_el_worker_no_custodia_resultado(): void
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
        $this->registrarProveedor(function () use ($ejecucion, $solicitante): array {
            app(SolicitudExportacionAnaliticaService::class)->cancelar($ejecucion->getKey(), $solicitante);

            return [
                new RegistroOrigenAnalitico(['mes' => '2026-01'], 41),
                new RegistroOrigenAnalitico(['mes' => '2026-01'], 42),
            ];
        });

        $resultado = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());

        $this->assertSame(EstadoEjecucionExportacion::Cancelada, $resultado->estado);
        $this->assertNull($resultado->resultado_objeto);
        $this->assertSame([], Storage::disk('documentos')->allFiles());
    }

    public function test_solicitante_cancela_preparada_y_se_retira_el_resultado_cifrado(): void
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
        $preparada = app(SolicitudExportacionAnaliticaService::class)->iniciar($ejecucion->getKey());
        $objeto = $preparada->resultado_objeto;
        $this->assertNotNull($objeto);
        $this->assertTrue(app(AlmacenDocumentos::class)->existe($objeto));

        $cancelada = app(SolicitudExportacionAnaliticaService::class)->cancelar($ejecucion->getKey(), $solicitante);

        $this->assertSame(EstadoEjecucionExportacion::Cancelada, $cancelada->estado);
        $this->assertNull($cancelada->resultado_objeto);
        $this->assertNull($cancelada->resultado_clave_cifrada);
        $this->assertFalse(app(AlmacenDocumentos::class)->existe($objeto));
        $this->assertSame(1, EjecucionExportacionAnalitica::query()->count());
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

    public function test_prepara_y_evalua_k_de_cada_conjunto_por_separado(): void
    {
        [$perfil, $solicitante, $actorServicio] = $this->preparar();
        [$version, $catalogo, $contexto] = $this->prepararMulticonjunto(
            $perfil,
            $solicitante,
            $actorServicio,
            [
                new RegistroOrigenAnalitico(['mes' => '2026-01'], 51),
                new RegistroOrigenAnalitico(['mes' => '2026-01'], 52),
            ],
        );

        $preparados = (new PreparadorConjuntosAnaliticos(
            $catalogo,
            app(AnonimizadorService::class),
            app(ValidadorKAnonimato::class),
        ))->preparar($version, $contexto);

        $this->assertSame(['citas', 'atenciones'], array_map(fn ($conjunto) => $conjunto->codigo, $preparados));
        $this->assertCount(2, $preparados[0]->filas);
        $this->assertCount(2, $preparados[1]->filas);
    }

    public function test_un_conjunto_que_no_alcanza_k_falla_aunque_el_otro_si_pase(): void
    {
        [$perfil, $solicitante, $actorServicio] = $this->preparar();
        [$version, $catalogo, $contexto] = $this->prepararMulticonjunto(
            $perfil,
            $solicitante,
            $actorServicio,
            [
                new RegistroOrigenAnalitico(['mes' => '2026-01'], 51),
                new RegistroOrigenAnalitico(['mes' => '2026-01'], 51),
            ],
        );

        $this->expectException(KAnonimatoValidacionException::class);
        (new PreparadorConjuntosAnaliticos(
            $catalogo,
            app(AnonimizadorService::class),
            app(ValidadorKAnonimato::class),
        ))->preparar($version, $contexto);
    }

    public function test_reconciliador_reencola_una_preparacion_interrumpida_y_retira_su_objeto(): void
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
        $objeto = (string) Str::uuid();
        app(AlmacenDocumentos::class)->guardar($objeto, 'contenido cifrado ficticio');
        $ejecucion->forceFill([
            'estado' => EstadoEjecucionExportacion::Preparacion,
            'iniciada_en' => now()->subMinutes(31),
            'intentos' => 1,
            'resultado_objeto' => $objeto,
        ])->save();

        $resultado = app(ReconciliadorPreparacionesAnaliticas::class)->reconciliar();

        $this->assertSame(['reencoladas' => 1, 'fallidas' => 0, 'objetos_limpiados' => 1], $resultado);
        $this->assertSame(EstadoEjecucionExportacion::Pendiente, $ejecucion->fresh()->estado);
        $this->assertSame(1, $ejecucion->fresh()->recuperaciones_interrupcion);
        $this->assertNull($ejecucion->fresh()->resultado_objeto);
        $this->assertFalse(app(AlmacenDocumentos::class)->existe($objeto));
        Queue::assertPushed(IniciarEjecucionExportacionAnalitica::class, fn (IniciarEjecucionExportacionAnalitica $job): bool => $job->ejecucionId === $ejecucion->getKey());
    }

    public function test_segunda_interrupcion_falla_y_no_vuelve_a_encolar(): void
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
        $ejecucion->forceFill([
            'estado' => EstadoEjecucionExportacion::Preparacion,
            'iniciada_en' => now()->subMinutes(31),
            'intentos' => 2,
            'recuperaciones_interrupcion' => 1,
        ])->save();

        $trabajosAntes = Queue::pushed(IniciarEjecucionExportacionAnalitica::class)->count();
        $resultado = app(ReconciliadorPreparacionesAnaliticas::class)->reconciliar();

        $this->assertSame(['reencoladas' => 0, 'fallidas' => 1, 'objetos_limpiados' => 0], $resultado);
        $this->assertSame(EstadoEjecucionExportacion::Fallida, $ejecucion->fresh()->estado);
        $this->assertSame('preparacion_interrumpida', $ejecucion->fresh()->codigo_resultado);
        $this->assertSame($trabajosAntes, Queue::pushed(IniciarEjecucionExportacionAnalitica::class)->count());
    }

    public function test_reconciliador_no_toca_preparaciones_dentro_del_limite(): void
    {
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
        $ejecucion->forceFill([
            'estado' => EstadoEjecucionExportacion::Preparacion,
            'iniciada_en' => now()->subMinutes(29),
        ])->save();

        $resultado = app(ReconciliadorPreparacionesAnaliticas::class)->reconciliar();

        $this->assertSame(['reencoladas' => 0, 'fallidas' => 0, 'objetos_limpiados' => 0], $resultado);
        $this->assertSame(EstadoEjecucionExportacion::Preparacion, $ejecucion->fresh()->estado);
    }

    /** @return array{PerfilExportacion, User, User, int} */
    private function preparar(): array
    {
        Storage::fake('documentos');
        config(['documentos.clave_maestra' => 'base64:'.base64_encode(random_bytes(32))]);
        $uo = UnidadOrganizativa::factory()->create();
        PerfilAnonimizacion::query()->create([
            'nombre' => 'perfil_prueba_'.Str::uuid(), 'nivel' => 2, 'version' => 1, 'estado' => 'activo',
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
        $perfil = $perfiles->crearBorrador('perfil-prueba-'.Str::uuid(), $this->configuracion($uo->getKey()), $solicitante);
        $perfil = $perfiles->solicitarAutorizacion($perfil, $solicitante);
        $perfil = $perfiles->autorizar($perfil, 'autorizacion-prueba', $autorizador);

        return [$perfil, $solicitante, $actorServicio, $uo->getKey()];
    }

    private function registrarProveedor(callable $leer): void
    {
        $definicion = new DefinicionConjuntoAnalitico('citas', 1, 'cita', 'fecha', ['cita_id'], [], [
            ['codigo' => 'mes', 'tipo' => 'M', 'nulable' => false, 'clasificacion' => 'O', 'exportable' => true, 'variantes' => ['mensual']],
        ]);
        $proveedor = new class($definicion, $leer) implements ProveedorConjuntoAnalitico
        {
            public function __construct(
                private readonly DefinicionConjuntoAnalitico $definicion,
                private readonly \Closure $lector,
            ) {}

            public function definicion(): DefinicionConjuntoAnalitico
            {
                return $this->definicion;
            }

            public function leer(ContextoLecturaAnalitica $contexto): iterable
            {
                return ($this->lector)($contexto);
            }
        };
        $this->app->instance(CatalogoConjuntosAnaliticos::class, new CatalogoConjuntosAnaliticos([$proveedor]));
    }

    /**
     * @param list<RegistroOrigenAnalitico> $registrosAtenciones
     *
     * @return array{PerfilExportacionVersion, CatalogoConjuntosAnaliticos, ContextoLecturaAnalitica}
     */
    private function prepararMulticonjunto(
        PerfilExportacion $perfil,
        User $solicitante,
        User $actorServicio,
        array $registrosAtenciones,
    ): array {
        $version = $perfil->versionActual();
        $configuracion = $version->configuracion;
        $configuracion['conjuntos'] = ['citas', 'atenciones'];
        $configuracion['campos']['atenciones'] = [['codigo' => 'mes', 'variante' => 'mensual']];
        $version->setAttribute('configuracion', $configuracion);

        $definicion = new DefinicionConjuntoAnalitico('atenciones', 1, 'atencion', 'fecha', ['atencion_id'], [], [
            ['codigo' => 'mes', 'tipo' => 'M', 'nulable' => false, 'clasificacion' => 'O', 'exportable' => true, 'variantes' => ['mensual']],
        ]);
        $proveedorAtenciones = new class($definicion, $registrosAtenciones) implements ProveedorConjuntoAnalitico
        {
            /** @param list<RegistroOrigenAnalitico> $registros */
            public function __construct(
                private readonly DefinicionConjuntoAnalitico $definicion,
                private readonly array $registros,
            ) {}

            public function definicion(): DefinicionConjuntoAnalitico
            {
                return $this->definicion;
            }

            public function leer(ContextoLecturaAnalitica $contexto): iterable
            {
                return $this->registros;
            }
        };
        $catalogoActual = app(CatalogoConjuntosAnaliticos::class);
        $catalogo = new CatalogoConjuntosAnaliticos([
            $catalogoActual->proveedor('citas'),
            $proveedorAtenciones,
        ]);
        $uoId = (int) DB::table('usuario_uo')->where('usuario_id', $solicitante->getKey())->value('unidad_organizativa_id');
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

        return [$version, $catalogo, $contexto];
    }

    private function validacionConCausaTransitoria(): ValidationException
    {
        $excepcion = ValidationException::withMessages(['perfil' => 'Inválido']);
        $causa = new FalloTransitorioPreparacionAnalitica('La validación no debe entrar en reintento.');
        (new \ReflectionProperty(\Exception::class, 'previous'))->setValue($excepcion, $causa);

        return $excepcion;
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
