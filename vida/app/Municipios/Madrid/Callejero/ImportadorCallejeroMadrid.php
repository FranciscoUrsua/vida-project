<?php

namespace App\Municipios\Madrid\Callejero;

use App\Enums\TipoNumeracion;
use App\Enums\TipoNumeroCallejero;
use App\Services\Geocodificacion\Callejero\ImportacionCallejeroException;
use App\Services\Geocodificacion\Callejero\ImportadorCallejeroInterface;
use App\Services\Geocodificacion\Callejero\TextoBusqueda;
use Illuminate\Support\Facades\Http;
use Modules\Organizacion\Services\IdentidadMunicipio;

/**
 * Callejero oficial del Ayuntamiento de Madrid: fichero de numeraciones del conjunto 200075 de
 * datos.madrid.es (separación del municipio de Madrid, tarea 3.3; antes, `ImportadorCallejero` y
 * `FuenteCallejero` del núcleo).
 *
 * El nombre del fichero cambia cada mes (`callejero_vigente_numeraciones_AAAAMM.csv`), así que se
 * pregunta a la API CKAN del portal por el recurso del conjunto. Solo se descargan datos públicos:
 * no se envía nada de VIDA.
 *
 * Formato comprobado el 24 nov 2026 (versión 202611): `;`, comillas, relleno de espacios,
 * Windows-1252 y CRLF. Ver «Hechos que no hay que redescubrir» en
 * docs/instrucciones-cli/2026-11-callejero-madrid.md.
 *
 * @see config/municipios/madrid.php
 */
class ImportadorCallejeroMadrid implements ImportadorCallejeroInterface
{
    /** @var list<string> Columnas que se usan; si falta alguna, el fichero ha cambiado de formato. */
    public const COLUMNAS = [
        'Codigo de numero', 'Codigo de via', 'Clase de la via', 'Partícula de la vía', 'Nombre de la vía',
        'Literal de numeracion', 'Codigo de distrito', 'Codigo de barrio', 'Seccion censal', 'Codigo postal',
        'Direccion completa para el numero', 'Longitud en S R  ETRS89 WGS84', 'Latitud en S R  ETRS89 WGS84',
        'Tipologia del numero',
    ];

    public function __construct(private readonly IdentidadMunicipio $identidad) {}

    public function recursoVigente(): array
    {
        $config = config('municipios.madrid.callejero');

        $respuesta = Http::timeout(30)->acceptJson()
            ->get($config['api_ckan'], ['id' => $config['conjunto']]);

        if (! $respuesta->successful() || $respuesta->json('success') !== true) {
            throw new ImportacionCallejeroException("El portal de datos abiertos no responde para el conjunto {$config['conjunto']} (HTTP {$respuesta->status()}).");
        }

        $url = $this->urlDelRecurso($respuesta->json('result.resources'), (string) $config['recurso']);

        if ($url === null) {
            throw new ImportacionCallejeroException("El conjunto {$config['conjunto']} ya no tiene el recurso {$config['recurso']}.");
        }

        return ['url' => $url, 'version' => $this->versionDe($url)];
    }

    public function descargar(string $url, string $destino): void
    {
        if (! is_dir(dirname($destino))) {
            mkdir(dirname($destino), 0775, true);
        }

        $respuesta = Http::timeout((int) config('municipios.madrid.callejero.timeout_descarga'))
            ->sink($destino)
            ->get($url);

        if (! $respuesta->successful()) {
            throw new ImportacionCallejeroException("No se pudo descargar el callejero (HTTP {$respuesta->status()}): {$url}");
        }
    }

    public function versionDe(string $nombre): string
    {
        return preg_match('/_(\d{6})\.csv$/i', $nombre, $m) === 1 ? $m[1] : 'local';
    }

    /**
     * Lee el fichero por líneas para no cargar en memoria sus 215.000 filas.
     *
     * @return \Generator<int, array<string, mixed>|null>
     */
    public function filas(string $ruta): iterable
    {
        $fichero = @fopen($ruta, 'rb');

        if ($fichero === false) {
            throw new ImportacionCallejeroException("No se puede leer el fichero {$ruta}.");
        }

        try {
            [$cabecera, $esUtf8] = $this->leerCabecera($fichero);
            $prefijo = $this->identidad->codigoIne();
            if ($prefijo === '') {
                throw new ImportacionCallejeroException('Falta el código INE del municipio: carga el paquete municipal o configúralo (clave codigo_ine).');
            }

            while (($campos = fgetcsv($fichero, 0, ';', '"', '')) !== false) {
                // Línea en blanco (p. ej. al final del fichero)
                if ($campos === [null]) {
                    continue;
                }

                yield count($campos) === count($cabecera)
                    ? $this->interpretar(array_combine($cabecera, array_map(fn ($v) => $this->aUtf8((string) $v, $esUtf8), $campos)), $prefijo)
                    : null;
            }
        } finally {
            fclose($fichero);
        }
    }

    /**
     * Lee y valida la cabecera; detecta la codificación del fichero.
     *
     * @param resource $fichero
     *
     * @return array{0: list<string>, 1: bool} Columnas y si el fichero viene en UTF-8.
     *
     * @throws ImportacionCallejeroException Si faltan columnas.
     */
    private function leerCabecera($fichero): array
    {
        $linea = fgets($fichero);

        if ($linea === false) {
            throw new ImportacionCallejeroException('El fichero del callejero está vacío.');
        }

        $linea = (string) preg_replace('/^\xEF\xBB\xBF/', '', $linea);
        $esUtf8 = mb_check_encoding($linea, 'UTF-8');
        $cabecera = array_map(
            fn (string $columna) => trim($this->aUtf8($columna, $esUtf8)),
            str_getcsv(rtrim($linea, "\r\n"), ';', '"', ''),
        );

        $faltan = array_diff(self::COLUMNAS, $cabecera);

        if ($faltan !== []) {
            throw new ImportacionCallejeroException('El formato del callejero ha cambiado. Faltan las columnas: '.implode(', ', $faltan).'.');
        }

        return [$cabecera, $esUtf8];
    }

    /**
     * Convierte una fila del fichero en una fila de `callejero_portales`, o null si no se entiende.
     *
     * @param array<string, string> $f Fila por nombre de columna, ya en UTF-8.
     * @param string $prefijo Código INE del municipio.
     *
     * @return array<string, mixed>|null
     */
    private function interpretar(array $f, string $prefijo): ?array
    {
        $f = array_map('trim', $f);
        $numero = $this->numero($f['Literal de numeracion']);
        $lng = $this->grados($f['Longitud en S R  ETRS89 WGS84']);
        $lat = $this->grados($f['Latitud en S R  ETRS89 WGS84']);

        if ($f['Codigo de numero'] === '' || $f['Codigo de via'] === '' || $f['Nombre de la vía'] === ''
            || $numero === null || $lng === false || $lat === false
            || ! ctype_digit($f['Codigo de distrito']) || ! ctype_digit($f['Codigo de barrio'])) {
            return null;
        }

        $distrito = sprintf('%02d', (int) $f['Codigo de distrito']);
        $seccion = ctype_digit($f['Seccion censal']) ? (int) $f['Seccion censal'] : 0;

        return [
            'cod_ndp' => $f['Codigo de numero'],
            'cod_via' => $f['Codigo de via'],
            'clase_via' => $f['Clase de la via'],
            'particula_via' => $f['Partícula de la vía'] !== '' ? $f['Partícula de la vía'] : null,
            'nombre_via' => $f['Nombre de la vía'],
            'nombre_via_mostrar' => $this->nombreConTildes($f['Nombre de la vía'], $f['Direccion completa para el numero']),
            'nombre_via_busqueda' => TextoBusqueda::normalizar($f['Nombre de la vía']),
            'clase_numero' => $numero['clase']->value,
            'numero' => $numero['numero'],
            'calificador' => $numero['calificador'],
            'tipo_numero' => TipoNumeroCallejero::desdeTipologia($f['Tipologia del numero'])->value,
            'codigo_postal' => preg_match('/^\d{5}$/', $f['Codigo postal']) === 1 ? $f['Codigo postal'] : null,
            'distrito_codigo' => $distrito,
            // El número de barrio solo es único dentro de su distrito (catálogo: `016`)
            'barrio_codigo' => $distrito.(int) $f['Codigo de barrio'],
            // La sección 000 no es una sección real (cárcel provisional, una parcela de la Cañada Real)
            'seccion_censal_codigo' => $seccion > 0 ? $prefijo.$distrito.sprintf('%03d', $seccion) : null,
            'lat' => $lat,
            'lng' => $lng,
        ];
    }

    /**
     * Interpreta el literal del número: `NUM000015`, `NUM000076 B`, `NUM000008 Ñ`, `KM.001000EN`.
     *
     * @return array{clase: TipoNumeracion, numero: string, calificador: string|null}|null
     */
    private function numero(string $literal): ?array
    {
        // La Ñ también es calificador (8 números en la versión 202611)
        if (preg_match('/^(NUM|KM\.?)\s*(\d+)\s*([A-ZÑ0-9]*)$/u', $literal, $m) !== 1) {
            return null;
        }

        return [
            'clase' => $m[1] === 'NUM' ? TipoNumeracion::Numero : TipoNumeracion::Km,
            'numero' => ltrim($m[2], '0') !== '' ? ltrim($m[2], '0') : '0',
            'calificador' => $m[3] !== '' ? $m[3] : null,
        ];
    }

    /**
     * Convierte grados, minutos y segundos (`3º42'27.5'' W`) a grados decimales WGS84.
     *
     * @return float|false|null Null si viene vacío; false si no se entiende.
     */
    private function grados(string $texto): float|false|null
    {
        if ($texto === '') {
            return null;
        }

        if (preg_match('/^(\d+)\s*[º°]\s*(\d+)\s*\'\s*([\d.]+)\s*(?:\'\'|")\s*([NSEW])$/u', $texto, $m) !== 1) {
            return false;
        }

        $valor = (int) $m[1] + (int) $m[2] / 60 + (float) $m[3] / 3600;

        return round(in_array($m[4], ['S', 'W'], true) ? -$valor : $valor, 7);
    }

    /**
     * Nombre de la vía con tildes, tomado de la dirección completa del número.
     *
     * La dirección completa lleva delante la clase abreviada («AVDA ALBUFERA, 000120») y
     * detrás el número; el nombre sin tildes del fichero tiene el mismo número de letras,
     * así que basta con tomar el final del texto antes de la coma y comprobar que casa.
     *
     * @param string $nombre Nombre sin tildes («ABAD JUAN CATALAN»).
     * @param string $direccionCompleta «ABAD JUAN CATALÁN, 000001».
     *
     * @return string El nombre con tildes, o el nombre sin tildes si no se puede deducir.
     */
    private function nombreConTildes(string $nombre, string $direccionCompleta): string
    {
        $coma = mb_strrpos($direccionCompleta, ',');
        $previo = trim($coma === false ? $direccionCompleta : mb_substr($direccionCompleta, 0, $coma));
        $largo = mb_strlen($nombre);
        $candidato = mb_substr($previo, -$largo);
        $separado = mb_strlen($previo) === $largo || mb_substr($previo, -$largo - 1, 1) === ' ';

        return $separado && TextoBusqueda::normalizar($candidato) === TextoBusqueda::normalizar($nombre)
            ? $candidato
            : $nombre;
    }

    /**
     * Pasa un valor del fichero a UTF-8 (el portal publica en Windows-1252).
     *
     * @param bool $esUtf8 Si el fichero ya viene en UTF-8.
     */
    private function aUtf8(string $valor, bool $esUtf8): string
    {
        return $esUtf8 ? $valor : mb_convert_encoding($valor, 'UTF-8', 'Windows-1252');
    }

    /**
     * URL del recurso buscado en la lista de recursos que devuelve CKAN, si está y tiene URL.
     *
     * @param mixed $recursos `result.resources` de la respuesta, sin garantías de forma.
     * @param string $id Identificador del recurso.
     */
    private function urlDelRecurso(mixed $recursos, string $id): ?string
    {
        foreach (is_array($recursos) ? $recursos : [] as $recurso) {
            if (is_array($recurso) && ($recurso['id'] ?? null) === $id && is_string($recurso['url'] ?? null) && $recurso['url'] !== '') {
                return $recurso['url'];
            }
        }

        return null;
    }
}
