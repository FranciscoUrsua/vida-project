<?php

namespace Tests\Feature\Ciam;

use App\Models\Ciudadano;
use App\Models\DemoWorldRegistro;
use App\Models\HistoriaSocial;
use App\Models\User;
use App\Services\Geocodificacion\Callejero\ImportadorCallejero;
use App\Services\Municipios\Carga\CodigosPaquete;
use Database\Seeders\DatosInicialesSeeder;
use Database\Seeders\Demo\Ciam\DemoCiamSeeder;
use Database\Seeders\Demo\CredencialesDemo;
use Database\Seeders\Demo\DemoRegistrador;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Modules\Agenda\Enums\HerramientaCita;
use Modules\Agenda\Enums\ModalidadCita;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\TipoCita;
use Modules\Agenda\Models\TipoSlot;
use Modules\Centro\Enums\ModoAsignacionCentro;
use Modules\Centro\Models\AmbitoTerritorial;
use Modules\Centro\Models\AsignacionCentro;
use Modules\Centro\Models\AsignacionPendiente;
use Modules\Centro\Models\Centro;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Documentos\Contracts\AlmacenDocumentos;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Services\PlanDeIntervencionService;
use Modules\Organizacion\Models\Barrio;
use Modules\Requisitos\Exceptions\RequisitoNoCumplidoException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\Support\FicheroCallejeroDePrueba as Fichero;
use Tests\TestCase;

/** TF-MDO-04 y 09: guion completo sobre las capas general y municipal y la preparación administrativa. */
class DemoCiamTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    #[Test]
    public function guion_completo_desde_el_paquete_y_recarga_sin_duplicados(): void
    {
        $this->travelTo('2026-12-21 09:00:00');
        $this->seed(DatosInicialesSeeder::class);
        $this->cargarMunicipioMadrid();
        $admin = User::factory()->create(['email' => 'admin@vida.local']);
        $admin->assignRole('adm_sistema');
        $codigos = app(CodigosPaquete::class);
        $ciam = Centro::findOrFail($codigos->id('madrid', 'centro', 'MAD-C-CIAM-PUENTE-VALLECAS'));
        $css = Centro::findOrFail($codigos->id('madrid', 'centro', 'MAD-C-11957'));
        $ciam->tipoCentro->update(['usa_encuestas_satisfaccion' => true]);
        $this->prepararAgenda($ciam, $css);

        // El callejero solo tiene el portal de Lucía: el resto de domicilios queda sin normalizar
        $css13 = $this->portalDeLucia();

        Storage::fake('documentos');
        $temporal = $this->carpetaTemporalDeTest('ingesta-demo-ciam');
        config(['documentos.ingesta.directorio_temporal' => $temporal]);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($temporal));

        $this->artisan('demo:load', ['--world' => 'prueba_atencion'])->assertSuccessful();
        $previos = DemoWorldRegistro::count();
        $credenciales = hash_file('sha256', app(CredencialesDemo::class)->ruta());
        $this->artisan('demo:load', ['--world' => 'demo_ciam', '--dry-run' => true])->assertSuccessful();
        $this->assertSame($previos, DemoWorldRegistro::count());
        $this->assertSame($credenciales, hash_file('sha256', app(CredencialesDemo::class)->ruta()));
        $this->assertSame([], app(AlmacenDocumentos::class)->listar());
        $antes = DB::table('centros')->orderBy('id')->get()->toArray();
        $requisitos = DB::table('requisitos_accion')->orderBy('id')->get()->toArray();
        $this->cargarGuion();
        $this->assertSame(0, Artisan::call('demo:ciam:comprobar'), Artisan::output());

        $alba = $this->persona('alba');
        $this->assertTrue($alba->colectivo_extra_protegido);
        $consentimiento = Consentimiento::where('titular_id', $alba->id)->sole();
        $this->assertSame(EstadoConsentimiento::Otorgado, $consentimiento->estado);
        $this->assertNotEmpty(app(AlmacenDocumentos::class)->listar());
        $pia = PlanDeIntervencion::withoutGlobalScopes()->whereIn('historia_id', HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $alba->id)->select('id'))->sole();
        $this->assertSame(EstadoPlan::Activo, $pia->estado);
        $this->assertSame('pia_psicologica_infantil', $pia->tipoPlan->slug);
        $this->assertGreaterThan(0, Cita::count());
        $this->assertEquals($antes, DB::table('centros')->orderBy('id')->get()->toArray());
        $this->assertEquals($requisitos, DB::table('requisitos_accion')->orderBy('id')->get()->toArray());

        // TF-ASG-39: Lucía, asignada por su domicilio; quien no se puede ubicar va a la bandeja y el mundo no falla
        $lucia = $this->persona('lucia');
        $this->assertNotSame($css->id, $css13->id);
        $asignacion = AsignacionCentro::vigentes()->where('ciudadano_id', $lucia->id)->sole();
        $this->assertSame([$css13->id, ModoAsignacionCentro::Geografico], [$asignacion->centro_id, $asignacion->modo]);
        $carmenId = $this->persona('carmen')->id;
        $this->assertSame(0, AsignacionCentro::where('ciudadano_id', $carmenId)->count());
        $this->assertSame('css_general', AsignacionPendiente::abiertas()->where('ciudadano_id', $carmenId)->sole()->tipo_centro);

        // TF-ASG-40: un profesional cambia el centro de Lucía; la recarga no reasigna a nadie
        $asignacion->update(['fecha_fin' => today()]);
        AsignacionCentro::create(['ciudadano_id' => $lucia->id, 'tipo_centro_id' => $css->tipo_centro_id, 'centro_id' => $css->id, 'modo' => ModoAsignacionCentro::Manual, 'motivo' => 'Lo decide supervisión', 'fecha_inicio' => today()]);
        $asignaciones = [DB::table('asignaciones_centro')->orderBy('id')->get()->toArray(), DB::table('asignaciones_pendientes')->orderBy('id')->get()->toArray()];

        $registros = DemoWorldRegistro::count();
        $ficheros = app(AlmacenDocumentos::class)->listar();
        $citas = Cita::count();
        $this->cargarGuion();
        $this->assertSame($registros, DemoWorldRegistro::count());
        $this->assertSame($ficheros, app(AlmacenDocumentos::class)->listar());
        $this->assertSame($citas, Cita::count());
        $this->assertEquals($asignaciones, [DB::table('asignaciones_centro')->orderBy('id')->get()->toArray(), DB::table('asignaciones_pendientes')->orderBy('id')->get()->toArray()]);

        // Un CSS que solo es centro territorial de Lucía no adquiere autoridad de acceso.
        $this->assertFalse(User::where('email', 'ts1.css@vida.local')->firstOrFail()->can('view', $this->persona('lucia')));
        $carmen = $this->persona('carmen');
        $carmen->forceFill(['colectivo_extra_protegido' => true])->saveQuietly();
        $this->assertSame(1, Artisan::call('demo:ciam:comprobar'));
        $this->assertMatchesRegularExpression('/Carmen sin nada en el CIAM[^\n]*✘[^\n]*está protegida/u', Artisan::output());

        // Nerea carece de consentimiento y la protección no se puede eludir en el servicio de dominio.
        $nerea = $this->persona('nerea');
        $historia = HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $nerea->id)->sole();
        $infantil = User::where('email', DemoCiamSeeder::PSICOLOGA_INFANTIL)->firstOrFail();
        $this->actingAs($infantil);
        $this->expectException(RequisitoNoCumplidoException::class);
        app(PlanDeIntervencionService::class)->crear([
            'historia_id' => $historia->id, 'tipo_plan_id' => $pia->tipo_plan_id,
            'estado' => EstadoPlan::Borrador, 'fecha_inicio' => today()->toDateString(), 'version' => 1,
        ], $ciam, $infantil);
    }

    private function cargarGuion(): void
    {
        $codigo = Artisan::call('demo:load', ['--world' => 'demo_ciam']);
        $this->assertSame(0, $codigo, Artisan::output());
    }

    /**
     * Portal de la dirección de Lucía en un barrio de Puente de Vallecas elegido para el test.
     *
     * @return Centro El CSS de ese barrio según los ámbitos del paquete
     */
    private function portalDeLucia(): Centro
    {
        $ambito = AmbitoTerritorial::where('referencia_tipo', Barrio::class)->where('referencia_id', Barrio::where('codigo', '135')->value('id'))->sole();
        $ruta = Fichero::escribir([Fichero::fila([
            'Codigo de numero' => '20110212', 'Codigo de via' => '018900', 'Clase de la via' => 'AVENIDA', 'Partícula de la vía' => 'DE LA',
            'Nombre de la vía' => 'ALBUFERA', 'Literal de numeracion' => 'NUM000212', 'Direccion completa para el numero' => 'AVDA ALBUFERA, 000212',
            'Codigo de distrito' => '13', 'Nombre del distrito' => 'PUENTE DE VALLECAS', 'Codigo de barrio' => '05', 'Seccion censal' => '001', 'Codigo postal' => '28038',
        ])], $this->carpetaTemporalDeTest('callejero').'/callejero.csv');
        app(ImportadorCallejero::class)->importar($ruta, 'local', $ruta);

        return $ambito->centro;
    }

    private function persona(string $clave): Ciudadano
    {
        $persona = (new DemoRegistrador('TEST_CIAM'))->buscar("ciam_demo.{$clave}", Ciudadano::class);
        $this->assertInstanceOf(Ciudadano::class, $persona);

        return $persona;
    }

    private function prepararAgenda(Centro ...$centros): void
    {
        $slot = TipoSlot::factory()->create(['duracion_minutos' => 30, 'porcentaje_urgencias' => 20]);
        $cita = TipoCita::firstOrCreate(['codigo' => 'cita'], [
            'nombre' => 'Cita ordinaria', 'etiqueta_publica' => 'Cita',
            'herramienta' => HerramientaCita::Atencion, 'modalidad_defecto' => ModalidadCita::Presencial,
            'requiere_historia_social' => false, 'activo' => true,
        ]);
        $cita->tiposSlot()->attach($slot);
        foreach ($centros as $centro) {
            $this->configurarRejillaCitas($centro, $slot);
            $centro->tipoCentro->tiposSlot()->syncWithoutDetaching([$slot->id]);
            HorarioCentro::factory()->create([
                'centro_id' => $centro->id, 'hereda_horario_tipo' => false,
                'vigente_desde' => '2026-07-01', 'hora_inicio_atencion' => '09:00', 'hora_fin_atencion' => '19:00',
            ]);
        }
    }
}
