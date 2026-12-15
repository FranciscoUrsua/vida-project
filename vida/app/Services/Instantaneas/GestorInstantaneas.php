<?php

namespace App\Services\Instantaneas;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Puntos de restauración de un entorno de prueba o demo: la base de la conexión por defecto
 * (`pg_dump -Fc`) y las carpetas de ficheros (storage/app y los documentos custodiados), con un
 * manifiesto que permite comprobar que se restaura lo mismo que se guardó
 * (instrucciones CLI de los datos de la demo de diciembre de 2026, paso 2). Nunca restaura en producción.
 */
class GestorInstantaneas
{
    public const MANIFIESTO = 'manifiesto.json';

    public const VOLCADO = 'base.dump';

    public function ruta(): string
    {
        return rtrim((string) config('vida.instantaneas.ruta'), '/');
    }

    public function carpeta(string $nombre): string
    {
        $this->validarNombre($nombre);

        return $this->ruta().'/'.$nombre;
    }

    public function existe(string $nombre): bool
    {
        return File::exists($this->carpeta($nombre).'/'.self::MANIFIESTO);
    }

    /**
     * Carpetas que entran en la instantánea, por el nombre de su fichero. Una carpeta dentro de
     * otra ya incluida no se guarda dos veces.
     *
     * @return array<string, string>
     */
    public function carpetasDeFicheros(): array
    {
        /** @var array<string, string>|null $configuradas */
        $configuradas = config('vida.instantaneas.carpetas');
        $carpetas = $configuradas ?? [
            'storage' => storage_path('app'),
            'documentos' => (string) config('filesystems.disks.documentos.root'),
        ];

        $resultado = [];
        foreach ($carpetas as $clave => $ruta) {
            $ruta = rtrim($ruta, '/');
            foreach ($resultado as $incluida) {
                if ($ruta === $incluida || str_starts_with($ruta.'/', $incluida.'/')) {
                    continue 2;
                }
            }
            $resultado[$clave] = $ruta;
        }

        return $resultado;
    }

    /**
     * @return array<string, mixed> El manifiesto guardado.
     */
    public function crear(string $nombre, bool $sobrescribir = false): array
    {
        $destino = $this->carpeta($nombre);
        if ($this->existe($nombre) && ! $sobrescribir) {
            throw new InstantaneaException("Ya existe la instantánea «{$nombre}».");
        }

        // Se escribe al lado y se cambia de sitio al final: una creación fallida no estropea la anterior
        $temporal = $destino.'.creando-'.getmypid();
        File::deleteDirectory($temporal);
        File::ensureDirectoryExists($temporal, 0750);

        try {
            $this->volcarBase($temporal.'/'.self::VOLCADO);

            $carpetas = [];
            foreach ($this->carpetasDeFicheros() as $clave => $ruta) {
                if (! File::isDirectory($ruta)) {
                    continue;
                }
                $this->empaquetar($ruta, "{$temporal}/{$clave}.tar.gz");
                $carpetas[$clave] = $ruta;
            }

            $ficheros = [];
            foreach (array_merge([self::VOLCADO], array_map(fn (string $c) => "{$c}.tar.gz", array_keys($carpetas))) as $fichero) {
                $ficheros[$fichero] = [
                    'bytes' => File::size("{$temporal}/{$fichero}"),
                    'sha256' => hash_file('sha256', "{$temporal}/{$fichero}"),
                ];
            }

            $manifiesto = [
                'nombre' => $nombre,
                'fecha' => Carbon::now()->toIso8601String(),
                'commit' => $this->commit(),
                'ultima_migracion' => DB::table('migrations')->orderByDesc('id')->value('migration'),
                'base' => $this->nombreBase(),
                'entorno' => app()->environment(),
                'carpetas' => $carpetas,
                'ficheros' => $ficheros,
                'bytes' => array_sum(array_column($ficheros, 'bytes')),
            ];
            File::put($temporal.'/'.self::MANIFIESTO, (string) json_encode($manifiesto, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            File::deleteDirectory($destino);
            File::moveDirectory($temporal, $destino);
        } catch (\Throwable $e) {
            File::deleteDirectory($temporal);

            throw $e;
        }

        return $manifiesto;
    }

    /**
     * @return array<string, mixed>
     */
    public function manifiesto(string $nombre): array
    {
        if (! $this->existe($nombre)) {
            throw new InstantaneaException("No existe la instantánea «{$nombre}» en {$this->ruta()}.");
        }

        /** @var array<string, mixed> $manifiesto */
        $manifiesto = json_decode(File::get($this->carpeta($nombre).'/'.self::MANIFIESTO), true, flags: JSON_THROW_ON_ERROR);

        return $manifiesto;
    }

    /**
     * Comprueba que se puede restaurar aquí: nunca en producción ni sobre otra base.
     *
     * @return array<string, mixed> El manifiesto.
     */
    public function comprobarRestaurable(string $nombre): array
    {
        if (app()->isProduction()) {
            throw new InstantaneaException('Las instantáneas no se restauran en producción.');
        }

        $manifiesto = $this->manifiesto($nombre);
        if (($manifiesto['base'] ?? null) !== $this->nombreBase()) {
            throw new InstantaneaException("La instantánea es de la base «{$manifiesto['base']}» y la conexión actual usa «{$this->nombreBase()}».");
        }

        /** @var array<string, array{bytes: int, sha256: string}> $ficheros */
        $ficheros = $manifiesto['ficheros'];
        foreach ($ficheros as $fichero => $datos) {
            $ruta = $this->carpeta($nombre).'/'.$fichero;
            if (! File::exists($ruta) || hash_file('sha256', $ruta) !== $datos['sha256']) {
                throw new InstantaneaException("El fichero {$fichero} de la instantánea falta o no coincide con su suma de comprobación.");
            }
        }

        return $manifiesto;
    }

    /**
     * Desempaqueta las carpetas al lado de las actuales, sin tocarlas todavía. Si falla, borra lo
     * desempaquetado y las actuales quedan como estaban.
     *
     * @param array<string, mixed> $manifiesto
     *
     * @return array<string, string> Carpeta desempaquetada por carpeta de destino.
     */
    public function prepararCarpetas(string $nombre, array $manifiesto): array
    {
        $preparadas = [];
        try {
            /** @var array<string, string> $carpetas */
            $carpetas = $manifiesto['carpetas'];
            foreach ($carpetas as $clave => $ruta) {
                $temporal = $ruta.'.restaurando-'.getmypid();
                File::deleteDirectory($temporal);
                File::ensureDirectoryExists($temporal, 0700);
                $preparadas[$ruta] = $temporal;

                $resultado = Process::timeout(1800)->run([
                    $this->binario('tar'), '-xzf', $this->carpeta($nombre)."/{$clave}.tar.gz", '-C', $temporal,
                ]);
                if ($resultado->failed()) {
                    throw new InstantaneaException("No se ha podido desempaquetar {$clave}.tar.gz: ".trim($resultado->errorOutput()));
                }
                if (! File::isDirectory($temporal.'/'.basename($ruta))) {
                    throw new InstantaneaException("{$clave}.tar.gz no contiene la carpeta ".basename($ruta).'.');
                }
            }
        } catch (\Throwable $e) {
            $this->descartar($preparadas);

            throw $e;
        }

        return $preparadas;
    }

    /**
     * @param array<string, string> $preparadas
     */
    public function descartar(array $preparadas): void
    {
        foreach ($preparadas as $temporal) {
            File::deleteDirectory($temporal);
        }
    }

    /** Corta las demás conexiones a la base, para que pg_restore pueda borrar y crear. */
    public function cortarConexiones(): int
    {
        return count(DB::select(
            'select pg_terminate_backend(pid) from pg_stat_activity where datname = current_database() and pid <> pg_backend_pid()'
        ));
    }

    public function restaurarBase(string $nombre): void
    {
        $conexion = $this->conexion();
        $resultado = Process::timeout(1800)->env($this->entornoPostgres())->run([
            $this->binario('pg_restore'), '--clean', '--if-exists', '--no-owner', '--no-privileges', '--single-transaction',
            '-h', (string) $conexion['host'], '-p', (string) $conexion['port'], '-U', (string) $conexion['username'],
            '-d', (string) $conexion['database'], $this->carpeta($nombre).'/'.self::VOLCADO,
        ]);
        if ($resultado->failed()) {
            throw new InstantaneaException('pg_restore ha fallado: '.trim($resultado->errorOutput()));
        }

        DB::purge();
        DB::reconnect();
    }

    /**
     * Cambia cada carpeta por la desempaquetada. La actual se aparta antes y solo se borra cuando
     * la nueva ya está en su sitio.
     *
     * @param array<string, string> $preparadas
     */
    public function intercambiarCarpetas(array $preparadas): void
    {
        foreach ($preparadas as $ruta => $temporal) {
            $apartada = $ruta.'.anterior-'.getmypid();
            File::deleteDirectory($apartada);
            if (File::isDirectory($ruta) && ! rename($ruta, $apartada)) {
                throw new InstantaneaException("No se ha podido apartar {$ruta}.");
            }
            if (! rename($temporal.'/'.basename($ruta), $ruta)) {
                // Se devuelve la actual a su sitio antes de fallar
                if (File::isDirectory($apartada)) {
                    rename($apartada, $ruta);
                }

                throw new InstantaneaException("No se ha podido poner en su sitio {$ruta}.");
            }
            File::deleteDirectory($temporal);
            File::deleteDirectory($apartada);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listar(): array
    {
        if (! File::isDirectory($this->ruta())) {
            return [];
        }

        $lista = [];
        foreach (File::directories($this->ruta()) as $directorio) {
            $nombre = basename($directorio);
            if (preg_match('/^[a-z0-9][a-z0-9._-]*$/', $nombre) === 1 && $this->existe($nombre)) {
                $lista[] = $this->manifiesto($nombre);
            }
        }
        usort($lista, fn (array $a, array $b) => strcmp((string) $b['fecha'], (string) $a['fecha']));

        return $lista;
    }

    public function nombreBase(): string
    {
        return (string) $this->conexion()['database'];
    }

    private function volcarBase(string $fichero): void
    {
        $conexion = $this->conexion();
        $resultado = Process::timeout(1800)->env($this->entornoPostgres())->run([
            $this->binario('pg_dump'), '-Fc', '--no-owner', '--no-privileges',
            '-h', (string) $conexion['host'], '-p', (string) $conexion['port'], '-U', (string) $conexion['username'],
            '-f', $fichero, (string) $conexion['database'],
        ]);
        if ($resultado->failed()) {
            throw new InstantaneaException('pg_dump ha fallado: '.trim($resultado->errorOutput()));
        }
    }

    private function empaquetar(string $ruta, string $fichero): void
    {
        $resultado = Process::timeout(1800)->run([
            $this->binario('tar'), '-czf', $fichero, '-C', dirname($ruta), basename($ruta),
        ]);
        if ($resultado->failed()) {
            throw new InstantaneaException("No se ha podido empaquetar {$ruta}: ".trim($resultado->errorOutput()));
        }
    }

    private function commit(): ?string
    {
        // Lanzada como www-data, git rechaza un repositorio de otro propietario («dubious ownership»)
        $resultado = Process::path(base_path())->run(['git', '-c', 'safe.directory=*', 'rev-parse', 'HEAD']);

        return $resultado->successful() ? trim($resultado->output()) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function conexion(): array
    {
        /** @var array<string, mixed> $conexion */
        $conexion = config('database.connections.'.config('database.default'));
        if (($conexion['driver'] ?? null) !== 'pgsql') {
            throw new InstantaneaException('Las instantáneas solo funcionan con PostgreSQL.');
        }

        return $conexion;
    }

    /**
     * @return array<string, string>
     */
    private function entornoPostgres(): array
    {
        return ['PGPASSWORD' => (string) ($this->conexion()['password'] ?? '')];
    }

    private function binario(string $nombre): string
    {
        return (string) config("vida.instantaneas.binarios.{$nombre}", $nombre);
    }

    private function validarNombre(string $nombre): void
    {
        if (preg_match('/^[a-z0-9][a-z0-9._-]*$/', $nombre) !== 1) {
            throw new InstantaneaException("Nombre de instantánea no válido: «{$nombre}». Solo minúsculas, cifras, punto, guion y guion bajo.");
        }
    }
}
