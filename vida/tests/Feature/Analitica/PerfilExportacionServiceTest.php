<?php

namespace Tests\Feature\Analitica;

use App\Contracts\Analitica\ProveedorConjuntoAnalitico;
use App\Enums\Analitica\EstadoPerfilExportacion;
use App\Exceptions\Anonimizacion\PerfilExportacionConfiguracionInvalidaException;
use App\Models\Api\PerfilAnonimizacion;
use App\Models\User;
use App\Services\Analitica\CatalogoConjuntosAnaliticos;
use App\Services\Analitica\ContextoLecturaAnalitica;
use App\Services\Analitica\DefinicionConjuntoAnalitico;
use App\Services\Analitica\PerfilExportacionService;
use App\Services\Analitica\ValidadorConfiguracionPerfilExportacion;
use App\Services\AuditService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PerfilExportacionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_configuracion_versionada_requiere_autorizador_distinto_y_cualquier_cambio_pierde_activacion(): void
    {
        $configurador = User::factory()->create();
        $autorizador = User::factory()->create();
        $configurador->givePermissionTo(Permission::findOrCreate('exportacion.perfil_configurar'));
        $autorizador->givePermissionTo(Permission::findOrCreate('exportacion.perfil_autorizar'));
        $servicio = $this->servicio();

        $perfil = $servicio->crearBorrador('prueba', $this->configuracion(), $configurador);
        $perfil = $servicio->solicitarAutorizacion($perfil, $configurador);
        try {
            $servicio->autorizar($perfil, 'referencia', $configurador);
            $this->fail('El configurador no puede autorizar su propia versión.');
        } catch (AuthorizationException) {
            $this->assertSame(EstadoPerfilExportacion::PendienteAutorizacion, $perfil->fresh()->estado);
        }

        $perfil = $servicio->autorizar($perfil, 'acta-001', $autorizador);
        $this->assertSame(EstadoPerfilExportacion::Activo, $perfil->estado);
        $this->assertSame(1, $perfil->version_actual);
        $this->assertSame(1, $perfil->versionActual()->autorizacion()->count());

        $configuracion = $this->configuracion();
        $configuracion['finalidad'] = 'Finalidad revisada';
        $perfil = $servicio->configurar($perfil, $configuracion, $configurador);
        $this->assertSame(EstadoPerfilExportacion::PendienteAutorizacion, $perfil->estado);
        $this->assertSame(2, $perfil->version_actual);
        $this->assertNull($perfil->versionActual()->autorizacion);
        $this->assertSame('Finalidad inicial', $perfil->versionesExportacion()->where('numero_version', 1)->first()->configuracion['finalidad']);
    }

    public function test_configuracion_no_admite_uniones_que_el_evaluador_no_implementa(): void
    {
        $configurador = User::factory()->create();
        $configurador->givePermissionTo(Permission::findOrCreate('exportacion.perfil_configurar'));
        $servicio = $this->servicio();
        $configuracion = $this->configuracion();
        $configuracion['evaluacion']['uniones'] = ['citas-con-personas'];
        $perfil = $servicio->crearBorrador('sin-uniones', $configuracion, $configurador);

        $this->expectException(PerfilExportacionConfiguracionInvalidaException::class);
        $servicio->solicitarAutorizacion($perfil, $configurador);
    }

    public function test_configuracion_multiconjunto_valida_cada_proyeccion_y_rechaza_conjuntos_repetidos(): void
    {
        $configurador = User::factory()->create();
        $configurador->givePermissionTo(Permission::findOrCreate('exportacion.perfil_configurar'));
        $servicio = $this->servicio();
        $configuracion = $this->configuracion();
        $configuracion['conjuntos'] = ['citas', 'atenciones'];
        $configuracion['campos']['atenciones'] = [['codigo' => 'mes', 'variante' => 'mensual']];

        $perfil = $servicio->crearBorrador('multiconjunto', $configuracion, $configurador);
        $this->assertSame(['citas', 'atenciones'], $perfil->versionActual()->configuracion['conjuntos']);

        $configuracion['conjuntos'] = ['citas', 'citas'];
        $this->expectException(PerfilExportacionConfiguracionInvalidaException::class);
        $perfilRepetido = $servicio->crearBorrador('conjunto-repetido', $configuracion, $configurador);
        $servicio->solicitarAutorizacion($perfilRepetido, $configurador);
    }

    public function test_perfil_suspendido_no_se_puede_autorizar_y_no_se_pueden_borrar_versiones(): void
    {
        $configurador = User::factory()->create();
        $autorizador = User::factory()->create();
        $suspendedor = User::factory()->create();
        $configurador->givePermissionTo(Permission::findOrCreate('exportacion.perfil_configurar'));
        $autorizador->givePermissionTo(Permission::findOrCreate('exportacion.perfil_autorizar'));
        $suspendedor->givePermissionTo(Permission::findOrCreate('exportacion.perfil_suspender'));
        $servicio = $this->servicio();

        $perfil = $servicio->crearBorrador('suspendido', $this->configuracion(), $configurador);
        $perfil = $servicio->solicitarAutorizacion($perfil, $configurador);
        $perfil = $servicio->suspender($perfil, $suspendedor);
        $this->assertSame(EstadoPerfilExportacion::Suspendido, $perfil->estado);
        $this->expectException(\LogicException::class);
        $perfil->versionActual()->delete();
    }

    private function servicio(): PerfilExportacionService
    {
        PerfilAnonimizacion::query()->create([
            'nombre' => 'perfil_prueba', 'nivel' => 2, 'version' => 1, 'estado' => 'activo',
            'es_sistema' => false, 'campos' => [['campo' => 'mes', 'tecnica' => 'mantener']], 'k_valor' => null,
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
                return [];
            }
        };
        $definicionAtenciones = new DefinicionConjuntoAnalitico('atenciones', 1, 'atencion', 'fecha', ['atencion_id'], [], [
            ['codigo' => 'mes', 'tipo' => 'M', 'nulable' => false, 'clasificacion' => 'O', 'exportable' => true, 'variantes' => ['mensual']],
        ]);
        $proveedorAtenciones = new class($definicionAtenciones) implements ProveedorConjuntoAnalitico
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
        $catalogo = new CatalogoConjuntosAnaliticos([$proveedor, $proveedorAtenciones]);

        return new PerfilExportacionService(new ValidadorConfiguracionPerfilExportacion($catalogo, ['falso']), app(AuditService::class));
    }

    /** @return array<string, mixed> */
    private function configuracion(): array
    {
        return [
            'finalidad' => 'Finalidad inicial',
            'destinatario' => 'Equipo ficticio',
            'conjuntos' => ['citas'],
            'campos' => ['citas' => [['codigo' => 'mes', 'variante' => 'mensual']]],
            'ambito' => ['tipo' => 'uo', 'ids' => [1]],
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
