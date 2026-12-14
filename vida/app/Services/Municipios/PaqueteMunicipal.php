<?php

namespace App\Services\Municipios;

use RuntimeException;
use SplFileObject;
use Symfony\Component\Yaml\Yaml;

/**
 * Lectura de un paquete municipal de `database/municipios/<slug>/` (separación del municipio de
 * Madrid, fase 2). Solo lee: no valida ni toca la base de datos.
 */
class PaqueteMunicipal
{
    private function __construct(public readonly string $slug, public readonly string $directorio) {}

    /** @throws RuntimeException si no existe el paquete */
    public static function porSlug(string $slug): self
    {
        return self::desde(database_path('municipios/'.$slug), $slug);
    }

    /** Un paquete en otra carpeta (los tests usan paquetes de prueba). */
    public static function desde(string $directorio, ?string $slug = null): self
    {
        if (! is_file($directorio.'/municipio.yaml')) {
            throw new RuntimeException("No hay paquete municipal en {$directorio} (falta municipio.yaml).");
        }

        return new self($slug ?? basename($directorio), $directorio);
    }

    public function ruta(string $relativa): string
    {
        return $this->directorio.'/'.$relativa;
    }

    public function existe(string $relativa): bool
    {
        return is_file($this->ruta($relativa));
    }

    /** @return array<string, mixed> */
    public function manifiesto(): array
    {
        return $this->yaml('municipio.yaml');
    }

    /**
     * @return array<string, mixed>
     *
     * @throws RuntimeException si el fichero no existe o no es un mapa YAML
     */
    public function yaml(string $relativa): array
    {
        $ruta = $this->ruta($relativa);
        if (! is_file($ruta)) {
            throw new RuntimeException("Falta el fichero {$relativa} del paquete {$this->slug}.");
        }

        $datos = Yaml::parseFile($ruta);
        if (! is_array($datos)) {
            throw new RuntimeException("El fichero {$relativa} del paquete {$this->slug} no es un mapa YAML.");
        }

        return $datos;
    }

    /**
     * CSV con cabecera, como filas asociativas. Admite el BOM y los CRLF de los ficheros oficiales y,
     * entre comillas, los saltos de línea de RFC 4180.
     *
     * @return list<array<string, string>>
     *
     * @throws RuntimeException si el fichero no existe o una fila no tiene tantas columnas como la cabecera
     */
    public function csv(string $relativa, string $separador = ','): array
    {
        $ruta = $this->ruta($relativa);
        if (! is_file($ruta)) {
            throw new RuntimeException("Falta el fichero {$relativa} del paquete {$this->slug}.");
        }

        $fichero = new SplFileObject($ruta);
        $fichero->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD | SplFileObject::DROP_NEW_LINE);
        $fichero->setCsvControl($separador, '"', '');

        $cabecera = null;
        $filas = [];
        foreach ($fichero as $n => $campos) {
            if (! is_array($campos) || $campos === [null]) {
                continue;
            }
            /** @var list<string> $campos */
            if ($cabecera === null) {
                $campos[0] = preg_replace('/^\xEF\xBB\xBF/', '', $campos[0]) ?? $campos[0];
                $cabecera = array_map(fn (string $c) => rtrim($c, "\r"), $campos);

                continue;
            }
            $campos = array_map(fn (string $c) => rtrim($c, "\r"), $campos);
            if (count($campos) !== count($cabecera)) {
                throw new RuntimeException("{$relativa}, fila ".($n + 1).': '.count($campos).' columnas y la cabecera tiene '.count($cabecera).'.');
            }
            $filas[] = array_combine($cabecera, $campos);
        }

        return $filas;
    }
}
