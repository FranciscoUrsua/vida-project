<?php

namespace App\Services\Mundos;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/** DS-2026-12-23-01: el bloqueo debe sobrevivir a transacciones y reconexiones de la base restaurada. */
final class ExclusionOperaciones
{
    public const CLAVE = 1538237010;

    /**
     * @template T
     *
     * @param list<string> $recursos Raíces de almacenamiento o ficheros que toca la operación.
     * @param callable(Connection): T $operacion
     *
     * @return T
     */
    public function ejecutar(array $recursos, callable $operacion): mixed
    {
        $principal = DB::connection();
        if ($principal->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Las operaciones de mundos necesitan PostgreSQL.');
        }

        $config = $principal->getConfig();
        $config['name'] = 'vida_exclusion_'.bin2hex(random_bytes(8));
        DB::build($config);
        $dedicada = DB::connection($config['name']);
        $ficheros = [];

        try {
            if ($this->destino($principal) !== $this->destino($dedicada)) {
                throw new RuntimeException('No se puede garantizar la exclusión sobre la base de destino.');
            }
            $bloqueado = $dedicada->selectOne('SELECT pg_try_advisory_lock(?) AS adquirido', [self::CLAVE], false);
            if (! $bloqueado->adquirido) {
                throw new RuntimeException('Hay otra operación incompatible en curso sobre esta base.');
            }

            $rutas = array_values(array_unique(array_map($this->rutaBloqueo(...), $recursos)));
            sort($rutas);
            foreach ($rutas as $ruta) {
                $fichero = @fopen($ruta, 'c');
                if ($fichero === false) {
                    throw new RuntimeException('No se ha podido abrir el bloqueo del almacenamiento.');
                }
                $ficheros[] = $fichero;
                if (! flock($fichero, LOCK_EX | LOCK_NB)) {
                    throw new RuntimeException('Hay otra operación en curso sobre el almacenamiento.');
                }
            }

            return $operacion($dedicada);
        } finally {
            foreach (array_reverse($ficheros) as $fichero) {
                flock($fichero, LOCK_UN);
                fclose($fichero);
            }
            // La sesión dedicada libera su advisory lock incluso si la operación falla.
            DB::purge($dedicada->getName());
        }
    }

    /** @return array<string, mixed> */
    private function destino(Connection $conexion): array
    {
        return (array) $conexion->selectOne('SELECT current_database() AS base, inet_server_addr()::text AS servidor, inet_server_port() AS puerto, oid FROM pg_database WHERE datname = current_database()', [], false);
    }

    private function rutaBloqueo(string $recurso): string
    {
        $recurso = rtrim($recurso, DIRECTORY_SEPARATOR);
        if ($recurso === '' || ! str_starts_with($recurso, DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('La ruta del recurso debe ser absoluta.');
        }
        $real = realpath($recurso) ?: $recurso;
        $padre = dirname($real);
        File::ensureDirectoryExists($padre, 0700, true);
        $padreReal = realpath($padre);
        if ($padreReal === false) {
            throw new RuntimeException('No se puede determinar la ruta real del almacenamiento.');
        }

        // El fichero permanece en el directorio padre aunque se sustituya la raíz restaurada.
        return $padreReal.'/.vida-operaciones-'.hash('sha256', basename($real)).'.lock';
    }
}
