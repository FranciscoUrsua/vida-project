<?php

namespace Database\Seeders\Demo\Ciam;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\SoloFueraDeProduccion;
use Database\Seeders\Demo\CredencialesDemo;
use Database\Seeders\Demo\DemoRegistrador;
use Database\Seeders\Demo\FueraDeProduccion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\AsignacionCentro;
use Modules\Centro\Models\Centro;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Services\ProteccionCiudadanoService;
use Modules\Escalas\Models\PaseEscala;
use Modules\Escalas\Models\TipoEscala;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Enums\TipoEntrevista;
use Modules\Intervencion\Models\AsignacionProfesional;
use Modules\Intervencion\Models\Entrevista;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\ObjetivoCatalogo;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Services\Actuaciones\ContextoActuacion;
use Modules\Intervencion\Services\Actuaciones\EntrevistaService;
use Modules\Intervencion\Services\Actuaciones\PaseEscalaService;
use Modules\Intervencion\Services\Actuaciones\ValoracionService;
use Modules\Intervencion\Services\PlanDeIntervencionService;
use Modules\Intervencion\Services\Planes\DiagnosticoPlanService;
use Modules\Intervencion\Services\Planes\FirmasPlanService;
use Modules\Intervencion\Services\Planes\ObjetivosPlanService;
use Modules\Intervencion\Services\Planes\ParticipantesPlanService;

/**
 * Pasos comunes de las escenas de la demo del CIAM (mundo «Prueba CIAM», etiqueta TEST_CIAM).
 *
 * Cada paso se da en su fecha (el reloj se mueve con `Carbon::setTestNow`) y con los servicios
 * de la aplicación, como lo haría la profesional: así quedan los apuntes, las comprobaciones de
 * RN-15 y las reglas de apertura de planes. Cada registro principal va por `DemoRegistrador`:
 * una segunda ejecución no crea nada.
 */
abstract class EscenasCiam extends Seeder
{
    use SoloFueraDeProduccion;

    protected const ETIQUETA = 'TEST_CIAM';

    protected const CIAM = 'CIAM Puente de Vallecas';

    protected const CSS = 'Centro de Servicios Sociales Entrevías';

    protected DemoRegistrador $registrador;

    protected CredencialesDemo $credenciales;

    protected Centro $ciam;

    protected Centro $css;

    abstract protected function cargar(): void;

    public function run(): void
    {
        // El trait solo intercepta __invoke: también si se llama a run() directamente
        FueraDeProduccion::exigir(static::class);

        $this->registrador = new DemoRegistrador(self::ETIQUETA);
        $this->credenciales = app(CredencialesDemo::class);
        $simulacion = filter_var(getenv('CIAM_DEMO_DRY_RUN'), FILTER_VALIDATE_BOOL);

        $this->ciam = Centro::where('nombre', self::CIAM)->firstOrFail();
        $this->css = Centro::where('nombre', self::CSS)->firstOrFail();

        DB::beginTransaction();
        try {
            $this->cargar();
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        } finally {
            $this->momento(null);
            Auth::forgetUser();
        }

        if ($simulacion) {
            $this->deshacer();
            DB::rollBack();
        } else {
            $this->credenciales->guardar();
            DB::commit();
        }

        $this->command->info(($simulacion ? '[simulación, deshecha] ' : '').'Creados: '.json_encode($this->registrador->resumen()['creados'], JSON_UNESCAPED_UNICODE));

        if (! $simulacion) {
            foreach ($this->credenciales->lineasNuevas() as $linea) {
                $this->command->warn($linea);
            }
        }
    }

    /** Lo que la transacción no deshace en la simulación (ficheros guardados). */
    protected function deshacer(): void {}

    /** Mueve el reloj a la fecha del paso; null lo devuelve al presente. */
    protected function momento(?string $momento): void
    {
        Carbon::setTestNow($momento);
        CarbonImmutable::setTestNow($momento);
    }

    protected function como(User $usuario): User
    {
        Auth::setUser($usuario);

        return $usuario;
    }

    protected function usuario(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    /**
     * @param array<model-property<Ciudadano>, mixed> $datos Datos de la persona (sin los comunes).
     */
    protected function persona(string $clave, array $datos): Ciudadano
    {
        return $this->registrador->obtenerOCrear($clave, Ciudadano::class, fn () => Ciudadano::withoutGlobalScopes()->create($datos + [
            'municipio' => 'Madrid',
            'nivel_identificacion' => 'identificado',
            'activo' => true,
            'es_vvg' => false,
            'es_psh' => false,
            'colectivo_extra_protegido' => false,
        ]));
    }

    /** Historia Social abierta en la UO del centro, con la profesional de referencia desde hoy. */
    protected function historia(string $clave, Ciudadano $persona, Centro $centro, User $referencia): HistoriaSocial
    {
        $historia = $this->registrador->obtenerOCrear("{$clave}.historia", HistoriaSocial::class, fn () => HistoriaSocial::withoutGlobalScopes()->create([
            'ciudadano_id' => $persona->id,
            'unidad_organizativa_id' => $centro->unidad_organizativa_id,
            'estado' => 'abierta',
        ]));

        $this->registrador->obtenerOCrear("{$clave}.referencia", AsignacionProfesional::class, fn () => AsignacionProfesional::create([
            'historia_id' => $historia->id,
            'profesional_id' => $referencia->id,
            'fecha_inicio' => today()->toDateString(),
        ]));

        return $historia;
    }

    /** Menor asignado al centro (para «Requisitos en sus centros»). */
    protected function asignarCentro(string $clave, Ciudadano $menor, Centro $centro): void
    {
        $this->registrador->obtenerOCrear("{$clave}.asignacion_centro", AsignacionCentro::class, fn () => AsignacionCentro::create([
            'ciudadano_id' => $menor->id,
            'tipo_centro_id' => $centro->tipo_centro_id,
            'centro_id' => $centro->id,
            'modo' => 'manual',
            'motivo' => 'Atención en el centro (datos de la demo)',
            'fecha_inicio' => today()->toDateString(),
        ]));
    }

    /** Relación de filiación: `tipo_relacion` 'padre' es «progenitor» (implicación funcional). */
    protected function progenitor(string $clave, Ciudadano $hija, Ciudadano $progenitora): void
    {
        $this->registrador->obtenerOCrear($clave, CiudadanoRelacion::class, fn () => CiudadanoRelacion::create([
            'ciudadano_id' => $hija->id,
            'ciudadano_relacionado_id' => $progenitora->id,
            'tipo_relacion' => 'padre',
            'fecha_inicio' => $hija->fecha_nacimiento,
        ]));
    }

    protected function proteger(Ciudadano $persona, User $actor, string $motivo): void
    {
        $persona->refresh();
        if (! $persona->colectivo_extra_protegido) {
            app(ProteccionCiudadanoService::class)->marcar($persona, $this->como($actor), $motivo);
        }
    }

    protected function entrevista(string $clave, HistoriaSocial $historia, User $autor, TipoEntrevista $tipo, string $notas, ?PlanDeIntervencion $plan = null): void
    {
        $this->registrador->obtenerOCrear($clave, Entrevista::class, function () use ($historia, $autor, $tipo, $notas, $plan) {
            [$entrevista] = app(EntrevistaService::class)->registrar(ContextoActuacion::desdeHistoria($historia, $this->como($autor), $plan?->id), $tipo, 'presencial', $notas);

            return $entrevista;
        });
    }

    /**
     * @param array<string, mixed> $datos Valores por id de campo.
     */
    protected function ficha(string $clave, HistoriaSocial $historia, User $autor, string $codigo, array $datos, ?string $notas = null): Ficha
    {
        return $this->registrador->obtenerOCrear($clave, Ficha::class, fn () => app(ValoracionService::class)->registrar(
            ContextoActuacion::desdeHistoria($historia, $this->como($autor)),
            TipoFicha::where('codigo', $codigo)->firstOrFail(),
            $datos,
            $notas,
        ));
    }

    /**
     * Pase completado de la escala con el mismo valor en todos los ítems de cada sección.
     *
     * @param array<string, int> $niveles Valor por id de sección.
     */
    protected function pase(string $clave, HistoriaSocial $historia, User $autor, string $codigoEscala, array $niveles, string $valoracion, ?PlanDeIntervencion $plan = null): PaseEscala
    {
        return $this->registrador->obtenerOCrear($clave, PaseEscala::class, function () use ($historia, $autor, $codigoEscala, $niveles, $valoracion, $plan): PaseEscala {
            $escala = TipoEscala::where('codigo', $codigoEscala)->firstOrFail();
            $respuestas = [];
            foreach ($escala->schema['secciones'] as $seccion) {
                foreach ($seccion['items'] as $item) {
                    $respuestas[$item['id']] = $niveles[$seccion['id']];
                }
            }

            return app(PaseEscalaService::class)->registrar(ContextoActuacion::desdeHistoria($historia, $this->como($autor), $plan?->id), $escala, $respuestas, $valoracion);
        });
    }

    /**
     * Plan abierto, con su diagnóstico, objetivos del catálogo y equipo, firmado y activo.
     *
     * @param list<Ficha> $fichas Valoraciones que entran en el diagnóstico (por referencia).
     * @param int $objetivos Cuántos objetivos del catálogo del tipo, por su orden.
     * @param array<string, User> $equipo Profesionales del equipo por su rol en el plan.
     */
    protected function plan(string $clave, HistoriaSocial $historia, string $slug, Centro $centro, User $responsable, array $fichas, string $sintesis, int $objetivos, array $equipo = []): PlanDeIntervencion
    {
        return $this->registrador->obtenerOCrear($clave, PlanDeIntervencion::class, function () use ($historia, $slug, $centro, $responsable, $fichas, $sintesis, $objetivos, $equipo): PlanDeIntervencion {
            $this->como($responsable);
            $tipo = TipoPlan::where('slug', $slug)->firstOrFail();

            $plan = app(PlanDeIntervencionService::class)->crear([
                'historia_id' => $historia->id,
                'tipo_plan_id' => $tipo->id,
                'estado' => EstadoPlan::Borrador,
                'fecha_inicio' => today()->toDateString(),
                'version' => 1,
            ], $centro, $responsable);

            $diagnostico = app(DiagnosticoPlanService::class);
            $diagnostico->sincronizarFichas($plan, $responsable, array_map(fn (Ficha $f) => $f->id, $fichas));
            $diagnostico->guardarSintesis($plan, $responsable, $sintesis);

            $catalogo = ObjetivoCatalogo::where('tipo_plan_id', $tipo->id)->where('activo', true)->orderBy('orden')->orderBy('id')->limit($objetivos)->pluck('id')->all();
            app(ObjetivosPlanService::class)->anadirDesdeCatalogo($plan, $responsable, $catalogo);

            foreach ($equipo as $rol => $profesional) {
                app(ParticipantesPlanService::class)->anadir($plan, $responsable, $profesional->id, $rol);
            }

            $firmas = app(FirmasPlanService::class);
            $firmas->marcar($plan, $responsable, 'profesional', true);
            $firmas->marcar($plan, $responsable, 'ciudadano', true);
            app(PlanDeIntervencionService::class)->activar($plan, $responsable);

            return $plan->refresh();
        });
    }

    /**
     * Entrevista de seguimiento con la evaluación de los objetivos del plan.
     *
     * @param list<string> $valores Valoración de cada indicador, en el orden de los objetivos.
     */
    protected function seguimiento(string $clave, PlanDeIntervencion $plan, User $autor, string $notas, array $valores, string $siguiente): void
    {
        $this->registrador->obtenerOCrear($clave, Entrevista::class, function () use ($plan, $autor, $notas, $valores, $siguiente) {
            $valoraciones = [];
            foreach ($plan->objetivos()->with('indicador')->orderBy('orden')->orderBy('id')->get() as $i => $objetivo) {
                if ($objetivo->indicador !== null && isset($valores[$i])) {
                    $valoraciones[$objetivo->indicador->id] = $valores[$i];
                }
            }

            $historia = HistoriaSocial::withoutGlobalScopes()->findOrFail($plan->historia_id);
            [$entrevista] = app(EntrevistaService::class)->registrar(
                ContextoActuacion::desdeHistoria($historia, $this->como($autor), $plan->id),
                TipoEntrevista::Seguimiento,
                'presencial',
                $notas,
                ['fecha_siguiente' => $siguiente, 'valoraciones' => $valoraciones, 'estados' => []],
            );

            return $entrevista;
        });
    }

    /**
     * Busca un registro del mundo sin crearlo.
     *
     * @template T of Model
     *
     * @param class-string<T> $modelo
     *
     * @return T|null
     */
    protected function delMundo(string $clave, string $modelo): ?Model
    {
        return $this->registrador->buscar($clave, $modelo);
    }
}
