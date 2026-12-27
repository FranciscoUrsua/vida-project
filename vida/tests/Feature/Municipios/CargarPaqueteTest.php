<?php

namespace Tests\Feature\Municipios;

use App\Models\CatalogoSistema;
use App\Models\MunicipioPaquete;
use App\Services\Municipios\Carga\CargadorPaquete;
use App\Services\Municipios\Carga\InformeCarga;
use App\Services\Municipios\PaqueteMunicipal;
use Database\Seeders\DatosInicialesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\TipoCentro;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Organizacion\Services\ConfiguracionService;
use Modules\Prestaciones\Models\Prestacion;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Models\RequisitoAccion;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * `vida:municipio:cargar` y `vida:municipio:estado` (separación del municipio de Madrid, tarea 2.3).
 */
class CargarPaqueteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TF-MUN-08 — Cargar `madrid` dos veces: la segunda no crea ni cambia nada, y conserva lo que el
     * administrador cambió entre medias, que lista como distinto del paquete.
     * [negativo: un `updateOrCreate` en el cargador hace fallar el test]
     */
    #[Test]
    public function tf_mun_08_la_carga_es_idempotente_y_no_pisa(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $this->artisan('vida:municipio:cargar', ['slug' => 'madrid'])->assertExitCode(0);

        // DS-2026-12-23-03: requisitos municipales vigentes e independientes del mundo.
        $inscripcion = RequisitoAccion::where('accion', AccionRequisito::InscribirActividad)->sole();
        $this->assertSame(NivelRequisito::Salvable, $inscripcion->nivel);
        $this->assertSame(18, $inscripcion->condicionObjeto()->n);
        $this->assertSame('autorizacion_actividades_menores', TipoConsentimiento::findOrFail($inscripcion->parametros['tipo_id'])->codigo);
        $plan = RequisitoAccion::where('accion', AccionRequisito::CrearPlan)->sole();
        $this->assertSame(NivelRequisito::Bloqueante, $plan->nivel);
        $this->assertSame('pia_psicologica_infantil', TipoPlan::findOrFail($plan->ambito_id)->slug);
        $this->assertSame('atencion_psicologica_menores', TipoConsentimiento::findOrFail($plan->parametros['tipo_id'])->codigo);
        $this->assertSame(2, RequisitoAccion::count());

        // TF-MUN-31 (DS-2026-12-15-02): solo el tipo principal lleva sigla
        $this->assertSame(['asp_general' => 'PISO'], TipoPlan::whereNotNull('sigla')->pluck('sigla', 'slug')->all());

        // El administrador cambia tres cosas en el backoffice
        TipoCentro::where('codigo', 'css_general')->firstOrFail()->update(['siglas' => 'CSSG']);
        Prestacion::where('codigo', '010100')->firstOrFail()->update(['nombre' => 'Información y orientación (renombrada)']);
        app(ConfiguracionService::class)->set('nombre_organizacion', 'Ayuntamiento de Madrid (Área de Servicios Sociales)');
        $antes = $this->estadoTablas();

        $informe = $this->cargar();

        $this->assertSame([], array_merge(...array_values(array_map(fn (array $m) => $m['creados'], $informe->modulos()))), 'La segunda carga no crea nada');
        $this->assertEqualsCanonicalizing([
            'nombre_organizacion (valor)',
            'tipo de centro css_general (siglas)',
            'prestación 010100 (nombre)',
        ], array_merge(...array_values(array_map(fn (array $m) => $m['distintos'], $informe->modulos()))));
        $this->assertSame('CSSG', TipoCentro::where('codigo', 'css_general')->value('siglas'));
        $this->assertSame('Información y orientación (renombrada)', Prestacion::where('codigo', '010100')->value('nombre'));
        $this->assertSame('Ayuntamiento de Madrid (Área de Servicios Sociales)', app(ConfiguracionService::class)->get('nombre_organizacion'));

        $despues = $this->estadoTablas();
        unset($antes['municipio_paquetes'], $despues['municipio_paquetes']);
        $this->assertSame($antes, $despues, 'La segunda carga no cambia ninguna fila');
        $this->assertSame(2, MunicipioPaquete::count());
        $this->assertSame(2, RequisitoAccion::count());
        $plan->update(['activo' => false]);
        $this->cargar();
        $this->assertFalse($plan->fresh()->activo);
        $this->assertSame(2, RequisitoAccion::count());
    }

    /**
     * TF-MUN-29 — Los objetivos generales de las prestaciones son los de la Guía, y salen del paquete; uno
     * que ya exista con otra etiqueta no se cambia y se lista (DS-2026-12-15-01).
     */
    #[Test]
    public function tf_mun_29_los_objetivos_generales_son_los_de_la_guia(): void
    {
        $guia = json_decode((string) file_get_contents(base_path('../docs/referencia/prestaciones-guia-2026.json')), true, flags: JSON_THROW_ON_ERROR)['objetivos'];
        $etiquetas = fn (): array => CatalogoSistema::where('grupo', 'prestacion.objetivo_general')->orderBy('orden')->pluck('etiqueta', 'clave')->all();

        $this->seed(DatosInicialesSeeder::class);
        $this->assertSame([], $etiquetas());
        $this->artisan('vida:municipio:cargar', ['slug' => 'madrid'])->assertExitCode(0);
        $this->assertCount(8, $guia);
        $this->assertSame($guia, $etiquetas());

        CatalogoSistema::where(['grupo' => 'prestacion.objetivo_general', 'clave' => '02'])->sole()->update(['etiqueta' => 'Inclusión social y empleo']);
        $informe = $this->cargar();
        $this->assertSame(['objetivo general 02 (etiqueta)'], $informe->modulos()['prestaciones']['distintos']);
        $this->assertDatabaseHas('catalogos_sistema', ['grupo' => 'prestacion.objetivo_general', 'clave' => '02', 'etiqueta' => 'Inclusión social y empleo']);
    }

    /** TF-MUN-09 — `--dry-run` no escribe nada y su informe es el de la carga real. */
    #[Test]
    public function tf_mun_09_la_simulacion_no_escribe_y_anticipa_la_carga(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $antes = $this->estadoTablas();

        $simulacion = $this->cargar(simular: true);
        $this->artisan('vida:municipio:cargar', ['slug' => 'madrid', '--dry-run' => true])
            ->expectsOutputToContain('no se ha escrito nada')
            ->assertExitCode(0);

        $this->assertSame($antes, $this->estadoTablas(), 'La simulación no escribe');
        $this->assertSame('', (string) app(ConfiguracionService::class)->get('nombre_organizacion'), 'Ni deja la caché de configuración de la simulación');

        $real = $this->cargar();
        $this->assertSame($simulacion->resumen(), $real->resumen());
        $this->assertGreaterThan(0, count($real->modulos()['prestaciones']['creados']));
    }

    /**
     * TF-MUN-10 — Nadie carga el paquete por defecto: la instalación general no deja ninguna carga,
     * y ninguna migración, seeder, ni la planificación invocan el cargador.
     * [negativo: con una llamada sembrada en un texto de prueba, el escáner la detecta]
     */
    #[Test]
    public function tf_mun_10_nadie_carga_el_paquete_por_defecto(): void
    {
        $this->seed(DatosInicialesSeeder::class);

        $this->assertSame(0, MunicipioPaquete::count());
        $this->assertSame(0, DB::table('municipio_paquete_codigos')->count());

        $ficheros = Finder::create()->files()->name('*.php')
            ->in(array_filter([
                database_path('migrations'),
                database_path('seeders'),
                ...glob(base_path('Modules/*/database/migrations')) ?: [],
                ...glob(base_path('Modules/*/database/[sS]eeders')) ?: [],
            ], 'is_dir'))
            ->append([base_path('routes/console.php'), base_path('bootstrap/app.php')]);
        $invocan = [];
        foreach ($ficheros as $fichero) {
            if ($this->invocaElCargador((string) file_get_contents($fichero->getPathname()))) {
                $invocan[] = $fichero->getPathname();
            }
        }
        $this->assertSame([], $invocan);

        $this->assertTrue($this->invocaElCargador("Artisan::call('vida:municipio:cargar', ['slug' => 'madrid']);"));
        $this->assertTrue($this->invocaElCargador('app(\App\Services\Municipios\Carga\CargadorPaquete::class)->cargar($p);'));
        $this->assertTrue($this->invocaElCargador("Schedule::command('vida:municipio:cargar madrid')->daily();"));
        $this->assertFalse($this->invocaElCargador("/** Lo sustituye `vida:municipio:cargar madrid`. */\nclass A {}"));
        $this->assertFalse($this->invocaElCargador("\$this->command->warn('Cárgalo: php artisan vida:municipio:cargar <slug>');"));
        $this->assertTrue($this->invocaElCargador('public function run(CargadorPaquete $cargador): void {}'));
        $this->assertTrue($this->invocaElCargador('(new CargadorPaquete())->cargar($p);'));
        $this->assertFalse($this->invocaElCargador('$modulos = array_keys(CargadorPaquete::ORDEN);'));
    }

    /** TF-MUN-10 — `vida:municipio:estado` dice si no hay paquete y qué falta. */
    #[Test]
    public function tf_mun_10_el_estado_dice_que_falta(): void
    {
        $this->seed(DatosInicialesSeeder::class);

        $this->artisan('vida:municipio:estado')
            ->expectsOutputToContain('Sin paquete municipal.')
            ->expectsOutputToContain('Falta: sin tipos de centro.')
            ->assertExitCode(0);
    }

    /** Sin los comentarios: un docblock que nombra el comando no lo invoca. */
    private function invocaElCargador(string $codigo): bool
    {
        $sinComentarios = '';
        foreach (token_get_all(str_starts_with($codigo, '<?php') ? $codigo : "<?php\n".$codigo) as $token) {
            if (! is_array($token) || ! in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                $sinComentarios .= is_array($token) ? $token[1] : $token;
            }
        }

        // Una invocación del comando (no un mensaje que diga cómo lanzarlo) o el servicio resuelto,
        // instanciado o inyectado (leer una constante, como la lista de módulos, no carga nada)
        return preg_match('/(call|command|callSilently|callSilent|run|exec|shell_exec|passthru|system)\s*\(\s*[\'"][^\'"]*vida:municipio:cargar|CargadorPaquete(::class|\s*\$|\s*\()/', $sinComentarios) === 1;
    }

    private function cargar(bool $simular = false): InformeCarga
    {
        $resultado = app(CargadorPaquete::class)->cargar(PaqueteMunicipal::porSlug('madrid'), simular: $simular);
        $this->assertNotNull($resultado['informe'], 'El paquete valida');

        return $resultado['informe'];
    }

    /**
     * Recuento y huella de cada tabla: cualquier fila creada, cambiada o borrada la cambia.
     *
     * @return array<string, string>
     */
    private function estadoTablas(): array
    {
        $estado = [];
        foreach (DB::select("select tablename from pg_tables where schemaname = 'public' and tablename not in ('migrations', 'cache', 'cache_locks', 'jobs', 'sessions') order by tablename") as $tabla) {
            $huella = DB::selectOne("select count(*) as n, md5(coalesce(string_agg(t::text, '|' order by t::text), '')) as h from \"{$tabla->tablename}\" t");
            $estado[$tabla->tablename] = $huella->n.':'.$huella->h;
        }

        return $estado;
    }
}
