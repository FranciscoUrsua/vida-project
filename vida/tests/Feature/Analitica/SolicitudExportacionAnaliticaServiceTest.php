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
use App\Services\Analitica\DefinicionConjuntoAnalitico;
use App\Services\Analitica\PerfilExportacionService;
use App\Services\Analitica\SolicitudExportacionAnaliticaService;
use App\Services\Analitica\ValidadorConfiguracionPerfilExportacion;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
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

        $this->assertSame(EstadoEjecucionExportacion::Preparacion, $iniciada->estado);
        $this->assertNotNull($iniciada->corte);
        $this->assertSame(1, $iniciada->intentos);
    }

    /** @return array{PerfilExportacion, User, User, int} */
    private function preparar(): array
    {
        $uo = UnidadOrganizativa::factory()->create();
        PerfilAnonimizacion::query()->create([
            'nombre' => 'perfil_prueba', 'nivel' => 2, 'version' => 1, 'estado' => 'activo',
            'es_sistema' => false, 'campos' => [], 'k_valor' => null,
        ]);
        $definicion = new DefinicionConjuntoAnalitico('citas', 1, 'cita', 'fecha', ['cita_id'], [], [
            ['codigo' => 'mes', 'tipo' => 'fecha', 'nulable' => false, 'clasificacion' => 'general', 'exportable' => true, 'variantes' => ['mensual']],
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
                return [];
            }
        };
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
            'limites' => ['retencion_dias' => 1],
            'perfil_anonimizacion_id' => PerfilAnonimizacion::query()->value('id'),
            'caducidad_segundos' => 60,
        ];
    }
}
