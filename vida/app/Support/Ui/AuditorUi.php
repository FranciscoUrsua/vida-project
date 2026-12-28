<?php

namespace App\Support\Ui;

use App\Support\Ui\Reglas\CatalogoDeClases;
use App\Support\Ui\Reglas\ClasesEnUso;
use App\Support\Ui\Reglas\ClasesExigidas;
use App\Support\Ui\Reglas\EstilosDeVistas;
use App\Support\Ui\Reglas\FuentesDeClases;
use App\Support\Ui\Reglas\SinTailwind;
use App\Support\Ui\Reglas\TokensEnScss;
use RuntimeException;
use Symfony\Component\Finder\Finder;

/**
 * Auditor de estilos de las superficies operativa y pública.
 *
 * Comprueba que las vistas Blade y el SCSS propio usan solo Bootstrap, sin
 * estilos inventados ni clases huérfanas. Reglas:
 *
 * - R1: toda clase usada en una vista existe en el CSS compilado de su bundle
 *   (o es un gancho del catálogo). Dentro de un atributo de clase, cada `{{ }}`
 *   se resuelve en literales (también en ternarios y `??`) o en una llamada a
 *   un método `clases…()`; las clases de esos métodos salen de fuentes que
 *   implementan {@see FuenteClasesCss}, y todas las que declaran tienen que
 *   existir en el CSS del bundle operativo.
 * - R2: sin estilos inline salvo valores dinámicos; sin bloques `<style>`.
 * - R3: sin colores literales en Blade ni en SCSS (salvo ficheros de tokens) y
 *   sin `var(--…)` que no estén definidas.
 * - R4: toda clase propia definida en SCSS está en el catálogo, toda entrada del
 *   catálogo está definida, y ninguna sigue `pendiente`.
 * - R5: toda clase del catálogo se usa en alguna vista, clase PHP o JS.
 * - R6: ninguna entrada de Vite del ámbito carga Tailwind.
 * - R7: las clases exigidas (`clases_exigidas`) existen en el CSS compilado de
 *   su bundle. Protege lo que ninguna vista usa como literal, como la familia
 *   del color de tema `protected`, que desaparece sin error de Sass si se
 *   reordenan los imports de `_bootstrap-vida.scss`.
 *
 * Cada regla es una clase de `Reglas/`; se añade o se quita en las listas de abajo, que fijan también
 * el orden de la salida.
 *
 * No toca la base de datos. Necesita el CSS compilado (`npm run build`).
 *
 * @see docs/instrucciones-cli/2026-09-bootstrap-unico.md §3
 */
final class AuditorUi
{
    /** @var list<class-string<ReglaUi>> Se aplican siempre, también a un solo módulo. */
    private const REGLAS_DE_VISTAS = [EstilosDeVistas::class];

    /** @var list<class-string<ReglaUi>> Solo en la auditoría completa. */
    private const REGLAS_GLOBALES = [
        TokensEnScss::class,
        CatalogoDeClases::class,
        ClasesEnUso::class,
        SinTailwind::class,
        ClasesExigidas::class,
        FuentesDeClases::class,
    ];

    private string $base;

    /**
     * @param array<string, mixed> $config Configuración `ui-auditoria` (con `base` opcional).
     * @param array<string, array<string, string>> $catalogo Clases del catálogo: nombre => [tipo, estado, descripcion].
     */
    public function __construct(
        private readonly array $config,
        private readonly array $catalogo,
    ) {
        $this->base = rtrim((string) ($config['base'] ?? base_path()), '/');
    }

    /**
     * Ejecuta la auditoría completa o limitada a las vistas de un módulo.
     *
     * Con `$modulo` solo se aplican R1 a R3 sobre las vistas de ese módulo
     * (`app` para las de `resources/views`): R4 a R6 son globales.
     *
     * @param string|null $modulo Nombre del módulo o `app`.
     *
     * @return list<Infraccion>
     *
     * @throws RuntimeException Si falta el CSS compilado o el de Bootstrap.
     */
    public function auditar(?string $modulo = null): array
    {
        $contexto = $this->contexto($modulo);
        $reglas = $modulo === null ? [...self::REGLAS_DE_VISTAS, ...self::REGLAS_GLOBALES] : self::REGLAS_DE_VISTAS;

        return array_merge(...array_map(fn (string $regla) => (new $regla)->comprobar($contexto), $reglas));
    }

    /**
     * Clases propias (no Bootstrap) definidas en los parciales SCSS, con su fichero.
     *
     * Sirve para generar o revisar el catálogo.
     *
     * @return array<string, string> clase => fichero relativo
     *
     * @throws RuntimeException Si falta el CSS de Bootstrap.
     */
    public function clasesPropiasDefinidas(): array
    {
        $clases = array_map(fn (array $definicion) => $definicion[0], $this->clasesPropias($this->parcialesScss()));
        ksort($clases);

        return $clases;
    }

    /** @throws RuntimeException Si falta el CSS compilado o el de Bootstrap. */
    private function contexto(?string $modulo): ContextoAuditoria
    {
        [$clasesBundle, $variablesDefinidas] = $this->cssCompilado();
        $parciales = $this->parcialesScss();
        $clasesPropias = $this->clasesPropias($parciales);
        $vistas = $this->vistasDelAmbito();

        // Las variables definidas en estilos inline de cualquier vista cuentan como definidas.
        foreach ($vistas as $vista) {
            foreach (AnalisisTexto::atributos($vista['contenido'], 'style') as [$valor]) {
                foreach (AnalisisTexto::variablesDeclaradas($valor) as $variable) {
                    $variablesDefinidas[$variable] = true;
                }
            }
        }

        return new ContextoAuditoria(
            base: $this->base,
            config: $this->config,
            catalogo: $this->catalogo,
            vistas: $modulo === null ? $vistas : array_values(array_filter($vistas, fn (array $vista) => strcasecmp($vista['modulo'], $modulo) === 0)),
            clasesBundle: $clasesBundle,
            variablesDefinidas: $variablesDefinidas,
            parcialesScss: $parciales,
            clasesPropias: $clasesPropias,
        );
    }

    /**
     * @param array<string, string> $parciales
     *
     * @return array<string, array{0: string, 1: int}> clase => [fichero, línea]
     *
     * @throws RuntimeException Si falta el CSS de Bootstrap.
     */
    private function clasesPropias(array $parciales): array
    {
        $bootstrap = AnalisisTexto::clasesDeCss($this->leerObligatorio(
            (string) $this->config['bootstrap_css'],
            'No se encuentra el CSS de Bootstrap. Ejecuta `npm ci`.',
        ));

        return (new ClasesDeScss)->propias($parciales, $bootstrap);
    }

    /**
     * Lee el manifest de Vite y extrae clases y variables del CSS de cada bundle.
     *
     * @return array{0: array<string, array<string, true>>, 1: array<string, true>} clases por bundle y variables definidas
     *
     * @throws RuntimeException Si falta el manifest o el CSS de una entrada.
     */
    private function cssCompilado(): array
    {
        $manifest = json_decode($this->leerObligatorio(
            (string) $this->config['manifest'],
            'No hay CSS compilado: ejecuta `npm run build` antes de `ui:auditar`.',
        ), true);

        $clasesBundle = [];
        $variablesDefinidas = [];

        foreach ($this->config['bundles'] as $nombre => $bundle) {
            $fichero = $manifest[$bundle['entrada']]['file'] ?? null;
            if ($fichero === null) {
                throw new RuntimeException("El manifest no tiene la entrada {$bundle['entrada']}: ejecuta `npm run build`.");
            }
            $css = $this->leerObligatorio(
                dirname((string) $this->config['manifest']).'/'.$fichero,
                "Falta el CSS compilado de {$bundle['entrada']}: ejecuta `npm run build`.",
            );
            $clasesBundle[$nombre] = AnalisisTexto::clasesDeCss($css);
            foreach (AnalisisTexto::variablesDeclaradas($css) as $variable) {
                $variablesDefinidas[$variable] = true;
            }
        }

        return [$clasesBundle, $variablesDefinidas];
    }

    /**
     * Vistas Blade del ámbito, con su bundle y su módulo.
     *
     * @return list<array{ruta: string, contenido: string, bundle: string, modulo: string}>
     */
    private function vistasDelAmbito(): array
    {
        $vistas = [];
        foreach ($this->config['directorios_vistas'] as $directorio) {
            if (! is_dir("{$this->base}/{$directorio}")) {
                continue;
            }
            $finder = (new Finder)->files()->in("{$this->base}/{$directorio}")->name('*.blade.php')->sortByName();
            foreach ($finder as $fichero) {
                $relativa = $directorio.'/'.str_replace('\\', '/', $fichero->getRelativePathname());
                if (AnalisisTexto::encaja($relativa, $this->config['excluir'])) {
                    continue;
                }
                $bundle = $this->bundleDe($relativa);
                if ($bundle === null) {
                    continue;
                }
                $vistas[] = [
                    'ruta' => $relativa,
                    'contenido' => $fichero->getContents(),
                    'bundle' => $bundle,
                    'modulo' => preg_match('#^Modules/([^/]+)/#', $relativa, $m) ? $m[1] : 'app',
                ];
            }
        }

        return $vistas;
    }

    /** Primer bundle cuyo patrón de vistas encaja con la ruta. */
    private function bundleDe(string $relativa): ?string
    {
        foreach ($this->config['bundles'] as $nombre => $bundle) {
            if (AnalisisTexto::encaja($relativa, $bundle['vistas'])) {
                return $nombre;
            }
        }

        return null;
    }

    /**
     * Parciales SCSS propios (`_*.scss`), con ruta relativa.
     *
     * @return array<string, string> ruta relativa => contenido
     */
    private function parcialesScss(): array
    {
        $directorio = (string) $this->config['scss'];
        $parciales = [];
        foreach (glob("{$this->base}/{$directorio}/_*.scss") ?: [] as $fichero) {
            $parciales[$directorio.'/'.basename($fichero)] = (string) file_get_contents($fichero);
        }
        ksort($parciales);

        return $parciales;
    }

    /**
     * Lee un fichero relativo a la base o lanza una excepción con `$mensaje`.
     *
     * @throws RuntimeException
     */
    private function leerObligatorio(string $relativa, string $mensaje): string
    {
        $ruta = "{$this->base}/{$relativa}";
        if (! is_file($ruta)) {
            throw new RuntimeException($mensaje);
        }

        return (string) file_get_contents($ruta);
    }
}
