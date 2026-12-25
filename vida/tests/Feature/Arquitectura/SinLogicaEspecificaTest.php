<?php

namespace Tests\Feature\Arquitectura;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Centro\Models\TipoCentro;
use Modules\Escalas\Database\Seeders\EscalaSeeder;
use Modules\Escalas\Models\TipoEscala;
use Modules\Intervencion\Database\Seeders\FichaSociodemograficaSeeder;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoPlan;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Yaml;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * TF-PFE-32 y 38 — El código no decide por el slug o el código de un tipo de centro, de plan, de
 * ficha o de escala: todo sale de la configuración (RN-PFE-01; principios §3.1 y §4.2).
 *
 * Recorre `app/`, `resources/views`, `Modules/*\/app` y `Modules/*\/resources/views` (seeders,
 * factories, migraciones y tests quedan fuera) y busca literales entrecomillados iguales a los
 * slugs y códigos reales: los que dejan en la base de datos las migraciones y los seeders de
 * configuración, más las definiciones del CIAM. Un tipo nuevo queda cubierto sin tocar el test. En
 * las vistas Blade solo mira las líneas con lógica (`@if`, `@php`, `match`, comparaciones).
 */
class SinLogicaEspecificaTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    /**
     * Excepciones, fichero (relativo a `vida/`) => literales que se admiten en él, cada una con su motivo.
     * Solo pueden bajar.
     *
     * @var array<string, list<string>>
     */
    private const EXCEPCIONES = [
        // 2026-12-14: las variables automáticas de los informes leen el último pase de las escalas de
        // mayores por su código. Ya estaba antes del recorrido; se arreglará aparte (BACKLOG §1.4).
        'Modules/Documentos/app/Services/ResolverFuentesInforme.php' => ['barthel', 'pfeiffer_spmsq', 'lawton_brody'],
    ];

    #[Test]
    public function tf_pfe_32_sin_slugs_ni_codigos_de_tipos_en_el_codigo(): void
    {
        $prohibidos = $this->prohibidos();
        $hallazgos = [];

        foreach ($this->ficheros(base_path()) as $relativa => $ruta) {
            $admitidos = self::EXCEPCIONES[$relativa] ?? [];
            foreach (file($ruta) ?: [] as $n => $linea) {
                foreach ($this->literalesProhibidos($linea, str_ends_with($relativa, '.blade.php'), $prohibidos) as $literal) {
                    if (! in_array($literal, $admitidos, true)) {
                        $hallazgos[] = "{$relativa}:".($n + 1)." «{$literal}»";
                    }
                }
            }
        }

        $this->assertSame([], $hallazgos, "Lógica atada a un tipo concreto:\n".implode("\n", $hallazgos));
    }

    /** [negativo] La búsqueda detecta una condición atada a un slug. */
    #[Test]
    public function tf_pfe_32_detecta_una_condicion_por_slug(): void
    {
        $prohibidos = ['piso', 'barthel'];

        $this->assertSame(['piso'], $this->literalesProhibidos("if (\$tipo->slug === 'piso') {", false, $prohibidos));
        $this->assertSame(['barthel'], $this->literalesProhibidos('@if($escala->codigo === "barthel")', true, $prohibidos));
        $this->assertSame([], $this->literalesProhibidos('<div class="piso-seccion">', true, $prohibidos));
    }

    /**
     * TF-PFE-38 — Un fichero nuevo, en ninguna lista, con una condición por un slug real se detecta, y
     * renombrarlo no rompe la búsqueda. Se escribe fuera del repositorio. [negativo]
     */
    #[Test]
    public function tf_pfe_38_recorre_el_codigo_y_no_una_lista(): void
    {
        $prohibidos = $this->prohibidos();
        $this->assertContains('asp_general', $prohibidos, 'El slug sale de la configuración, no de una lista del test.');

        $raiz = sys_get_temp_dir().'/sin-logica-'.uniqid();
        mkdir($raiz.'/Modules/Prueba/app/Services', 0777, true);
        file_put_contents($raiz.'/Modules/Prueba/app/Services/Nuevo.php', "<?php\nif (\$tipo->slug === 'asp_general') {\n}\n");

        try {
            $this->assertSame(['Modules/Prueba/app/Services/Nuevo.php' => ['asp_general']], $this->buscar($raiz, $prohibidos));

            rename($raiz.'/Modules/Prueba/app/Services/Nuevo.php', $raiz.'/Modules/Prueba/app/Services/Renombrado.php');
            $this->assertSame(['Modules/Prueba/app/Services/Renombrado.php' => ['asp_general']], $this->buscar($raiz, $prohibidos));
        } finally {
            @unlink($raiz.'/Modules/Prueba/app/Services/Renombrado.php');
            @unlink($raiz.'/Modules/Prueba/app/Services/Nuevo.php');
        }
    }

    /**
     * Slugs y códigos reales de tipos de centro, plan, ficha y escala.
     *
     * @return list<string>
     */
    private function prohibidos(): array
    {
        // Los tipos de centro que deja la instalación general. El `css_general` que se crea después lo piden
        // los tipos de plan de Madrid, que sin él fallan (separación de Madrid, tarea 1.4), y no es de la instalación
        $tiposCentro = TipoCentro::withoutGlobalScopes()->pluck('codigo');
        $this->tipoCentroId('css_general');
        $this->cargarPaqueteMadrid(['organizacion', 'tipos_centro', 'tipos_plan']);
        $this->seed([EscalaSeeder::class, FichaSociodemograficaSeeder::class]);

        return collect()
            ->merge($tiposCentro)
            ->merge(TipoPlan::withoutGlobalScopes()->pluck('slug'))
            ->merge(TipoEscala::withoutGlobalScopes()->pluck('codigo'))
            ->merge(TipoFicha::withoutGlobalScopes()->whereNotNull('codigo')->pluck('codigo'))
            // Los del servicio CIAM del paquete (tarea 2.9)
            ->merge(array_column(Yaml::parseFile(database_path('municipios/madrid/servicios/ciam/tipos_plan.yaml'))['tipos_plan'], 'slug'))
            ->merge(array_column(Yaml::parseFile(database_path('municipios/madrid/servicios/ciam/fichas.yaml'))['fichas'], 'codigo'))
            ->merge(array_column(Yaml::parseFile(database_path('municipios/madrid/servicios/ciam/escalas.yaml'))['escalas'], 'codigo'))
            ->filter()
            ->map(fn ($codigo) => mb_strtolower((string) $codigo))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Hallazgos en una raíz cualquiera, sin excepciones.
     *
     * @param list<string> $prohibidos
     *
     * @return array<string, list<string>>
     */
    private function buscar(string $raiz, array $prohibidos): array
    {
        $hallazgos = [];
        foreach ($this->ficheros($raiz) as $relativa => $ruta) {
            foreach (file($ruta) ?: [] as $linea) {
                foreach ($this->literalesProhibidos($linea, str_ends_with($relativa, '.blade.php'), $prohibidos) as $literal) {
                    $hallazgos[$relativa][] = $literal;
                }
            }
        }

        return $hallazgos;
    }

    /**
     * Ficheros PHP de código y vistas bajo la raíz, por su ruta relativa.
     *
     * @return array<string, string>
     */
    private function ficheros(string $raiz): array
    {
        $dirs = array_filter([
            $raiz.'/app',
            $raiz.'/resources/views',
            ...(glob($raiz.'/Modules/*/app') ?: []),
            ...(glob($raiz.'/Modules/*/resources/views') ?: []),
        ], 'is_dir');

        if ($dirs === []) {
            return [];
        }

        $ficheros = [];
        foreach ((new Finder)->files()->in($dirs)->name('*.php')->sortByName() as $fichero) {
            $ficheros[substr($fichero->getRealPath(), strlen((string) realpath($raiz)) + 1)] = $fichero->getRealPath();
        }

        return $ficheros;
    }

    /**
     * @param list<string> $prohibidos
     *
     * @return list<string>
     */
    private function literalesProhibidos(string $linea, bool $esBlade, array $prohibidos): array
    {
        if ($esBlade && ! preg_match('/@(if|elseif|php|unless|switch|case)\b|\bmatch\s*\(|===|!==|==|in_array/', $linea)) {
            return [];
        }

        preg_match_all('/([\'"])([^\'"\\\\]{1,40})\1/', $linea, $coincidencias);

        return array_values(array_filter(
            $coincidencias[2],
            fn (string $literal): bool => in_array(mb_strtolower($literal), $prohibidos, true),
        ));
    }
}
