<?php

namespace Tests\Feature\Arquitectura;

use Database\Seeders\DatosInicialesSeeder;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * TF-MUN-23 — Nada de Madrid fuera de su paquete: el núcleo no nombra el municipio, sus códigos ni
 * sus servicios (separación del municipio, tarea 3.8; E.11 de la auditoría). Lo de Madrid vive en
 * `database/municipios/madrid/`, `app/Municipios/Madrid/` y `config/municipios/`.
 *
 * Recorre `app/`, `Modules/*\/app`, `Modules/*\/resources`, `resources/`, `config/`, `routes/`, los
 * seeders de los módulos y los del camino general (`DatosInicialesSeeder` y los que llama). Los de
 * desarrollo de Madrid están en `database/seeders/Municipios/Madrid/`, fuera del recorrido, igual
 * que los mundos de demo, `UoSeeder` y las migraciones ya aplicadas (no se tocan).
 *
 * Tiene su propio recorrido de ficheros: el de `SinLogicaEspecificaTest` es privado y mira otras
 * carpetas (la instrucción pide no fusionarlos ahora).
 */
class SinDatosMunicipalesEnNucleoTest extends TestCase
{
    /**
     * Literales prohibidos, en minúsculas y sin distinguir mayúsculas. «madrid» cubre «madrid.es» y «Línea
     * Madrid». «CIAM», que se busca como palabra, se añadió con la tarea 4.8 (CIAM-8).
     */
    private const LITERALES = ['28079', 'madrid.es', 'vallecas', 'entrevías', 'entrevias', 'samur', 'línea madrid', 'madrid'];

    /** Carpetas del paquete de Madrid, fuera del recorrido. Las únicas que se excluyen enteras. */
    private const CARPETAS_DEL_PAQUETE = ['app/Municipios/Madrid/', 'config/municipios/'];

    /**
     * Ficheros admitidos, cada uno con su motivo. Solo puede bajar.
     *
     * @var array<string, string>
     */
    private const EXCEPCIONES = [
        // TER-13 (tarea 4.5): simuladores de tests y demo con direcciones inventadas de Madrid
        'app/Services/Geocodificacion/Adaptadores/MockGeocodificador.php' => 'simulador del geocodificador (TER-13)',
        'Modules/Ciudadania/app/Services/Padron/Conectores/Mock/HabitantesInventados.php' => 'simulador del padrón (TER-13)',
        // L9, domicilios del simulador del padrón (TER-13). El conector ePob ya está en app/Municipios/Madrid/ (tarea 4.2)
        'config/padron.php' => 'simulador del padrón (TER-13)',
    ];

    /**
     * Texto que se quita de cada línea antes de buscar: el nombre de un documento del proyecto, que
     * no es un dato del municipio y no se puede renombrar desde aquí.
     */
    private const REFERENCIAS_A_DOCUMENTOS = ['docs/instrucciones-cli/2026-11-callejero-madrid.md'];

    #[Test]
    public function tf_mun_23_nada_de_madrid_fuera_del_paquete(): void
    {
        $hallazgos = [];
        foreach ($this->ficheros() as $relativa => $ruta) {
            if (isset(self::EXCEPCIONES[$relativa])) {
                continue;
            }
            foreach (file($ruta) ?: [] as $n => $linea) {
                foreach ($this->literalesEn($linea) as $literal) {
                    $hallazgos[] = "{$relativa}:".($n + 1)." «{$literal}»";
                }
            }
        }

        $this->assertSame([], $hallazgos, "Datos de Madrid fuera de su paquete:\n".implode("\n", $hallazgos));
    }

    /** Las excepciones siguen existiendo: una que sobra se retira de la lista. */
    #[Test]
    public function tf_mun_23_las_excepciones_existen(): void
    {
        foreach (array_keys(self::EXCEPCIONES) as $relativa) {
            $this->assertFileExists(base_path($relativa), "La excepción {$relativa} sobra: retírala.");
        }
    }

    /** TF-MUN-23 [negativo] — El escáner detecta cada literal, y no la línea de ejemplo de un PHPDoc. */
    #[Test]
    public function tf_mun_23_el_escaner_detecta_cada_literal(): void
    {
        $this->assertContains('28079', $this->literalesEn("\$prefijo = '28079';"));
        $this->assertContains('madrid.es', $this->literalesEn("'email' => 'albergue@madrid.es',"));
        $this->assertContains('vallecas', $this->literalesEn('placeholder="CSS Vallecas"'));
        $this->assertContains('entrevías', $this->literalesEn('// Barrio de Entrevías'));
        $this->assertContains('entrevias', $this->literalesEn("'barrio' => 'ENTREVIAS',"));
        $this->assertContains('samur', $this->literalesEn("'nombre' => 'SAMUR Social',"));
        $this->assertContains('línea madrid', $this->literalesEn('Llame a Línea Madrid'));
        $this->assertContains('madrid', $this->literalesEn("municipio: 'MADRID',"));
        $this->assertContains('ciam', $this->literalesEn(' * (p. ej. el PIA en el CIAM)'));
        $this->assertSame([], $this->literalesEn('use Modules\\Ciudadania\\Models\\UnidadConvivenciaMiembro;'));

        $this->assertSame([], $this->literalesEn(' * @property string $codigo_ine Código de 10 dígitos, ej: 2807921028.'));
        $this->assertSame([], $this->literalesEn(' * @see docs/instrucciones-cli/2026-11-callejero-madrid.md'));
        $this->assertSame(['madrid'], $this->literalesEn(' * @see docs/instrucciones-cli/2026-11-callejero-madrid.md, para Madrid'));
        // «ej:» solo vale en un comentario: en el código, el literal se detecta
        $this->assertSame(['samur'], $this->literalesEn("->helperText('Ej: samur-social')"));
    }

    /** El recorrido incluye los seeders del camino general y deja fuera las carpetas del paquete. */
    #[Test]
    public function tf_mun_23_el_recorrido_cubre_lo_que_dice(): void
    {
        $ficheros = array_keys($this->ficheros());

        $this->assertContains('database/seeders/DatosInicialesSeeder.php', $ficheros);
        $this->assertContains('database/seeders/PermisosSeeder.php', $ficheros);
        $this->assertContains('Modules/Organizacion/database/seeders/OrganizacionSeeder.php', $ficheros);
        $this->assertContains('routes/console.php', $ficheros);
        $this->assertContains('Modules/Ciudadania/resources/views/livewire/domicilio-callejero.blade.php', $ficheros);
        $this->assertNotContains('app/Municipios/Madrid/Callejero/ImportadorCallejeroMadrid.php', $ficheros);
        $this->assertNotContains('config/municipios/madrid.php', $ficheros);
        $this->assertNotContains('database/seeders/Municipios/Madrid/CentroSeeder.php', $ficheros);
    }

    /** @return list<string> */
    private function literalesEn(string $linea): array
    {
        foreach (self::REFERENCIAS_A_DOCUMENTOS as $documento) {
            $linea = str_replace($documento, '', $linea);
        }
        // Línea de ejemplo de un PHPDoc o comentario
        if (preg_match('#^\s*(\*|//)#', $linea) === 1 && preg_match('/\bej:/iu', $linea) === 1) {
            return [];
        }
        $texto = mb_strtolower($linea);
        $encontrados = array_values(array_filter(self::LITERALES, fn (string $literal) => str_contains($texto, $literal)));
        // «CIAM» como palabra: la subcadena está en `ConvivenciaMiembro` o `CompetenciaMunicipal`
        if (preg_match('/\bciam\b/u', $texto) === 1) {
            $encontrados[] = 'ciam';
        }

        return $encontrados;
    }

    /** @return array<string, string> ruta relativa a `vida/` => ruta absoluta */
    private function ficheros(): array
    {
        $base = base_path();
        $carpetas = array_merge(
            [$base.'/app', $base.'/resources', $base.'/config', $base.'/routes'],
            glob($base.'/Modules/*/app', GLOB_ONLYDIR) ?: [],
            glob($base.'/Modules/*/resources', GLOB_ONLYDIR) ?: [],
            glob($base.'/Modules/*/database/seeders', GLOB_ONLYDIR) ?: [],
        );

        $ficheros = [];
        foreach ((new Finder)->files()->in($carpetas)->name(['*.php', '*.js', '*.ts', '*.css', '*.scss', '*.json', '*.yaml', '*.yml', '*.csv', '*.txt', '*.html', '*.svg']) as $fichero) {
            $ficheros[$this->relativa($fichero->getRealPath())] = $fichero->getRealPath();
        }
        foreach ($this->seedersDelCaminoGeneral() as $ruta) {
            $ficheros[$this->relativa($ruta)] = $ruta;
        }

        $ficheros = array_filter($ficheros, function (string $ruta, string $relativa) {
            foreach (self::CARPETAS_DEL_PAQUETE as $carpeta) {
                if (str_starts_with($relativa, $carpeta)) {
                    return false;
                }
            }

            return true;
        }, ARRAY_FILTER_USE_BOTH);
        ksort($ficheros);

        return $ficheros;
    }

    /**
     * `DatosInicialesSeeder` y los seeders que llama, por las clases que nombra.
     *
     * @return list<string>
     */
    private function seedersDelCaminoGeneral(): array
    {
        $principal = (string) (new ReflectionClass(DatosInicialesSeeder::class))->getFileName();
        $rutas = [$principal];
        $codigo = (string) file_get_contents($principal);
        preg_match_all('/^use ([\\\\\w]+Seeder);$/m', $codigo, $usos);
        $porNombre = [];
        foreach ($usos[1] as $clase) {
            $porNombre[class_basename($clase)] = $clase;
        }
        preg_match_all('/\b(\w+Seeder)::class/', $codigo, $llamadas);
        foreach (array_unique($llamadas[1]) as $nombre) {
            $clase = $porNombre[$nombre] ?? 'Database\\Seeders\\'.$nombre;
            if (class_exists($clase)) {
                $rutas[] = (string) (new ReflectionClass($clase))->getFileName();
            }
        }

        return $rutas;
    }

    private function relativa(string $ruta): string
    {
        return ltrim(str_replace(base_path(), '', $ruta), '/');
    }
}
