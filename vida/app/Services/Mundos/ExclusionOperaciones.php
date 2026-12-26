<?php

namespace App\Services\Mundos;

use Closure;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/** DS-2026-12-23-01 y 07: exclusión de destino preservada durante la restauración. */
final class ExclusionOperaciones
{
    public const CLAVE = 1538237010;

    private const CLAVE_ESCRITURAS = 1538237011;

    /** @var array<string, list<string>> */
    private array $exclusivos = [];

    /**
     * @template T
     *
     * @param list<string> $recursos
     * @param callable(Connection): T $operacion
     *
     * @return T
     */
    public function ejecutar(array $recursos, callable $operacion, bool $esperar = false, bool $global = false): mixed
    {
        [$conexion, $ficheros, $rutas] = $this->adquirir($recursos, true, $esperar, $global);
        $this->exclusivos[$conexion->getName()] = $rutas;
        try {
            return $operacion($conexion);
        } finally {
            unset($this->exclusivos[$conexion->getName()]);
            $this->liberar($conexion, $ficheros);
        }
    }

    /**
     * Las peticiones y jobs del entorno habilitado mantienen un bloqueo compartido hasta terminar.
     * Cada entrada abre una conexión dedicada, compara la identidad de ambas conexiones y toma los
     * bloqueos advisory y de fichero; cuando el destino está habilitado, ese coste se paga por petición.
     *
     * @param list<string> $recursos
     *
     * @return Closure(): void
     */
    public function adquirirCompartido(array $recursos): Closure
    {
        [$conexion, $ficheros] = $this->adquirir($recursos, false);

        return fn () => $this->liberar($conexion, $ficheros);
    }

    public function exclusivoEnCurso(): bool
    {
        return $this->exclusivos !== [];
    }

    /** @param list<string> $recursos */
    public function hayPendiente(array $recursos): bool
    {
        foreach ($recursos as $recurso) {
            if (is_file($this->rutaBloqueo($recurso).'.pendiente')) {
                return true;
            }
        }

        return false;
    }

    /** @param list<string> $recursos */
    public function verificar(Connection $conexion, array $recursos): void
    {
        $rutas = $this->exclusivos[$conexion->getName()] ?? null;
        if ($rutas === null || array_diff(array_map($this->rutaBloqueo(...), $recursos), $rutas) !== []) {
            throw new RechazoOperacionMundosException('La operación necesita una exclusión válida de todo el destino.');
        }
        $bloqueado = $conexion->selectOne("SELECT EXISTS (SELECT 1 FROM pg_locks WHERE locktype='advisory' AND pid=pg_backend_pid() AND classid=0 AND objid=? AND objsubid=1 AND mode='ExclusiveLock' AND granted) AS adquirido", [self::CLAVE], false);
        if (! $bloqueado->adquirido || $this->destino(DB::connection()) !== $this->destino($conexion)) {
            throw new RuntimeException('Se ha perdido la exclusión del destino real.');
        }
    }

    /**
     * @param list<string> $recursos
     *
     * @return array{Connection, list<resource>, list<string>}
     */
    private function adquirir(array $recursos, bool $exclusivo, bool $esperar = false, bool $global = false): array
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
            if ($exclusivo) {
                $this->bloquearBase($dedicada, self::CLAVE, true, $esperar);
            }
            if (! $exclusivo || $global) {
                $this->bloquearBase($dedicada, self::CLAVE_ESCRITURAS, $exclusivo, $esperar);
            }
            $rutas = array_values(array_unique(array_map($this->rutaBloqueo(...), $recursos)));
            sort($rutas);
            foreach ($rutas as $ruta) {
                if ($exclusivo) {
                    $ficheros[] = $this->bloquearFichero($ruta, LOCK_EX);
                }
                if (! $exclusivo || $global) {
                    $ficheros[] = $this->bloquearFichero($ruta.'.actividad', $exclusivo ? LOCK_EX : LOCK_SH);
                }
                if (is_file($ruta.'.pendiente')) {
                    throw new RechazoOperacionMundosException('Hay una operación pendiente de verificar sobre el almacenamiento. Debe resolverla el administrador.');
                }
            }

            return [$dedicada, $ficheros, $rutas];
        } catch (\Throwable $e) {
            $this->liberar($dedicada, $ficheros);

            throw $e;
        }
    }

    private function bloquearBase(Connection $conexion, int $clave, bool $exclusivo, bool $esperar): void
    {
        if ($esperar && $exclusivo) {
            $conexion->statement("SET lock_timeout = '15s'");
            $conexion->selectOne('SELECT pg_advisory_lock(?)', [$clave], false);
            $conexion->statement('RESET lock_timeout');

            return;
        }
        $sql = $exclusivo ? 'SELECT pg_try_advisory_lock(?) AS adquirido' : 'SELECT pg_try_advisory_lock_shared(?) AS adquirido';
        if (! $conexion->selectOne($sql, [$clave], false)->adquirido) {
            throw new RechazoOperacionMundosException('Hay otra operación incompatible en curso sobre esta base.');
        }
    }

    /** @return resource */
    private function bloquearFichero(string $ruta, int $modo)
    {
        $fichero = @fopen($ruta, 'c');
        if ($fichero === false) {
            throw new RuntimeException('No se ha podido abrir el bloqueo del almacenamiento.');
        }
        if (! flock($fichero, $modo | LOCK_NB)) {
            fclose($fichero);
            throw new RechazoOperacionMundosException('Hay otra operación en curso sobre el almacenamiento.');
        }

        return $fichero;
    }

    /** @param list<resource> $ficheros */
    private function liberar(Connection $conexion, array $ficheros): void
    {
        foreach (array_reverse($ficheros) as $fichero) {
            flock($fichero, LOCK_UN);
            fclose($fichero);
        }
        DB::purge($conexion->getName());
    }

    /** @param list<string> $recursos */
    public function marcarPendiente(array $recursos, string $detalle = 'Operación pendiente de verificar.'): void
    {
        foreach (array_unique(array_map($this->rutaBloqueo(...), $recursos)) as $ruta) {
            if (file_put_contents($ruta.'.pendiente', $detalle, LOCK_EX) === false) {
                throw new RuntimeException('No se pudo registrar la operación pendiente.');
            }
        }
    }

    /** @param list<string> $recursos */
    public function resolverPendiente(array $recursos): void
    {
        foreach (array_unique(array_map($this->rutaBloqueo(...), $recursos)) as $ruta) {
            if (is_file($ruta.'.pendiente') && ! unlink($ruta.'.pendiente')) {
                throw new RuntimeException('No se pudo cerrar el registro de la operación pendiente.');
            }
        }
    }

    /** @return array<string, mixed> */
    private function destino(Connection $conexion): array
    {
        return DestinoMundos::identidadBase($conexion);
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

        return $padreReal.'/.vida-operaciones-'.hash('sha256', basename($real)).'.lock';
    }
}
