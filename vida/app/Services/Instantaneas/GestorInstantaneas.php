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

    /**
     * Borra lo que el usuario de la aplicación tiene en `public`: extensiones, tablas, vistas,
     * secuencias, funciones y tipos. En cascada, para que lo creado después de la instantánea
     * (claves foráneas incluidas) no bloquee nada.
     */
    private const VACIAR_PUBLIC = <<<'SQL'
        DO $$
        DECLARE
            r record;
        BEGIN
            FOR r IN SELECT extname FROM pg_extension
                     WHERE extowner = current_user::regrole AND extnamespace = 'public'::regnamespace LOOP
                EXECUTE format('DROP EXTENSION IF EXISTS %I CASCADE', r.extname);
            END LOOP;
            FOR r IN SELECT c.relname, c.relkind FROM pg_class c
                     WHERE c.relnamespace = 'public'::regnamespace AND c.relowner = current_user::regrole
                       AND c.relkind IN ('r', 'p', 'v', 'm', 'S', 'f') LOOP
                EXECUTE format('DROP %s IF EXISTS public.%I CASCADE', CASE r.relkind
                    WHEN 'v' THEN 'VIEW' WHEN 'm' THEN 'MATERIALIZED VIEW' WHEN 'S' THEN 'SEQUENCE'
                    WHEN 'f' THEN 'FOREIGN TABLE' ELSE 'TABLE' END, r.relname);
            END LOOP;
            FOR r IN SELECT p.oid::regprocedure AS firma FROM pg_proc p
                     WHERE p.pronamespace = 'public'::regnamespace AND p.proowner = current_user::regrole
                       AND NOT EXISTS (SELECT 1 FROM pg_depend d WHERE d.objid = p.oid AND d.deptype = 'e') LOOP
                EXECUTE format('DROP ROUTINE IF EXISTS %s CASCADE', r.firma);
            END LOOP;
            FOR r IN SELECT t.typname FROM pg_type t
                     WHERE t.typnamespace = 'public'::regnamespace AND t.typowner = current_user::regrole
                       AND t.typtype IN ('e', 'd', 'r', 'm') LOOP
                EXECUTE format('DROP TYPE IF EXISTS public.%I CASCADE', r.typname);
            END LOOP;
        END
        $$;

        SQL;

    /**
     * Vuelve la base al volcado, en una sola transacción: o queda entera como en la instantánea o
     * no cambia nada. No se usa `pg_restore --clean`: solo borra lo que el volcado conoce, y una
     * migración posterior con clave foránea a una tabla del volcado impedía borrar su clave
     * primaria (ensayo de una demo, 17 dic 2026). Se borra en cascada todo lo del usuario en `public`
     * (VACIAR_PUBLIC) y se carga el volcado convertido antes a SQL, para que un volcado ilegible no
     * llegue a tocar la base. No se borra el esquema: en staging es del propietario de la base.
     */
    public function restaurarBase(string $nombre): void
    {
        $conexion = $this->conexion();
        $sql = $this->carpeta($nombre).'/.restaurando-'.getmypid().'.sql';
        $vaciar = $this->carpeta($nombre).'/.vaciando-'.getmypid().'.sql';

        try {
            $volcado = Process::timeout(1800)->run([
                $this->binario('pg_restore'), '--no-owner', '--no-privileges', '-f', $sql,
                $this->carpeta($nombre).'/'.self::VOLCADO,
            ]);
            if ($volcado->failed()) {
                throw new InstantaneaException('pg_restore ha fallado: '.trim($volcado->errorOutput()));
            }

            File::put($vaciar, self::VACIAR_PUBLIC);
            $carga = Process::timeout(1800)->env($this->entornoPostgres())->run([
                $this->binario('psql'), '--no-psqlrc', '--quiet', '--single-transaction', '-v', 'ON_ERROR_STOP=1',
                '-h', (string) $conexion['host'], '-p', (string) $conexion['port'], '-U', (string) $conexion['username'],
                '-d', (string) $conexion['database'], '-f', $vaciar, '-f', $sql,
            ]);
            if ($carga->failed()) {
                throw new InstantaneaException('La carga del volcado ha fallado y la base no ha cambiado: '.trim($carga->errorOutput()));
            }
        } finally {
            File::delete([$sql, $vaciar]);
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
