<?php

namespace App\Services\Catalogos\Normalizacion;

use App\Services\Catalogos\CargaCatalogosOficiales;
use Collator;
use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Convierte los ficheros oficiales de `database/data/catalogos/fuentes/` en los CSV
 * normalizados que carga `CargaCatalogosOficiales` (bloque A de la ficha sociodemográfica).
 *
 * Regla de los datos oficiales: todo valor sale de un fichero descargado; aquí no se
 * escribe ninguna lista de países, idiomas o niveles a mano. Lo único que decide este
 * código es qué columnas se toman y cómo se agrupan, y eso está comentado en cada método.
 *
 * Lo usa `php artisan catalogos:normalizar`; no se ejecuta al desplegar.
 */
class NormalizadorCatalogos
{
    /** Eurostat usa sus propios códigos donde difieren de ISO 3166-1 alfa-2. */
    private const EUROSTAT_A_ISO2 = ['EL' => 'GR'];

    /** @var array<string, array<string, string>> Manifiesto de `fuentes/fuentes.json`. */
    private array $manifiesto;

    /**
     * @param string $fuentes Carpeta de los ficheros originales y de `fuentes.json`.
     *
     * @throws RuntimeException Si falta el manifiesto.
     */
    public function __construct(private readonly string $fuentes)
    {
        $ruta = $this->ruta('fuentes.json');
        $this->manifiesto = json_decode((string) file_get_contents($ruta), true)
            ?? throw new RuntimeException("{$ruta} no es JSON válido.");
    }

    /**
     * Países: tabla en español de M49 (clave ISO alfa-3) con la marca UE de Eurostat y el
     * código estándar del INE.
     *
     * Dos filas no salen de M49, que no las recoge: Taiwán, de la correspondencia del INE con
     * ISO 3166-1, y Kosovo (`XKX`, `especial = true`), de la tabla de países de la Oficina de
     * Publicaciones de la UE. Sus datos sin fuente (región, código M49, INE de Kosovo) quedan
     * sin rellenar. Las claves `XXA`, `XXB`, `XXC` y `XXX` de la OACI no se cargan (DS-2026-12-29-03).
     *
     * @return list<array{clave: string, etiqueta: string, orden: int, atributos: array<string, mixed>, equivalencias: array<string, mixed>, fuente: string}>
     *
     * @throws RuntimeException Si la tabla no aparece o un código de Eurostat no está en M49.
     */
    public function paises(): array
    {
        $ue = $this->estadosMiembrosUe();
        $ine = $this->codigosIne();
        $filas = [];

        foreach ($this->tablaM49() as $pais) {
            $iso2 = $pais['ISO-alpha2 Code'];
            $filas[] = [
                'clave' => $pais['ISO-alpha3 Code'],
                'etiqueta' => $pais['Country or Area'],
                'orden' => 0,
                'atributos' => array_filter([
                    'region' => $pais['Region Name'],
                    'region_m49' => $pais['Region Code'],
                    'subregion' => $pais['Sub-region Name'],
                    'subregion_m49' => $pais['Sub-region Code'],
                    'region_intermedia' => $pais['Intermediate Region Name'],
                    'region_intermedia_m49' => $pais['Intermediate Region Code'],
                ], fn (string $v) => $v !== '') + ['ue' => in_array($iso2, $ue, true)],
                // `hsu` queda vacía hasta tener su fuente (BACKLOG)
                'equivalencias' => [
                    'iso2' => $iso2,
                    'm49' => $pais['M49 Code'],
                    'ine' => $this->codigoIne($ine, $pais['ISO-alpha3 Code'], $pais['M49 Code']),
                    'hsu' => null,
                ],
                'fuente' => $this->fuente('m49_overview.html'),
            ];
        }

        $filas[] = $this->taiwan($ine);
        $filas[] = $this->kosovo();

        $faltan = array_diff($ue, array_column(array_column($filas, 'equivalencias'), 'iso2'));
        if ($faltan !== []) {
            throw new RuntimeException('Estados de la UE de Eurostat que no están en M49: '.implode(', ', $faltan));
        }

        $filas = $this->ordenarPorEtiqueta($filas);

        return array_merge($filas, $this->sinNacionalidad(count($filas)));
    }

    /**
     * Niveles de formación alcanzados: CNED-A 2014 con su correspondencia CINE-A 2011.
     *
     * La clave es el código de dos cifras (el nivel más detallado). `agrupacion` es el
     * nivel de una cifra y `etapa`, la letra (A, B, C) de la propia CNED.
     *
     * @return list<array{clave: string, etiqueta: string, orden: int, atributos: array<string, mixed>, equivalencias: array<string, mixed>, fuente: string}>
     *
     * @throws RuntimeException Si falta la correspondencia de algún nivel.
     */
    public function nivelesEstudios(): array
    {
        $lector = new LectorXlsx;
        $cine = [];
        foreach ($lector->filas($this->ruta('CORR_CNED14_CINE11_A.xls')) as $fila) {
            if (preg_match('/^\d{3}$/', trim($fila[0] ?? '')) && preg_match('/^\d{2}$/', trim($fila[1] ?? ''))) {
                $cine[trim($fila[1])] = trim($fila[0]);
            }
        }

        $filas = [];
        $etapa = null;
        $agrupacion = null;
        foreach ($lector->filas($this->ruta('CNED14_A_estr.xls')) as $fila) {
            $codigo = trim($fila[0] ?? '');
            $texto = trim(preg_replace('/\s+/', ' ', $fila[1] ?? ''));

            if (preg_match('/^[A-C]$/', $codigo)) {
                $etapa = $codigo;
            } elseif (preg_match('/^\d$/', $codigo)) {
                $agrupacion = $codigo;
            } elseif (preg_match('/^\d{2}$/', $codigo)) {
                $filas[] = [
                    'clave' => $codigo,
                    'etiqueta' => $texto,
                    'orden' => count($filas) + 1,
                    'atributos' => ['agrupacion' => $agrupacion, 'etapa' => $etapa],
                    'equivalencias' => ['cine2011' => $cine[$codigo] ?? throw new RuntimeException("CNED {$codigo} sin correspondencia CINE-2011.")],
                    'fuente' => $this->fuente('CNED14_A_estr.xls'),
                ];
            }
        }

        return $filas;
    }

    /**
     * Situación de actividad autopercibida de la EPA (decisión del 26 nov 2026, en lugar de AOI).
     *
     * Une las dos variables del diseño de registro: SIDAC (activos: trabajando, buscando
     * empleo) y SIDI (inactivos), sin el código 00 de SIDI («no sabe / no refiere»), que
     * aquí cubre «No desea contestar». Las claves llevan el nombre de la variable como
     * prefijo para que no choquen (SIDAC-1, SIDI-01). `grupo`: SIDAC 1 → ocupado,
     * SIDAC 2 → parado, SIDI → inactivo, según la definición de cada variable.
     *
     * @return list<array{clave: string, etiqueta: string, orden: int, atributos: array<string, mixed>, equivalencias: array<string, mixed>, fuente: string}>
     *
     * @throws RuntimeException Si no aparecen las tablas TSIDAC o TSID.
     */
    public function situacionesLaborales(): array
    {
        $filasHoja = (new LectorXlsx)->filas($this->ruta('dr_EPA_2026.xlsx'), 'Tablas1');
        $grupoSidac = ['1' => 'ocupado', '2' => 'parado'];
        $filas = [];

        foreach ($this->tablaEpa($filasHoja, 'TSIDAC') as $codigo => $texto) {
            $filas[] = $this->situacion("SIDAC-{$codigo}", $texto, count($filas) + 1, $grupoSidac[$codigo] ?? 'ocupado', 'SIDAC', $codigo);
        }
        foreach ($this->tablaEpa($filasHoja, 'TSID') as $codigo => $texto) {
            if ($codigo !== '00') {
                $filas[] = $this->situacion("SIDI-{$codigo}", $texto, count($filas) + 1, 'inactivo', 'SIDI', $codigo);
            }
        }

        return $filas;
    }

    /**
     * Idiomas vivos de ISO 639 con nombre en español.
     *
     * Del fichero de SIL se toman las lenguas individuales y macrolenguas vivas que tienen
     * código ISO 639-1 o 639-2, y además las lenguas de signos vivas que solo tienen código
     * 639-3 (DS-2026-12-29-02). Clave: 639-1 si existe; si no, 639-2 (terminológico); si no, 639-3.
     * Nombre: CLDR `es` (con mayúscula inicial); en las lenguas de signos, si CLDR no lo tiene,
     * el de la tabla de idiomas de la UE; en último término, el nombre de referencia de SIL,
     * en inglés, con `atributos.nombre_es = false`.
     *
     * @return list<array{clave: string, etiqueta: string, orden: int, atributos: array<string, mixed>, equivalencias: array<string, mixed>, fuente: string}>
     */
    public function idiomas(): array
    {
        $cldr = json_decode((string) file_get_contents($this->ruta('cldr_es_languages.json')), true);
        $nombres = $cldr['main']['es']['localeDisplayNames']['languages'] ?? [];
        $signos = array_flip($this->lenguasDeSignos());
        $nombresSignos = $this->nombresUeLenguasDeSignos();

        $lineas = preg_split('/\R/', trim((string) file_get_contents($this->ruta('iso-639-3.tab'))));
        $cabecera = explode("\t", array_shift($lineas));
        $filas = [];

        foreach ($lineas as $linea) {
            $l = array_combine($cabecera, array_pad(explode("\t", $linea), count($cabecera), ''));
            $parte2 = $l['Part2t'] ?: $l['Part2b'];
            $deSignos = isset($signos[$l['Id']]);
            // I = individual, M = macrolengua; L = viva
            if (! in_array($l['Scope'], ['I', 'M'], true) || $l['Language_Type'] !== 'L' || ($l['Part1'] === '' && $parte2 === '' && ! $deSignos)) {
                continue;
            }

            $clave = $l['Part1'] ?: $parte2 ?: $l['Id'];
            $nombreUe = $deSignos ? ($nombresSignos[$l['Id']] ?? null) : null;
            $nombre = $nombres[$clave] ?? $nombres[$l['Id']] ?? $nombreUe;

            $filas[] = [
                'clave' => $clave,
                'etiqueta' => $nombre !== null ? mb_strtoupper(mb_substr($nombre, 0, 1)).mb_substr($nombre, 1) : $l['Ref_Name'],
                'orden' => 0,
                'atributos' => ['macrolengua' => $l['Scope'] === 'M', 'nombre_es' => $nombre !== null]
                    + ($deSignos ? ['lengua_signos' => true] : []),
                'equivalencias' => array_filter([
                    'iso639_1' => $l['Part1'],
                    'iso639_2' => $parte2,
                    'iso639_2b' => $l['Part2b'] !== $parte2 ? $l['Part2b'] : '',
                    'iso639_3' => $l['Id'],
                ], fn (string $v) => $v !== ''),
                'fuente' => $deSignos
                    ? $this->fuente('iana_language_subtag_registry.txt').($nombreUe !== null ? ' + '.$this->fuente('eu_language_lenguas_signos.zip') : '')
                    : $this->fuente('iso-639-3.tab'),
            ];
        }

        return $this->ordenarPorEtiqueta($filas);
    }

    /**
     * Escribe un CSV normalizado con el formato de `CargaCatalogosOficiales`.
     *
     * @param string $destino Ruta del CSV.
     * @param list<array{clave: string, etiqueta: string, orden: int, atributos: array<string, mixed>, equivalencias: array<string, mixed>, fuente: string}> $filas
     */
    public function escribir(string $destino, array $filas): void
    {
        $json = fn (array $valor): string => json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $manejador = fopen($destino, 'w');
        fputcsv($manejador, CargaCatalogosOficiales::CABECERA, ';', '"', '');
        foreach ($filas as $fila) {
            fputcsv($manejador, [
                $fila['clave'], $fila['etiqueta'], $fila['orden'],
                $json($fila['atributos']), $json($fila['equivalencias']), $fila['fuente'],
            ], ';', '"', '');
        }
        fclose($manejador);
    }

    /**
     * Correspondencia del INE entre su código estándar de países y territorios e ISO 3166-1.
     *
     * @return array<string, array{nombre: string, ine: string, iso2: string, numerico: string}> Por código ISO alfa-3.
     *
     * @throws RuntimeException Si la hoja no tiene las columnas esperadas o repite un código.
     */
    private function codigosIne(): array
    {
        $fichero = 'Correspondencia_INEPyT_ISO3166-1.xlsx';
        $hoja = (new LectorXlsx)->filas($this->ruta($fichero), 'Correspond_INEPyT_ISO3166-1');
        $columnas = ['País o Territorio', 'Estándar_INE', 'ISO3166-1_alpha2', 'ISO3166-1_alpha3', 'ISO3166-1_num'];
        if (array_map(trim(...), array_shift($hoja) ?? []) !== $columnas) {
            throw new RuntimeException("{$fichero}: la cabecera no es la esperada.");
        }

        $codigos = [];
        foreach ($hoja as $fila) {
            [$nombre, $ine, $iso2, $iso3, $numerico] = array_map(trim(...), array_pad($fila, 5, ''));
            // Antillas Neerlandesas conserva código del INE, pero ya no tiene código ISO
            if ($iso3 === '') {
                continue;
            }
            if (isset($codigos[$iso3])) {
                throw new RuntimeException("{$fichero}: el código {$iso3} aparece dos veces.");
            }
            $codigos[$iso3] = ['nombre' => $nombre, 'ine' => $ine, 'iso2' => $iso2, 'numerico' => str_pad($numerico, 3, '0', STR_PAD_LEFT)];
        }

        return $codigos;
    }

    /**
     * Código del INE de un país, solo si coinciden el alfa-3 y el numérico.
     *
     * No se exige el alfa-2 porque el fichero del INE lo trae mal en Niue (`UN` por `NU`).
     *
     * @param array<string, array{nombre: string, ine: string, iso2: string, numerico: string}> $ine
     *
     * @return string|null Nulo si el INE no recoge el territorio.
     *
     * @throws RuntimeException Si el alfa-3 coincide y el numérico no.
     */
    private function codigoIne(array $ine, string $iso3, string $numerico): ?string
    {
        if (! isset($ine[$iso3])) {
            return null;
        }
        if ($ine[$iso3]['numerico'] !== $numerico) {
            throw new RuntimeException("El INE y M49 no coinciden en el código numérico de {$iso3}.");
        }

        return $ine[$iso3]['ine'];
    }

    /**
     * Taiwán, que M49 no publica, según la correspondencia del INE.
     *
     * @param array<string, array{nombre: string, ine: string, iso2: string, numerico: string}> $ine
     *
     * @return array{clave: string, etiqueta: string, orden: int, atributos: array<string, mixed>, equivalencias: array<string, mixed>, fuente: string}
     *
     * @throws RuntimeException Si el fichero del INE no lo recoge.
     */
    private function taiwan(array $ine): array
    {
        $fila = $ine['TWN'] ?? throw new RuntimeException('La correspondencia del INE no tiene TWN.');

        return [
            'clave' => 'TWN',
            'etiqueta' => $fila['nombre'],
            'orden' => 0,
            'atributos' => ['ue' => false],
            'equivalencias' => ['iso2' => $fila['iso2'], 'm49' => null, 'ine' => $fila['ine'], 'hsu' => null],
            'fuente' => $this->fuente('Correspondencia_INEPyT_ISO3166-1.xlsx'),
        ];
    }

    /**
     * Kosovo, sin código ISO 3166-1, con la clave `XKX` de la Oficina de Publicaciones de la UE.
     *
     * El Doc 9303 de la OACI usa otra (`RKS`). La etiqueta es la alternativa en español de la
     * tabla: la preferente («Kosovo*») lleva la llamada a una nota.
     *
     * @return array{clave: string, etiqueta: string, orden: int, atributos: array<string, mixed>, equivalencias: array<string, mixed>, fuente: string}
     *
     * @throws RuntimeException Si el fichero no tiene el código o la etiqueta en español.
     */
    private function kosovo(): array
    {
        $rdf = $this->rdf((string) file_get_contents($this->ruta('eu_country_XKX.xml')));
        $clave = $rdf->evaluate('string(//dc:identifier)');
        $etiqueta = $rdf->evaluate('string(//skos:altLabel[@xml:lang="es"])');
        if ($clave !== 'XKX' || $etiqueta === '') {
            throw new RuntimeException('eu_country_XKX.xml no tiene el código XKX con su nombre en español.');
        }

        return [
            'clave' => $clave,
            'etiqueta' => $etiqueta,
            'orden' => 0,
            'atributos' => ['especial' => true, 'ue' => false],
            'equivalencias' => ['iso2' => null, 'm49' => null, 'ine' => null, 'hsu' => null],
            'fuente' => $this->fuente('eu_country_XKX.xml'),
        ];
    }

    /**
     * Claves de la OACI para personas sin nacionalidad definida, detrás de los países (DS-2026-12-29-03).
     *
     * Van restringidas: solo se ofrecen en los campos de ficha que admiten el motivo `sin_nacionalidad`.
     *
     * @param int $ultimo Orden del último país.
     *
     * @return list<array{clave: string, etiqueta: string, orden: int, atributos: array<string, mixed>, equivalencias: array<string, mixed>, fuente: string}>
     *
     * @throws RuntimeException Si una línea no tiene las tres columnas.
     */
    private function sinNacionalidad(int $ultimo): array
    {
        $fichero = 'oaci_9303_p3_sin_nacionalidad.csv';
        $lineas = file($this->ruta($fichero), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $filas = [];

        foreach (array_slice($lineas, 1) as $linea) {
            $columnas = str_getcsv($linea, ';', '"', '');
            if (count($columnas) !== 3) {
                throw new RuntimeException("{$fichero} tiene una línea sin sus tres columnas: {$linea}");
            }

            $filas[] = [
                'clave' => (string) $columnas[0],
                'etiqueta' => (string) $columnas[1],
                'orden' => ++$ultimo,
                'atributos' => ['restringido' => 'sin_nacionalidad', 'ue' => false],
                'equivalencias' => ['iso2' => null, 'm49' => null, 'ine' => null, 'hsu' => null],
                'fuente' => $this->fuente($fichero),
            ];
        }

        return $filas;
    }

    /**
     * Códigos ISO 639-3 que el registro de IANA clasifica como lengua de signos.
     *
     * RFC 5646 (§2.2.2) registra cada lengua de signos como `extlang` con el prefijo `sgn`:
     * es la clasificación oficial, y no depende del nombre de la lengua (Auslan, Vlaamse Gebarentaal).
     *
     * @return non-empty-list<string>
     *
     * @throws RuntimeException Si el registro no tiene ninguna.
     */
    private function lenguasDeSignos(): array
    {
        $codigos = [];
        foreach (explode('%%', (string) file_get_contents($this->ruta('iana_language_subtag_registry.txt'))) as $registro) {
            if (preg_match('/^Type: extlang$/m', $registro) && preg_match('/^Prefix: sgn$/m', $registro)
                && preg_match('/^Subtag: ([a-z]{3})$/m', $registro, $codigo)) {
                $codigos[] = $codigo[1];
            }
        }

        return $codigos !== [] ? $codigos : throw new RuntimeException('El registro de IANA no tiene lenguas de signos.');
    }

    /**
     * Nombres en español de las lenguas de signos en la tabla de idiomas de la UE.
     *
     * @return array<string, string> Por código ISO 639-3; sin las que no tienen nombre en español.
     *
     * @throws RuntimeException Si el ZIP con las respuestas originales no se puede leer.
     */
    private function nombresUeLenguasDeSignos(): array
    {
        $zip = new ZipArchive;
        if ($zip->open($this->ruta('eu_language_lenguas_signos.zip')) !== true) {
            throw new RuntimeException('eu_language_lenguas_signos.zip no se puede leer.');
        }

        $nombres = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $rdf = $this->rdf((string) $zip->getFromIndex($i));
            $nombre = $rdf->evaluate('string(//skos:prefLabel[@xml:lang="es"])');
            if ($nombre !== '') {
                $nombres[strtolower($rdf->evaluate('string(//dc:identifier)'))] = $nombre;
            }
        }
        $zip->close();

        return $nombres;
    }

    /** @throws RuntimeException Si el contenido no es XML. */
    private function rdf(string $contenido): DOMXPath
    {
        $dom = new DOMDocument;
        if (! @$dom->loadXML($contenido)) {
            throw new RuntimeException('Una tabla de autoridad de la UE no es XML válido.');
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('dc', 'http://purl.org/dc/elements/1.1/');
        $xpath->registerNamespace('skos', 'http://www.w3.org/2004/02/skos/core#');

        return $xpath;
    }

    /**
     * Filas de la tabla en español de M49, por nombre de columna (cabecera en inglés).
     *
     * @return list<array<string, string>>
     *
     * @throws RuntimeException Si la página no contiene la tabla en español.
     */
    private function tablaM49(): array
    {
        $dom = new DOMDocument;
        // La página no es XHTML estricta: se silencian los avisos del parser
        @$dom->loadHTML('<?xml encoding="UTF-8">'.file_get_contents($this->ruta('m49_overview.html')));
        $tabla = (new DOMXPath($dom))->query('//table[@id="downloadTableES"]')->item(0);
        if (! $tabla instanceof DOMElement) {
            throw new RuntimeException('m49_overview.html no contiene la tabla downloadTableES.');
        }

        $cabecera = [];
        $filas = [];
        foreach ($tabla->getElementsByTagName('tr') as $tr) {
            $celdas = [];
            foreach ($tr->childNodes as $nodo) {
                if (in_array($nodo->nodeName, ['td', 'th'], true)) {
                    $celdas[] = trim($nodo->textContent);
                }
            }
            if ($cabecera === []) {
                $cabecera = $celdas;

                continue;
            }
            $filas[] = array_combine($cabecera, array_pad(array_slice($celdas, 0, count($cabecera)), count($cabecera), ''));
        }

        return $filas;
    }

    /**
     * Códigos ISO alfa-2 de los Estados miembros según el glosario de Eurostat.
     *
     * @return list<string>
     *
     * @throws RuntimeException Si no se encuentra el bloque de la UE.
     */
    private function estadosMiembrosUe(): array
    {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.file_get_contents($this->ruta('eurostat_glossary_country_codes.html')));
        $texto = preg_replace('/\s+/', ' ', $dom->textContent);

        // Tabla de la UE: «European Union (EU)» seguido directamente de «País (XX)», hasta el
        // bloque de la AELC. La primera mención de «European Union (EU)» es la introducción.
        if (! preg_match('/European Union \(EU\) ((?:[^()]+ \([A-Z]{2}\) )+)European Free Trade Association/', $texto, $bloque)) {
            throw new RuntimeException('El glosario de Eurostat no tiene el bloque de la UE.');
        }
        preg_match_all('/\(([A-Z]{2})\)/', $bloque[1], $codigos);

        if ($codigos[1] === []) {
            throw new RuntimeException('El bloque de la UE del glosario de Eurostat no tiene códigos.');
        }

        return array_map(fn (string $c) => self::EUROSTAT_A_ISO2[$c] ?? $c, $codigos[1]);
    }

    /**
     * Códigos y descripciones de una tabla de valores del diseño de registro de la EPA.
     *
     * @param list<list<string>> $filas Filas de la hoja.
     * @param string $tabla Nombre de la tabla (TSIDAC, TSID…).
     *
     * @return array<string, string> Código → descripción.
     *
     * @throws RuntimeException Si la tabla no aparece.
     */
    private function tablaEpa(array $filas, string $tabla): array
    {
        $valores = [];
        $dentro = false;
        foreach ($filas as $fila) {
            $primera = trim($fila[0] ?? '');
            if ($primera === $tabla) {
                $dentro = true;

                continue;
            }
            if (! $dentro || str_starts_with($primera, 'Código')) {
                continue;
            }
            if (! preg_match('/^\d+$/', $primera)) {
                break;
            }
            $valores[$primera] = trim(preg_replace('/\s+/', ' ', $fila[1] ?? ''));
        }

        if ($valores === []) {
            throw new RuntimeException("dr_EPA_2026.xlsx no contiene la tabla {$tabla}.");
        }

        return $valores;
    }

    /**
     * Fila de situación laboral.
     *
     * @param string $clave Clave con prefijo de variable.
     * @param string $etiqueta Descripción oficial.
     * @param int $orden Posición.
     * @param string $grupo ocupado, parado o inactivo.
     * @param string $variable SIDAC o SIDI.
     * @param string $codigo Código original en la variable.
     *
     * @return array{clave: string, etiqueta: string, orden: int, atributos: array<string, mixed>, equivalencias: array<string, mixed>, fuente: string}
     */
    private function situacion(string $clave, string $etiqueta, int $orden, string $grupo, string $variable, string $codigo): array
    {
        return [
            'clave' => $clave,
            'etiqueta' => $etiqueta,
            'orden' => $orden,
            'atributos' => ['grupo' => $grupo],
            'equivalencias' => ['epa_variable' => $variable, 'epa_codigo' => $codigo],
            'fuente' => $this->fuente('dr_EPA_2026.xlsx'),
        ];
    }

    /**
     * Ordena alfabéticamente en español y numera `orden` (de uno en uno).
     *
     * @param list<array{clave: string, etiqueta: string, orden: int, atributos: array<string, mixed>, equivalencias: array<string, mixed>, fuente: string}> $filas
     *
     * @return list<array{clave: string, etiqueta: string, orden: int, atributos: array<string, mixed>, equivalencias: array<string, mixed>, fuente: string}>
     */
    private function ordenarPorEtiqueta(array $filas): array
    {
        $collator = new Collator('es_ES');
        usort($filas, fn (array $a, array $b): int => $collator->compare($a['etiqueta'], $b['etiqueta']) ?: strcmp($a['clave'], $b['clave']));

        foreach ($filas as $i => &$fila) {
            $fila['orden'] = $i + 1;
        }

        return $filas;
    }

    /**
     * Texto de la columna `fuente` de un fichero, según el manifiesto.
     *
     * @param string $fichero Fichero original.
     *
     * @throws RuntimeException Si el fichero no está en el manifiesto.
     */
    private function fuente(string $fichero): string
    {
        return $this->manifiesto[$fichero]['fuente'] ?? throw new RuntimeException("{$fichero} no está en fuentes.json.");
    }

    /**
     * Ruta de un fichero original, comprobando que existe.
     *
     * @param string $fichero Nombre del fichero.
     *
     * @throws RuntimeException Si no existe.
     */
    private function ruta(string $fichero): string
    {
        $ruta = rtrim($this->fuentes, '/').'/'.$fichero;
        if (! is_file($ruta)) {
            throw new RuntimeException("Falta el fichero original {$ruta}.");
        }

        return $ruta;
    }
}
