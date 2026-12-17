<?php

namespace Tests\Feature\Ciam;

use App\Models\Ciudadano;
use App\Models\DemoWorldRegistro;
use App\Models\HistoriaSocial;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use Database\Seeders\Demo\Ciam\DemoCiamConsentimientosSeeder;
use Database\Seeders\Demo\Ciam\DemoCiamGuionSeeder;
use Database\Seeders\Demo\Ciam\DemoCiamSeeder;
use Database\Seeders\Demo\DemoInvariantChecker;
use Database\Seeders\Demo\DemoRegistrador;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\AsignacionCentro;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\InscripcionSesion;
use Modules\Centro\Models\SesionActividad;
use Modules\Centro\Models\TipoActividad;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Ciudadania\Database\Seeders\TipoRelacionSeeder;
use Modules\Comunitaria\Models\ContactoComunitario;
use Modules\Comunitaria\Models\EspacioComunitario;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Services\VerificadorConsentimiento;
use Modules\Encuestas\Database\Seeders\EncuestaVersionInicialSeeder;
use Modules\Encuestas\Models\RespuestaEncuesta;
use Modules\Escalas\Enums\EstadoPase;
use Modules\Escalas\Models\PaseEscala;
use Modules\Intervencion\Database\Seeders\FichaSociodemograficaSeeder;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\IndicadorCatalogo;
use Modules\Intervencion\Models\ObjetivoCatalogo;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Services\PlanDeIntervencionService;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Exceptions\RequisitoNoCumplidoException;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Usuarios\Models\Cargo;
use Modules\Usuarios\Models\Profesional;
use Modules\Usuarios\Models\TipoRelacionProfesional;
use Modules\Usuarios\Models\UsuarioRol;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * Datos de la demo del CIAM (paso 5 de docs/instrucciones-cli/2026-12-configuracion-ciam-demo.md):
 * las cinco escenas, el requisito del PIA infantil y que no corre en producción.
 */
class DemoCiamTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;
    use TipoCentroTestSetup;

    private RequisitoAccion $requisitoPlan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
        $this->seed(TipoRelacionSeeder::class);
        $this->seed(FichaSociodemograficaSeeder::class);
        $this->seed(EncuestaVersionInicialSeeder::class);
        $this->cargarConsentimientosMadrid();

        Storage::fake('documentos');
        $temporal = $this->carpetaTemporalDeTest('ingesta-demo-ciam');
        File::deleteDirectory($temporal);
        config(['documentos.ingesta.directorio_temporal' => $temporal]);

        Centro::whereKey($this->cssNorte->id)->update(['nombre' => 'Centro de Servicios Sociales Entrevías']);
        DB::table('tipos_centro')->where('id', $this->tipoCiam->id)->update(['usa_encuestas_satisfaccion' => true]);
        $this->cargarPaqueteMadrid(['servicios']);

        // El PISO de staging tiene catálogo de objetivos; el de la prueba, tres
        foreach ([1, 2, 3] as $orden) {
            $objetivo = ObjetivoCatalogo::create(['tipo_plan_id' => $this->planPiso->id, 'nivel' => 'general', 'texto' => "Objetivo del PISO {$orden}", 'activo' => true, 'orden' => $orden]);
            IndicadorCatalogo::create(['objetivo_catalogo_id' => $objetivo->id, 'descripcion' => "Indicador {$orden}", 'tipo_valoracion' => 'conseguido_proceso_no']);
        }

        Cargo::firstOrCreate(['nombre' => 'Psicólogo/a infantil'], ['activo' => true]);
        TipoActividad::firstOrCreate(['slug' => 'grupo-terapeutico'], ['nombre' => 'Grupo terapéutico', 'activo' => true]);

        $this->profesional('ts1.css', 'intervencion', $this->uoCssNorte);
        $this->profesional('ts1.ciam', 'intervencion', $this->uoCiamVallecas);
        $this->profesional('psicologa.ciam', 'intervencion', $this->uoCiamVallecas);
        $this->profesional('aux1.ciam', 'consulta_basica', $this->uoCiamVallecas);
        $direccion = $this->directora('dir.ciam', $this->ciamVallecas);
        $direccion->update(['email' => 'dir.ciam@vida.local']);
        $direccion->assignRole('intervencion');

        // El requisito de staging, como lo dejó ConsentimientosPruebaSeeder: sobre «Plan Psicológico»
        $psicologico = TipoPlan::create(['slug' => 'psicologico', 'nombre' => 'Plan Psicológico', 'ambito' => 'especializado', 'activo' => true]);
        $tipoConsentimiento = TipoConsentimiento::where('codigo', 'atencion_psicologica_menores')->firstOrFail();
        $this->requisitoPlan = (new DemoRegistrador('TEST_CIAM'))->obtenerOCrear('consentimientos.requisito.plan', RequisitoAccion::class, fn () => RequisitoAccion::create([
            'accion' => AccionRequisito::CrearPlan, 'ambito_tipo' => AmbitoRequisito::TipoPlan, 'ambito_id' => $psicologico->id,
            'tipo_requisito' => VerificadorConsentimiento::CLAVE, 'parametros' => ['tipo_id' => $tipoConsentimiento->id],
            'nivel' => NivelRequisito::Bloqueante, 'activo' => true,
        ]));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Las escenas de Carmen, Lucía, Inés, Rosario y Nerea, con sus planes, pases y protección. */
    #[Test]
    public function escenas_de_la_demo(): void
    {
        $this->seed(DemoCiamSeeder::class);

        $infantil = User::where('email', DemoCiamSeeder::PSICOLOGA_INFANTIL)->firstOrFail();
        $this->assertTrue($infantil->hasRole('intervencion'));
        $this->assertSame('Psicólogo/a infantil', $infantil->profesional->cargo->nombre);

        $planes = PlanDeIntervencion::withoutGlobalScopes()->with('tipoPlan')->get()
            ->mapWithKeys(fn (PlanDeIntervencion $p) => [$this->nombreDe($p->historia_id).'.'.$p->tipoPlan->slug => $p]);
        $this->assertEqualsCanonicalizing(
            ['Carmen.piso', 'Lucía.plan_seguridad', 'Lucía.pia', 'Lucía.pia_psicologica', 'Inés.pia_malestares', 'Rosario.pia_familiares'],
            $planes->keys()->all(),
        );
        foreach ($planes as $clave => $plan) {
            $this->assertSame(EstadoPlan::Activo, $plan->estado, $clave);
            $this->assertGreaterThan(0, $plan->objetivos()->count(), $clave);
        }
        // PIA social y psicológico con responsables distintas y equipo
        $this->assertNotSame($planes['Lucía.pia']->profesional_responsable_id, $planes['Lucía.pia_psicologica']->profesional_responsable_id);
        $this->assertContains(User::where('email', 'psicologa.ciam@vida.local')->value('id'), $planes['Lucía.pia']->participantes()->pluck('user_id')->all());

        // Carmen: todo en el CSS, nada en el CIAM
        $carmen = $this->persona('carmen');
        $this->assertSame($this->cssNorte->id, $planes['Carmen.piso']->centro_id);
        $this->assertSame(0, HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $carmen->id)->where('unidad_organizativa_id', $this->uoCiamVallecas->id)->count());
        $this->assertSame(1, Ficha::where('ciudadano_id', $carmen->id)->count(), 'Ficha sociodemográfica');
        $this->assertSame(2, $carmen->unidadesConvivenciaActivas()->firstOrFail()->miembros()->count());

        // Protegidas las del PIA de violencia; Carmen (aún sin PIA) e Inés (malestares), no
        $protegidas = Ciudadano::withoutGlobalScopes()->where('colectivo_extra_protegido', true)->pluck('nombre')->all();
        $this->assertEqualsCanonicalizing(['Lucía', 'Rosario'], $protegidas);

        // Pases: con valoración profesional, y pre y post separados al menos tres meses
        $pases = PaseEscala::orderBy('fecha')->get()->groupBy(fn (PaseEscala $p) => $this->nombreDe($p->historia_id));
        $this->assertEqualsCanonicalizing(['Lucía', 'Inés'], $pases->keys()->all());
        foreach ($pases as $nombre => $deLaPersona) {
            $this->assertCount(2, $deLaPersona, $nombre);
            $this->assertGreaterThanOrEqual(3, $deLaPersona[0]->fecha->diffInMonths($deLaPersona[1]->fecha), $nombre);
            foreach ($deLaPersona as $pase) {
                $this->assertSame(EstadoPase::Completado, $pase->estado);
                $this->assertTrue(PaseEscala::valoracionSuficiente($pase->valoracion_profesional));
            }
        }

        // Inés: seis sesiones celebradas con su inscripción, un seguimiento y una encuesta del taller
        $sesiones = SesionActividad::whereHas('actividad', fn ($q) => $q->where('nombre', 'like', 'Grupo «Cuerpo%'))->get();
        $this->assertCount(6, $sesiones);
        $this->assertSame(['celebrada'], $sesiones->pluck('estado')->unique()->values()->all());
        $this->assertSame(6, InscripcionSesion::whereIn('sesion_actividad_id', $sesiones->pluck('id'))->count());
        $this->assertSame(1, $planes['Inés.pia_malestares']->seguimientos()->count());
        $this->assertSame(1, RespuestaEncuesta::where('actividad_id', $sesiones->first()->actividad_id)->count());

        // El requisito del consentimiento pasa al PIA infantil (DS-2026-12-13-03)
        $this->assertSame(TipoPlan::where('slug', 'pia_psicologica_infantil')->value('id'), $this->requisitoPlan->fresh()->ambito_id);

        $this->assertSame([], (new DemoInvariantChecker)->check());
    }

    /** Una segunda ejecución no crea nada. */
    #[Test]
    public function idempotente(): void
    {
        $this->seed(DemoCiamSeeder::class);
        $registros = DemoWorldRegistro::count();
        $planes = PlanDeIntervencion::withoutGlobalScopes()->count();

        $this->seed(DemoCiamSeeder::class);

        $this->assertSame($registros, DemoWorldRegistro::count());
        $this->assertSame($planes, PlanDeIntervencion::withoutGlobalScopes()->count());
    }

    /** Alba: consentimiento otorgado por su madre y PIA infantil activo; Nerea, sin él, no abre el PIA. [negativo] */
    #[Test]
    public function alba_con_consentimiento_y_nerea_sin_el(): void
    {
        $this->seed(DemoCiamSeeder::class);
        $this->seed(DemoCiamConsentimientosSeeder::class);

        $alba = $this->persona('alba');
        $this->assertTrue($alba->colectivo_extra_protegido);
        $this->assertSame(EstadoConsentimiento::Otorgado, Consentimiento::where('titular_id', $alba->id)->sole()->estado);
        $pia = PlanDeIntervencion::withoutGlobalScopes()->whereIn('historia_id', HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $alba->id)->select('id'))->sole();
        $this->assertSame('pia_psicologica_infantil', $pia->tipoPlan->slug);
        $this->assertSame(EstadoPlan::Activo, $pia->estado);
        $this->assertSame(DemoCiamSeeder::PSICOLOGA_INFANTIL, User::find($pia->profesional_responsable_id)->email);

        Carbon::setTestNow('2026-12-15 10:00');
        $nerea = $this->persona('nerea');
        $historia = HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $nerea->id)->sole();
        $infantil = User::where('email', DemoCiamSeeder::PSICOLOGA_INFANTIL)->firstOrFail();
        $this->actingAs($infantil);

        $this->expectException(RequisitoNoCumplidoException::class);
        app(PlanDeIntervencionService::class)->crear([
            'historia_id' => $historia->id,
            'tipo_plan_id' => $pia->tipo_plan_id,
            'estado' => EstadoPlan::Borrador,
            'fecha_inicio' => today()->toDateString(),
            'version' => 1,
        ], $this->ciamVallecas, $infantil);
    }

    /**
     * Paso 4 de los datos de la demo: el seeder del guion corrige el rol de la abogada, quita el
     * número de los objetivos, crea el taller de Nerea, completa los contactos de la Mesa y deja
     * accesos a Lucía en la auditoría. Relanzado, no duplica nada.
     */
    #[Test]
    public function guion_completa_lo_que_falta_y_es_idempotente(): void
    {
        Carbon::setTestNow('2026-12-16 09:00');
        $this->seed(DemoCiamSeeder::class);
        $abogada = $this->abogadaComoEnStaging();
        $this->mesaComoEnStaging();
        $psicologica = TipoPlan::where('slug', 'pia_psicologica')->firstOrFail();
        $numerado = ObjetivoCatalogo::where('tipo_plan_id', $psicologica->id)->orderBy('orden')->firstOrFail();
        $numerado->update(['texto' => '1. '.$numerado->texto]);
        $plan = PlanDeIntervencion::withoutGlobalScopes()->where('tipo_plan_id', $psicologica->id)->firstOrFail();
        DB::table('plan_objetivos')->where('plan_id', $plan->id)->update(['texto' => DB::raw("'1. ' || texto")]);

        $this->seed(DemoCiamGuionSeeder::class);

        $this->assertSame(['intervencion'], $abogada->fresh()->getRoleNames()->all());
        $this->assertSame(0, UsuarioRol::where('usuario_id', $abogada->id)->vigentes()->whereHas('rol', fn ($q) => $q->where('name', 'consulta_profesional'))->count());
        $this->assertSame(0, ObjetivoCatalogo::where('texto', '~', '^[0-9]+\. ')->count());
        $this->assertSame(0, DB::table('plan_objetivos')->where('texto', '~', '^[0-9]+\. ')->count());

        $taller = Actividad::where('nombre', DemoCiamGuionSeeder::ACTIVIDAD)->sole();
        $this->assertSame($this->ciamVallecas->id, $taller->centro_id);
        $this->assertSame('libre', $taller->modo_acceso);
        $this->assertSame(DemoCiamGuionSeeder::SESIONES_TALLER, $taller->sesiones()->orderBy('fecha')->get()->map(fn ($s) => $s->fecha->toDateString())->all());

        $grupo = Actividad::where('nombre', DemoCiamGuionSeeder::GRUPO_MALESTARES)->sole();
        $futuras = $grupo->sesiones()->where('estado', 'programada')->orderBy('fecha')->get();
        $this->assertSame(DemoCiamGuionSeeder::SESIONES_GRUPO_MALESTARES, $futuras->map(fn ($s) => $s->fecha->toDateString())->all());
        $this->assertSame(0, InscripcionSesion::whereIn('sesion_actividad_id', $futuras->pluck('id'))->count());
        $this->assertSame(8, $grupo->sesiones()->count());

        $mesa = EspacioComunitario::where('nombre', DemoCiamGuionSeeder::MESA)->sole();
        $this->assertSame(3, ContactoComunitario::where('contactable_type', $mesa->getMorphClass())->where('contactable_id', $mesa->id)->count());

        $lucia = $this->persona('lucia');
        $this->assertSame([$this->cssNorte->id], AsignacionCentro::where('ciudadano_id', $lucia->id)->vigentes()->pluck('centro_id')->all());
        // [negativo] La asignación no da acceso: ts1.css sigue sin verla (escena 3)
        $this->assertFalse(User::where('email', 'ts1.css@vida.local')->firstOrFail()->can('view', $lucia));
        $accesos = DB::table('audits')->where('ciudadano_id', $lucia->id)->where('accion', 'acceso_restringido')->pluck('user_id')->unique();
        $this->assertCount(3, $accesos);

        $registros = DemoWorldRegistro::count();
        $auditorias = DB::table('audits')->count();
        $this->seed(DemoCiamGuionSeeder::class);
        $this->assertSame($registros, DemoWorldRegistro::count());
        $this->assertSame(1, Actividad::where('nombre', DemoCiamGuionSeeder::ACTIVIDAD)->count());
        $this->assertSame(8, $grupo->sesiones()->count());
        $this->assertSame(1, AsignacionCentro::where('ciudadano_id', $lucia->id)->count());
        $this->assertSame($auditorias, DB::table('audits')->count());
    }

    /**
     * Paso 5: `demo:ciam:comprobar` da ✔ a lo que está como dice el guion y ✘ a lo que no, termina
     * con error si hay algún ✘ y no escribe nada. [negativo: Carmen protegida sale ✘]
     */
    #[Test]
    public function comprobar_dice_que_esta_bien_y_que_no_sin_escribir(): void
    {
        Carbon::setTestNow('2026-12-16 09:00');
        $this->seed(DemoCiamSeeder::class);
        $this->seed(DemoCiamConsentimientosSeeder::class);
        $this->abogadaComoEnStaging();
        $this->mesaComoEnStaging();
        $this->seed(DemoCiamGuionSeeder::class);

        $antes = [DB::table('audits')->count(), DB::table('protecciones_ciudadano')->count(), PlanDeIntervencion::withoutGlobalScopes()->count()];
        $salida = $this->comprobar();
        $this->assertSame($antes, [DB::table('audits')->count(), DB::table('protecciones_ciudadano')->count(), PlanDeIntervencion::withoutGlobalScopes()->count()]);

        foreach (['Carmen sin nada en el CIAM', 'Lucía protegida, con sus tres planes', 'Alba con consentimiento', 'Actividad abierta del CIAM con plazas para Nerea',
            'Inés con PIA', 'Accesos de varias profesionales', 'Objetivos del catálogo del CIAM', 'Documento del PIA psicológico de Lucía', 'abogada.ciam@vida.local'] as $linea) {
            $this->assertMatchesRegularExpression('/'.preg_quote($linea, '/').'[^\n]*✔/u', $salida, $linea);
        }
        $this->assertStringNotContainsString('secreto', $salida);

        $carmen = $this->persona('carmen');
        $carmen->forceFill(['colectivo_extra_protegido' => true])->saveQuietly();
        $salida = $this->comprobar(esperado: 1);
        $this->assertMatchesRegularExpression('/Carmen sin nada en el CIAM[^\n]*✘[^\n]*está protegida/u', $salida);
    }

    private function comprobar(int $esperado = 1): string
    {
        $codigo = Artisan::call('demo:ciam:comprobar');
        $salida = Artisan::output();
        // Sin agenda ni reunión comunitaria en la prueba, siempre hay algún ✘
        $this->assertSame($esperado, $codigo, $salida);

        return $salida;
    }

    /** La abogada como está en staging: `consulta_profesional` en `usuario_rol` y, en spatie, también `intervencion`. */
    private function abogadaComoEnStaging(): User
    {
        $abogada = $this->profesional('abogada.ciam', 'intervencion', $this->uoCiamVallecas);
        UsuarioRol::create(['usuario_id' => $abogada->id, 'rol_id' => Role::where('name', 'consulta_profesional')->value('id'), 'fecha_inicio' => '2026-11-16', 'estado' => 'activo']);
        $this->assertEqualsCanonicalizing(['intervencion', 'consulta_profesional'], $abogada->fresh()->getRoleNames()->all());

        return $abogada;
    }

    /** La Mesa del mundo «Prueba CIAM», con un solo contacto. */
    private function mesaComoEnStaging(): void
    {
        $mesa = EspacioComunitario::create(['nombre' => DemoCiamGuionSeeder::MESA, 'tipo_espacio' => 'mesa', 'activo' => true]);
        ContactoComunitario::create(['contactable_type' => $mesa->getMorphClass(), 'contactable_id' => $mesa->id, 'nombre' => 'Lucía', 'apellidos' => 'Herrera (prueba)', 'email' => 'mesa.igualdad@prueba.test', 'activo' => true]);
    }

    /** El de consentimientos necesita a Lucía. [negativo] */
    #[Test]
    public function consentimientos_sin_la_demo_no_hace_nada(): void
    {
        try {
            $this->seed(DemoCiamConsentimientosSeeder::class);
            $this->fail('Ha corrido sin las escenas de DemoCiamSeeder');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('lanza antes DemoCiamSeeder', $e->getMessage());
        }

        $this->assertNull((new DemoRegistrador('TEST_CIAM'))->buscar('ciam_demo.alba', Ciudadano::class));
    }

    #[Test]
    public function no_corre_en_produccion(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        try {
            $this->artisan('db:seed', ['--class' => DemoCiamSeeder::class, '--force' => true])->run();
            $this->fail('La demo del CIAM se ha cargado en producción');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('no se ejecuta en producción', $e->getMessage());
        }

        $this->assertSame(0, PlanDeIntervencion::withoutGlobalScopes()->count());
    }

    private function persona(string $clave): Ciudadano
    {
        $persona = (new DemoRegistrador('TEST_CIAM'))->buscar("ciam_demo.{$clave}", Ciudadano::class);
        $this->assertInstanceOf(Ciudadano::class, $persona, $clave);

        return $persona;
    }

    private function nombreDe(int $historiaId): string
    {
        return Ciudadano::withoutGlobalScopes()->findOrFail(HistoriaSocial::withoutGlobalScopes()->findOrFail($historiaId)->ciudadano_id)->nombre;
    }

    /** Usuario con ficha de profesional (las prescripciones la necesitan), con el correo del mundo. */
    private function profesional(string $alias, string $rol, UnidadOrganizativa $uo): User
    {
        $profesional = Profesional::create([
            'nombre' => ucfirst($alias), 'apellido1' => 'Prueba', 'sexo' => 'F',
            'cargo_id' => Cargo::firstOrCreate(['nombre' => 'Trabajador/a social'], ['activo' => true])->id,
            'tipo_relacion_id' => TipoRelacionProfesional::firstOrCreate(['nombre' => 'Funcionario/a de carrera'], ['es_externo' => false, 'activo' => true])->id,
            'fecha_inicio' => '2020-01-01', 'activo' => true,
        ]);
        $usuario = $this->usuario($alias, $rol, $uo, $profesional);
        $usuario->update(['email' => "{$alias}@vida.local"]);

        return $usuario;
    }
}
