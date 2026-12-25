<?php

namespace App\Services\Instantaneas;

use App\Models\MunicipioPaquete;
use App\Services\Mundos\CargaMundo;
use App\Services\Mundos\DestinoMundos;
use App\Services\Mundos\ExclusionOperaciones;
use App\Services\Mundos\RegistroOperaciones;
use Database\Seeders\Demo\CredencialesDemo;
use Database\Seeders\Demo\DemoMundoAditivoBuilder;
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

    public function __construct(
        private readonly RutasInstantaneas $rutas,
        private readonly DestinoMundos $destino,
        private readonly RegistroOperaciones $registro,
        private readonly ExclusionOperaciones $exclusion,
        private readonly CredencialesDemo $credenciales,
        private readonly CargaMundo $carga,
        private readonly DemoWorldLoader $cargador,
        private readonly VolcadoPostgres $volcado,
        private readonly AlmacenCarpetasInstantanea $almacen,
    ) {}

    public function ruta(): string
    {
        return $this->rutas->ruta();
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
        return $this->rutas->carpetasDeFicheros();
    }

    /**
     * @return array<string, mixed> El manifiesto guardado.
     */
    public function crear(string $nombre, bool $sobrescribir = false, string $tipo = 'trabajo', bool $certificar = false, ?string $idOperacion = null): array
    {
        $destino = $this->destino;
        $destino->exigirHabilitado();
        if (! in_array($tipo, ['limpia', 'trabajo'], true) || ($tipo === 'limpia' && ! $certificar)) {
            throw new InstantaneaException('Un punto limpio exige certificación explícita de su preparación.');
        }

        $registro = ['id' => $idOperacion ?? (string) Str::uuid(), 'solicitante' => Auth::id() ?? 'consola', 'fecha' => now()->toIso8601String(),
            'destino' => $destino->huella(), 'accion' => 'crear', 'punto' => $nombre, 'estado' => 'en_curso'];
        $this->registro->guardar($registro);
        try {
            $resultado = $this->exclusion->ejecutar($this->recursos(), function () use ($nombre, $sobrescribir, $tipo): array {
                $this->exigirColaVacia();
                if ($tipo === 'limpia' && (DB::table('demo_world_registros')->exists() || DB::table('demo_mundos')->exists() || DB::table('ciudadanos')->exists())) {
                    throw new InstantaneaException('El entorno contiene mundos o actividad de prueba; no se puede certificar como limpio.');
                }

                return $this->crearBloqueado($nombre, $sobrescribir, $tipo);
            }, esperar: true, global: true);
        } catch (\Throwable $e) {
            $registro['estado'] = 'fallida';
            $this->registro->guardar($registro);
            throw $e;
        }
        $registro['estado'] = 'completada';
        $this->registro->guardar($registro);

        return $resultado;
    }

    /** @return list<string> */
    private function recursos(): array
    {
        return [...$this->destino->recursos(), $this->ruta()];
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
            $rutaCredenciales = $this->credenciales->ruta();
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
                'destino' => $this->destino->identidad(),
                'huella_destino' => $this->destino->huella(),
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

        $this->destino->exigirHabilitado();
        $manifiesto = $this->manifiesto($nombre);
        if (($manifiesto['base'] ?? null) !== $this->nombreBase()) {
            throw new InstantaneaException("La instantánea es de la base «{$manifiesto['base']}» y la conexión actual usa «{$this->nombreBase()}».");
        }
        if (($manifiesto['formato'] ?? null) !== 1 || ($manifiesto['nombre'] ?? null) !== $nombre || ! in_array($manifiesto['tipo'] ?? null, ['limpia', 'trabajo', 'recuperacion'], true)
            || ($manifiesto['destino'] ?? null) !== $this->destino->identidad()
            || ($manifiesto['huella_destino'] ?? null) !== $this->destino->huella()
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
        $exclusion = $this->exclusion;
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
                'destino' => $this->destino->huella(), 'punto' => $nombre, 'mundo' => $mundo,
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
                    $this->carga->cargarDentroDeOperacion($mundo, $conexion, $informar);
                    DemoMundoAditivoBuilder::comprobarResultado($config);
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
        $config = $this->cargador->load($mundo);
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
        $this->registro->guardar($registro);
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
        $registro = $this->registro->obtener($id);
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
            $preparadas = [];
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
        $this->almacen->restaurarCredenciales(
            $this->credenciales->ruta(),
            $this->carpeta($nombre),
            $manifiesto,
            self::CREDENCIALES,
        );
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
        return $this->almacen->prepararCarpetas($this->carpeta($nombre), $manifiesto);
    }

    /**
     * @param array<string, string> $preparadas
     */
    private function descartar(array $preparadas): void
    {
        $this->almacen->descartar($preparadas);
    }

    /** Corta las demás conexiones a la base, para que pg_restore pueda borrar y crear. */
    private function cortarConexiones(Connection $exclusion): void
    {
        $this->volcado->cortarConexiones($exclusion);
    }

    /**
     * Borra lo que el usuario de la aplicación tiene en `public`: extensiones, tablas, vistas,
     * secuencias, funciones y tipos. En cascada, para que lo creado después de la instantánea
     * (claves foráneas incluidas) no bloquee nada.
     */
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
        return $this->volcado->prepararSql(
            $this->carpeta($nombre),
            $this->destino->control(),
            self::VOLCADO,
        );
    }

    private function restaurarBase(string $sql): void
    {
        $this->volcado->restaurarBase($sql, $this->destino->control());
    }

    /**
     * Cambia cada carpeta por la desempaquetada. La actual se aparta antes y solo se borra cuando
     * la nueva ya está en su sitio.
     *
     * @param array<string, string> $preparadas
     */
    private function intercambiarCarpetas(array $preparadas): void
    {
        $this->almacen->intercambiarCarpetas($preparadas);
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
        return $this->volcado->nombreBase();
    }

    private function volcarBase(string $fichero): void
    {
        $this->volcado->volcarBase($fichero);
    }

    private function empaquetar(string $ruta, string $fichero): void
    {
        $this->almacen->empaquetar($ruta, $fichero);
    }

    private function commit(): ?string
    {
        // Lanzada como www-data, git rechaza un repositorio de otro propietario («dubious ownership»)
        $resultado = Process::path(base_path())->run(['git', '-c', 'safe.directory=*', 'rev-parse', 'HEAD']);

        return $resultado->successful() ? trim($resultado->output()) : null;
    }

    private function validarNombre(string $nombre): void
    {
        if (preg_match('/^[a-z0-9][a-z0-9._-]*$/', $nombre) !== 1) {
            throw new InstantaneaException("Nombre de instantánea no válido: «{$nombre}». Solo minúsculas, cifras, punto, guion y guion bajo.");
        }
    }
}
