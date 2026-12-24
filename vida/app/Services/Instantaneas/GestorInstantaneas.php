<?php

namespace App\Services\Instantaneas;

use App\Models\MunicipioPaquete;
use App\Services\Mundos\CargaMundo;
use App\Services\Mundos\DestinoMundos;
use App\Services\Mundos\ExclusionOperaciones;
use App\Services\Mundos\RegistroOperaciones;
use Database\Seeders\Demo\CredencialesDemo;
use Database\Seeders\Demo\DemoWorldLoader;
use Illuminate\Database\Connection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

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

    public const CREDENCIALES = 'credenciales.json';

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
            $ruta = realpath($ruta) ?: $ruta;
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
    public function crear(string $nombre, bool $sobrescribir = false, string $tipo = 'trabajo', bool $certificar = false, ?string $idOperacion = null): array
    {
        $destino = app(DestinoMundos::class);
        $destino->exigirHabilitado();
        if (! in_array($tipo, ['limpia', 'trabajo'], true) || ($tipo === 'limpia' && ! $certificar)) {
            throw new InstantaneaException('Un punto limpio exige certificación explícita de su preparación.');
        }

        $registro = ['id' => $idOperacion ?? (string) Str::uuid(), 'solicitante' => Auth::id() ?? 'consola', 'fecha' => now()->toIso8601String(),
            'destino' => $destino->huella(), 'accion' => 'crear', 'punto' => $nombre, 'estado' => 'en_curso'];
        app(RegistroOperaciones::class)->guardar($registro);
        try {
            $resultado = app(ExclusionOperaciones::class)->ejecutar($this->recursos(), function () use ($nombre, $sobrescribir, $tipo): array {
                $this->exigirColaVacia();
                if ($tipo === 'limpia' && (DB::table('demo_world_registros')->exists() || DB::table('demo_mundos')->exists() || DB::table('ciudadanos')->exists())) {
                    throw new InstantaneaException('El entorno contiene mundos o actividad de prueba; no se puede certificar como limpio.');
                }

                return $this->crearBloqueado($nombre, $sobrescribir, $tipo);
            }, esperar: true, global: true);
        } catch (\Throwable $e) {
            $registro['estado'] = 'fallida';
            app(RegistroOperaciones::class)->guardar($registro);
            throw $e;
        }
        $registro['estado'] = 'completada';
        app(RegistroOperaciones::class)->guardar($registro);

        return $resultado;
    }

    /** @return list<string> */
    private function recursos(): array
    {
        return [...app(DestinoMundos::class)->recursos(), $this->ruta()];
    }

    /** @return array<string, mixed> */
    private function crearBloqueado(string $nombre, bool $sobrescribir, string $tipo): array
    {
        $destino = $this->carpeta($nombre);
        if ($this->existe($nombre) && ! $sobrescribir) {
            throw new InstantaneaException("Ya existe la instantánea «{$nombre}».");
        }

        // Se escribe al lado y se cambia de sitio al final: una creación fallida no estropea la anterior
        $temporal = $destino.'.creando-'.Str::uuid();
        File::ensureDirectoryExists($temporal, 0700);

        try {
            $this->volcarBase($temporal.'/'.self::VOLCADO);

            $carpetas = [];
            foreach ($this->carpetasDeFicheros() as $clave => $ruta) {
                if (! File::isDirectory($ruta)) {
                    throw new InstantaneaException("No existe una carpeta configurada del destino ({$clave}).");
                }
                $this->empaquetar($ruta, "{$temporal}/{$clave}.tar.gz");
                $carpetas[$clave] = $ruta;
            }

            $ficheros = [];
            $nombres = array_merge([self::VOLCADO], array_map(fn (string $c) => "{$c}.tar.gz", array_keys($carpetas)));
            $rutaCredenciales = app(CredencialesDemo::class)->ruta();
            $hayCredenciales = is_file($rutaCredenciales);
            if ($hayCredenciales) {
                if (! File::copy($rutaCredenciales, $temporal.'/'.self::CREDENCIALES) || ! chmod($temporal.'/'.self::CREDENCIALES, 0600)) {
                    throw new InstantaneaException('No se pudieron custodiar las credenciales del punto.');
                }
                $nombres[] = self::CREDENCIALES;
            }
            foreach ($nombres as $fichero) {
                $ficheros[$fichero] = [
                    'bytes' => File::size("{$temporal}/{$fichero}"),
                    'sha256' => hash_file('sha256', "{$temporal}/{$fichero}"),
                ];
            }

            $manifiesto = [
                'formato' => 1,
                'nombre' => $nombre,
                'tipo' => $tipo,
                'certificada' => $tipo === 'limpia',
                'certificada_por' => $tipo === 'limpia' ? (Auth::id() ?? 'consola') : null,
                'capturada_por' => Auth::id() ?? 'consola',
                'destino' => app(DestinoMundos::class)->identidad(),
                'huella_destino' => app(DestinoMundos::class)->huella(),
                'paquetes' => $this->paquetes(),
                'mundos' => DB::table('demo_mundos')->orderBy('identidad')->pluck('identidad')->all(),
                'credenciales' => $hayCredenciales,
                'fecha' => Carbon::now()->toIso8601String(),
                'commit' => $this->commit(),
                'ultima_migracion' => DB::table('migrations')->orderByDesc('id')->value('migration'),
                'base' => $this->nombreBase(),
                'entorno' => app()->environment(),
                'carpetas' => $carpetas,
                'ficheros' => $ficheros,
                'bytes' => array_sum(array_column($ficheros, 'bytes')),
            ];
            $json = json_encode($manifiesto, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            if (File::put($temporal.'/'.self::MANIFIESTO, $json) !== strlen($json)) {
                throw new InstantaneaException('No se pudo guardar el manifiesto del punto.');
            }

            $anterior = $destino.'.anterior-'.Str::uuid();
            if (File::isDirectory($destino) && ! rename($destino, $anterior)) {
                throw new InstantaneaException('No se pudo apartar el punto anterior.');
            }
            if (! rename($temporal, $destino)) {
                if (File::isDirectory($anterior)) {
                    rename($anterior, $destino);
                }
                throw new InstantaneaException('No se pudo confirmar el punto nuevo.');
            }
            File::deleteDirectory($anterior);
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
        if (app()->isProduction()) {
            throw new InstantaneaException('Las instantáneas de mundos no están disponibles en producción.');
        }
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

        app(DestinoMundos::class)->exigirHabilitado();
        $manifiesto = $this->manifiesto($nombre);
        if (($manifiesto['base'] ?? null) !== $this->nombreBase()) {
            throw new InstantaneaException("La instantánea es de la base «{$manifiesto['base']}» y la conexión actual usa «{$this->nombreBase()}».");
        }
        if (($manifiesto['formato'] ?? null) !== 1 || ($manifiesto['nombre'] ?? null) !== $nombre || ! in_array($manifiesto['tipo'] ?? null, ['limpia', 'trabajo', 'recuperacion'], true)
            || ($manifiesto['destino'] ?? null) !== app(DestinoMundos::class)->identidad()
            || ($manifiesto['huella_destino'] ?? null) !== app(DestinoMundos::class)->huella()
            || ($manifiesto['carpetas'] ?? null) !== $this->carpetasDeFicheros()) {
            throw new InstantaneaException('El punto es antiguo o no corresponde al destino real certificado.');
        }
        $migrador = app('migrator');
        $migraciones = $migrador->getMigrationFiles([...$migrador->paths(), database_path('migrations')]);
        if (! isset($migraciones[$manifiesto['ultima_migracion'] ?? ''])) {
            throw new InstantaneaException('La última migración del punto no es compatible con el código disponible.');
        }
        $nombres = [self::VOLCADO, ...array_map(fn (string $clave) => "{$clave}.tar.gz", array_keys($this->carpetasDeFicheros()))];
        if ($manifiesto['credenciales'] ?? false) {
            $nombres[] = self::CREDENCIALES;
        }
        if (! is_array($manifiesto['ficheros'] ?? null) || array_keys($manifiesto['ficheros']) !== $nombres) {
            throw new InstantaneaException('El manifiesto no contiene todos los recursos esperados de este destino.');
        }

        /** @var array<string, array{bytes: int, sha256: string}> $ficheros */
        $ficheros = $manifiesto['ficheros'];
        foreach ($ficheros as $fichero => $datos) {
            $ruta = $this->carpeta($nombre).'/'.$fichero;
            if (! File::exists($ruta) || File::size($ruta) !== $datos['bytes'] || hash_file('sha256', $ruta) !== $datos['sha256']) {
                throw new InstantaneaException("El fichero {$fichero} de la instantánea falta o no coincide con su suma de comprobación.");
            }
        }

        return $manifiesto;
    }

    /**
     * Restauración global y, si se indica un mundo, reemplazo desde un punto limpio.
     *
     * @param callable(string): void|null $informar
     */
    public function restaurar(string $nombre, string $confirmacion, ?string $mundo = null, ?callable $informar = null, ?string $idOperacion = null): void
    {
        $this->comprobarRestaurable($nombre);
        if ($confirmacion !== $nombre) {
            throw new InstantaneaException('La restauración exige confirmar el nombre del punto y la pérdida de toda actividad posterior.');
        }
        $exclusion = app(ExclusionOperaciones::class);
        $recursos = $this->recursos();
        $exclusion->ejecutar($recursos, function (Connection $conexion) use ($nombre, $mundo, $informar, $exclusion, $recursos, $idOperacion): void {
            $manifiesto = $this->comprobarRestaurable($nombre);
            $config = $mundo === null ? null : $this->comprobarReemplazo($manifiesto, $mundo);
            $this->exigirColaVacia();
            $recuperacion = 'recuperacion-'.Str::uuid();
            $id = $idOperacion ?? (string) Str::uuid();
            if (! Str::isUuid($id)) {
                throw new InstantaneaException('Identidad de operación inválida.');
            }
            $registro = [
                'id' => $id, 'solicitante' => Auth::id() ?? 'consola', 'fecha' => now()->toIso8601String(),
                'destino' => app(DestinoMundos::class)->huella(), 'punto' => $nombre, 'mundo' => $mundo,
                'recuperacion' => $recuperacion, 'estado' => 'preparando',
            ];
            $this->guardarResultado($registro);
            $preparadas = [];
            $sql = null;
            $alterada = false;
            $anterior = null;
            $marcada = false;
            $activadoAqui = false;
            try {
                // La lectura completa de los archivos se verifica antes de escribir en el destino.
                $preparadas = $this->prepararCarpetas($nombre, $manifiesto);
                $sql = $this->prepararSql($nombre);
                $this->crearBloqueado($recuperacion, false, 'recuperacion');
                $anterior = $this->comprobarRestaurable($recuperacion);
                $registro['estado'] = 'restaurando';
                $this->guardarResultado($registro);
                $marcada = true;
                $exclusion->marcarPendiente($recursos, "Operación {$id}; punto de recuperación {$recuperacion}.");
                if (! app()->isDownForMaintenance() && config('vida.instantaneas.mantenimiento')) {
                    $this->comando('down', ['--render' => 'errors::503', '--retry' => 30]);
                    $activadoAqui = true;
                }
                $exclusion->verificar($conexion, $recursos);
                $this->cortarConexiones($conexion);
                $alterada = true;
                $this->restaurarBase($sql);
                $this->intercambiarCarpetas($preparadas);
                $preparadas = [];
                $this->restaurarCredenciales($nombre, $manifiesto);
                $this->verificarEstado($manifiesto);
                $this->exigirColaVacia();
                $this->trasRestaurar();
                if ($mundo !== null) {
                    Auth::forgetUser();
                    app(CargaMundo::class)->cargarDentroDeOperacion($mundo, $conexion, $informar);
                    if (in_array('ciam_guion', $config['extensiones'] ?? [], true)) {
                        $this->comando('demo:ciam:comprobar');
                    }
                }
                $exclusion->verificar($conexion, $recursos);
                $this->invalidarSesiones();
                $registro['estado'] = 'completada';
                $this->guardarResultado($registro);
                if ($activadoAqui) {
                    $this->comando('up');
                }
                $exclusion->resolverPendiente($recursos);
            } catch (\Throwable $e) {
                try {
                    if ($alterada) {
                        if ($anterior === null) {
                            throw new InstantaneaException('No se encuentra el manifiesto de recuperación.');
                        }
                        $exclusion->verificar($conexion, $recursos);
                        $this->recuperar($recuperacion, $anterior, $conexion);
                    }
                    $registro['estado'] = $alterada ? 'recuperada' : 'rechazada';
                    $this->guardarResultado($registro);
                    if ($activadoAqui) {
                        $this->comando('up');
                    }
                    if ($marcada) {
                        $exclusion->resolverPendiente($recursos);
                    }
                } catch (\Throwable $fallo) {
                    $registro['estado'] = 'recuperacion_pendiente';
                    $this->guardarResultado($registro);

                    throw new InstantaneaException("La recuperación no pudo verificarse. El entorno queda bloqueado; punto {$recuperacion}.", 0, $fallo);
                }

                throw new InstantaneaException(($alterada ? 'Se recuperó el estado previo. ' : '').$e->getMessage(), 0, $e);
            } finally {
                $this->descartar($preparadas);
                if ($sql !== null) {
                    File::delete($sql);
                }
            }
        }, esperar: true, global: true);
    }

    /**
     * @param array<string, mixed> $manifiesto
     *
     * @return array<string, mixed>
     */
    private function comprobarReemplazo(array $manifiesto, string $mundo): array
    {
        if ($manifiesto['tipo'] !== 'limpia' || ($manifiesto['certificada'] ?? false) !== true || ($manifiesto['mundos'] ?? null) !== []) {
            throw new InstantaneaException('El reemplazo requiere un punto limpio certificado.');
        }
        $config = app(DemoWorldLoader::class)->load($mundo);
        $modulos = $manifiesto['paquetes'][$config['municipio']]['modulos'] ?? [];
        if (array_diff($config['requiere'], $modulos) !== []) {
            throw new InstantaneaException('El punto limpio no contiene el paquete y módulos requeridos por el mundo.');
        }

        return $config;
    }

    /** @return array<string, array{version: int, modulos: list<string>}> */
    private function paquetes(): array
    {
        $resultado = [];
        foreach (MunicipioPaquete::orderBy('id')->get() as $carga) {
            $modulos = array_values(array_unique([...($resultado[$carga->slug]['modulos'] ?? []), ...$carga->modulos]));
            sort($modulos);
            $resultado[$carga->slug] = ['version' => $carga->version, 'modulos' => $modulos];
        }
        ksort($resultado);

        return $resultado;
    }

    private function exigirColaVacia(): void
    {
        if (DB::table('jobs')->exists()) {
            throw new InstantaneaException('Espera a que se vacíe la cola del destino antes de guardar o restaurar un punto.');
        }
    }

    /** @param array<string, mixed> $registro */
    private function guardarResultado(array $registro): void
    {
        app(RegistroOperaciones::class)->guardar($registro);
    }

    /** @return array{estado: string, recuperacion: string}|null */
    public function resultado(string $id): ?array
    {
        if (app()->isProduction()) {
            throw new InstantaneaException('Las instantáneas de mundos no están disponibles en producción.');
        }
        if (! Str::isUuid($id)) {
            return null;
        }
        $registro = app(RegistroOperaciones::class)->obtener($id);
        if ($registro === null || ! isset($registro['recuperacion'])) {
            return null;
        }

        return ['estado' => $registro['estado'], 'recuperacion' => $registro['recuperacion']];
    }

    /** @param array<string, mixed> $manifiesto */
    private function verificarEstado(array $manifiesto): void
    {
        if ($this->paquetes() !== $manifiesto['paquetes'] || DB::table('demo_mundos')->orderBy('identidad')->pluck('identidad')->all() !== $manifiesto['mundos']
            || DB::table('migrations')->orderByDesc('id')->value('migration') !== $manifiesto['ultima_migracion']) {
            throw new InstantaneaException('La base recuperada no corresponde al manifiesto.');
        }
        foreach ($this->carpetasDeFicheros() as $ruta) {
            if (! File::isDirectory($ruta)) {
                throw new InstantaneaException('Falta una carpeta tras la restauración.');
            }
        }
    }

    private function trasRestaurar(bool $recuperacion = false): void
    {
        foreach (config('vida.instantaneas.tras_restaurar') as $comando => $argumentos) {
            if ($recuperacion && $comando === 'migrate') {
                continue;
            }
            $this->comando($comando, $argumentos);
        }
    }

    /** Evita que una sesión capturada antes del punto vuelva a autenticar a alguien. */
    private function invalidarSesiones(): void
    {
        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table'))->delete();
        } elseif (config('session.driver') === 'file') {
            $ruta = (string) config('session.files');
            if (File::isDirectory($ruta) && ! File::cleanDirectory($ruta)) {
                throw new InstantaneaException('No se pudieron invalidar las sesiones anteriores del destino.');
            }
        }
    }

    /** @param array<string, mixed> $argumentos */
    private function comando(string $comando, array $argumentos = []): void
    {
        if (Artisan::call($comando, $argumentos) !== 0) {
            throw new InstantaneaException("Falló el comando de comprobación o preparación {$comando}.");
        }
    }

    /** @param array<string, mixed> $manifiesto */
    private function recuperar(string $nombre, array $manifiesto, Connection $conexion): void
    {
        $preparadas = $this->prepararCarpetas($nombre, $manifiesto);
        $sql = null;
        try {
            $sql = $this->prepararSql($nombre);
            $this->cortarConexiones($conexion);
            $this->restaurarBase($sql);
            $this->intercambiarCarpetas($preparadas);
            $this->restaurarCredenciales($nombre, $manifiesto);
            $this->verificarEstado($manifiesto);
            $this->exigirColaVacia();
            $this->trasRestaurar(recuperacion: true);
        } finally {
            $this->descartar($preparadas);
            if ($sql !== null) {
                File::delete($sql);
            }
        }
    }

    /** @param array<string, mixed> $manifiesto */
    private function restaurarCredenciales(string $nombre, array $manifiesto): void
    {
        $ruta = app(CredencialesDemo::class)->ruta();
        if (! $manifiesto['credenciales']) {
            if (is_file($ruta) && ! unlink($ruta)) {
                throw new InstantaneaException('No se pudo retirar el fichero posterior de credenciales.');
            }

            return;
        }
        $temporal = $ruta.'.restaurando-'.Str::uuid();
        if (! File::copy($this->carpeta($nombre).'/'.self::CREDENCIALES, $temporal) || ! chmod($temporal, 0600) || ! rename($temporal, $ruta)
            || hash_file('sha256', $ruta) !== $manifiesto['ficheros'][self::CREDENCIALES]['sha256']) {
            File::delete($temporal);
            throw new InstantaneaException('No se pudo recuperar el fichero de credenciales.');
        }
    }

    /**
     * Desempaqueta las carpetas al lado de las actuales, sin tocarlas todavía. Si falla, borra lo
     * desempaquetado y las actuales quedan como estaban.
     *
     * @param array<string, mixed> $manifiesto
     *
     * @return array<string, string> Carpeta desempaquetada por carpeta de destino.
     */
    private function prepararCarpetas(string $nombre, array $manifiesto): array
    {
        $preparadas = [];
        try {
            /** @var array<string, string> $carpetas */
            $carpetas = $manifiesto['carpetas'];
            foreach ($carpetas as $clave => $ruta) {
                $temporal = $ruta.'.restaurando-'.Str::uuid();
                File::ensureDirectoryExists($temporal, 0700);
                $preparadas[$ruta] = $temporal;

                $archivo = $this->carpeta($nombre)."/{$clave}.tar.gz";
                $lista = Process::timeout(1800)->run([$this->binario('tar'), '-tzf', $archivo]);
                $tipos = Process::timeout(1800)->run([$this->binario('tar'), '-tvzf', $archivo]);
                if ($lista->failed() || $tipos->failed()) {
                    throw new InstantaneaException("No se ha podido desempaquetar {$clave}.tar.gz.");
                }
                foreach (explode("\n", trim($lista->output())) as $entrada) {
                    if (! str_starts_with($entrada, basename($ruta).'/') || in_array('..', explode('/', $entrada), true)) {
                        throw new InstantaneaException('El archivo contiene rutas fuera de la carpeta esperada.');
                    }
                }
                foreach (explode("\n", trim($tipos->output())) as $entrada) {
                    if (! str_starts_with($entrada, '-') && ! str_starts_with($entrada, 'd')) {
                        throw new InstantaneaException('El archivo contiene enlaces o entradas especiales no admitidas.');
                    }
                }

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
    private function descartar(array $preparadas): void
    {
        foreach ($preparadas as $temporal) {
            File::deleteDirectory($temporal);
        }
    }

    /** Corta las demás conexiones a la base, para que pg_restore pueda borrar y crear. */
    private function cortarConexiones(Connection $exclusion): void
    {
        $pid = $exclusion->selectOne('SELECT pg_backend_pid() AS pid', [], false)->pid;
        $conexiones = DB::select("SELECT pid, usename, state FROM pg_stat_activity WHERE datname=current_database() AND backend_type='client backend' AND pid NOT IN (pg_backend_pid(), ?)", [$pid]);
        foreach ($conexiones as $conexion) {
            if ($conexion->state !== 'idle' || $conexion->usename !== $this->conexion()['username']) {
                throw new InstantaneaException('Hay conexiones activas o ajenas al destino certificado; no se puede restaurar.');
            }
        }
        foreach ($conexiones as $conexion) {
            if (! DB::selectOne('SELECT pg_terminate_backend(?) AS terminada', [$conexion->pid])->terminada) {
                throw new InstantaneaException('No se pudo cerrar una conexión inactiva del destino.');
            }
        }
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
    private function prepararSql(string $nombre): string
    {
        $carpeta = app(DestinoMundos::class)->control();
        File::ensureDirectoryExists($carpeta, 0700);
        $sql = $carpeta.'/volcado-'.Str::uuid().'.sql';
        try {
            $volcado = Process::timeout(1800)->run([
                $this->binario('pg_restore'), '--no-owner', '--no-privileges', '-f', $sql,
                $this->carpeta($nombre).'/'.self::VOLCADO,
            ]);
            if ($volcado->failed() || ! chmod($sql, 0600)) {
                throw new InstantaneaException('No se pudo preparar íntegramente el volcado.');
            }
        } catch (\Throwable $e) {
            File::delete($sql);
            throw $e;
        }

        return $sql;
    }

    private function restaurarBase(string $sql): void
    {
        $conexion = $this->conexion();
        $vaciar = app(DestinoMundos::class)->control().'/vaciando-'.Str::uuid().'.sql';
        try {
            File::put($vaciar, self::VACIAR_PUBLIC);
            $carga = Process::timeout(1800)->env($this->entornoPostgres())->run([
                $this->binario('psql'), '--no-psqlrc', '--quiet', '--single-transaction', '-v', 'ON_ERROR_STOP=1',
                '-h', (string) $conexion['host'], '-p', (string) $conexion['port'], '-U', (string) $conexion['username'],
                '-d', (string) $conexion['database'], '-f', $vaciar, '-f', $sql,
            ]);
            if ($carga->failed()) {
                throw new InstantaneaException('La carga transaccional del volcado ha fallado.');
            }
        } finally {
            File::delete($vaciar);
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
    private function intercambiarCarpetas(array $preparadas): void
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
        if (app()->isProduction()) {
            throw new InstantaneaException('Las instantáneas de mundos no están disponibles en producción.');
        }
        if (! File::isDirectory($this->ruta())) {
            return [];
        }

        $lista = [];
        foreach (File::directories($this->ruta()) as $directorio) {
            $nombre = basename($directorio);
            if (preg_match('/^[a-z0-9][a-z0-9._-]*$/', $nombre) === 1 && $this->existe($nombre)) {
                $manifiesto = $this->manifiesto($nombre);
                if (($manifiesto['nombre'] ?? null) === $nombre) {
                    $lista[] = $manifiesto;
                }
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
        $conexion = DB::connection()->getConfig();
        if (($conexion['driver'] ?? null) !== 'pgsql') {
            throw new InstantaneaException('Las instantáneas solo funcionan con PostgreSQL.');
        }

        $real = DB::connection()->selectOne('SELECT current_database() AS base, host(inet_server_addr()) AS servidor, inet_server_port() AS puerto, current_user AS usuario', [], false);
        if ($real->base !== $conexion['database'] || $real->usuario !== $conexion['username'] || $real->servidor === null || $real->puerto === null) {
            throw new InstantaneaException('No se puede identificar de forma inequívoca la conexión PostgreSQL del volcado.');
        }
        $conexion['host'] = $real->servidor;
        $conexion['port'] = $real->puerto;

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
