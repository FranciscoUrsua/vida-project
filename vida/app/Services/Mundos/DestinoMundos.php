<?php

namespace App\Services\Mundos;

use App\Services\Instantaneas\RutasInstantaneas;
use Database\Seeders\Demo\CredencialesDemo;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/** Identifica el destino real; habilitar las operaciones globales exige certificarlo. */
final class DestinoMundos
{
    public function __construct(private readonly RutasInstantaneas $rutas) {}

    /** @return array{entorno: string, base: array<string, mixed>, carpetas: array<string, string>, credenciales: string, control: string, instantaneas: string, mantenimiento: string, sesiones: string, cache: string, cola: string} */
    public function identidad(): array
    {
        $conexion = DB::connection();
        if ($conexion->getDriverName() !== 'pgsql') {
            throw new RechazoOperacionMundosException('El destino de mundos debe usar PostgreSQL.');
        }
        $base = self::identidadBase($conexion);

        return [
            'entorno' => app()->environment(),
            'base' => $base,
            'carpetas' => array_map($this->rutaReal(...), $this->rutas->carpetasDeFicheros()),
            'credenciales' => $this->rutaReal(app(CredencialesDemo::class)->ruta()),
            'control' => $this->rutaReal($this->control()),
            'instantaneas' => $this->rutaReal($this->rutas->ruta()),
            'mantenimiento' => $this->rutaReal(storage_path('framework/down')),
            'sesiones' => config('session.driver') === 'file' ? $this->rutaReal((string) config('session.files')) : (string) config('session.driver'),
            'cache' => (string) config('cache.default'),
            'cola' => (string) config('queue.default'),
        ];
    }

    public function huella(): string
    {
        return hash('sha256', json_encode($this->identidad(), JSON_THROW_ON_ERROR));
    }

    public function control(): string
    {
        return rtrim((string) config('vida.mundos.control'), '/');
    }

    /** @return array<string, mixed> */
    public static function identidadBase(Connection $conexion): array
    {
        return (array) $conexion->selectOne('SELECT current_database() AS base, host(inet_server_addr()) AS servidor, inet_server_port() AS puerto, current_user AS usuario, oid FROM pg_database WHERE datname=current_database()', [], false);
    }

    /** @return list<string> */
    public function recursos(): array
    {
        return [...array_values($this->rutas->carpetasDeFicheros()), app(CredencialesDemo::class)->ruta(), $this->control()];
    }

    public function exigirHabilitado(): void
    {
        if (app()->isProduction()) {
            throw new RechazoOperacionMundosException('Las instantáneas de mundos no se restauran en producción.');
        }
        if (! config('vida.mundos.destructivos') || ! hash_equals($this->huella(), (string) config('vida.mundos.destino'))) {
            throw new RechazoOperacionMundosException('El destino real no está habilitado y certificado para las operaciones globales de mundos.');
        }
        $identidad = $this->identidad();
        foreach (array_keys($identidad['carpetas']) as $clave) {
            if (! preg_match('/^[a-z0-9_-]+$/', $clave)) {
                throw new RechazoOperacionMundosException('Nombre de carpeta de instantánea no válido.');
            }
        }
        $custodia = (string) config('documentos.disco');
        $rutaCustodia = $this->rutaReal((string) config("filesystems.disks.{$custodia}.root"));
        if (config("filesystems.disks.{$custodia}.driver") !== 'local' || ! collect($identidad['carpetas'])->contains(fn (string $ruta) => $rutaCustodia === $ruta || str_starts_with($rutaCustodia.'/', $ruta.'/'))) {
            throw new RechazoOperacionMundosException('La custodia efectiva debe estar incluida en las carpetas locales certificadas.');
        }
        if (is_link(app(CredencialesDemo::class)->ruta())) {
            throw new RechazoOperacionMundosException('Las credenciales del destino deben ser un fichero local directamente gestionado.');
        }
        foreach ($identidad['carpetas'] as $carpeta) {
            foreach ([$identidad['control'], $identidad['instantaneas'], $identidad['credenciales'], $identidad['mantenimiento']] as $externa) {
                if ($externa === $carpeta || str_starts_with($externa.'/', $carpeta.'/')) {
                    throw new RechazoOperacionMundosException('Los registros de control, instantáneas y credenciales deben estar fuera de las carpetas restauradas.');
                }
            }
        }
        if (str_starts_with($identidad['control'].'/', $identidad['instantaneas'].'/') || str_starts_with($identidad['instantaneas'].'/', $identidad['control'].'/')) {
            throw new RechazoOperacionMundosException('El control de operaciones y los puntos de restauración requieren rutas independientes.');
        }
        if (config('app.maintenance.driver') !== 'file') {
            throw new RechazoOperacionMundosException('El mantenimiento de un destino restaurable debe persistir fuera de la base.');
        }
        if (config('session.driver') === 'file' && ! str_starts_with($identidad['sesiones'].'/', $this->rutaReal(storage_path('framework')).'/')) {
            throw new RechazoOperacionMundosException('No se puede verificar el aislamiento de las sesiones locales.');
        }
        if (! config('vida.instantaneas.mantenimiento') && ! (app()->environment('testing') && preg_match('/^vida_testing(?:_test_[0-9]+)?$/', $identidad['base']['base']))) {
            throw new RechazoOperacionMundosException('El destino necesita mantenimiento para operaciones globales.');
        }
        $cola = config('queue.default');
        $cache = config('cache.default');
        if (! in_array(config("queue.connections.{$cola}.driver"), ['database', 'sync'], true)
            || ! in_array(config("cache.stores.{$cache}.driver"), ['database', 'file', 'array'], true)
            || ! in_array(config('session.driver'), ['database', 'file', 'array'], true)) {
            throw new RechazoOperacionMundosException('No se puede verificar el aislamiento de la cola, caché y sesiones del destino.');
        }
        foreach ([config("queue.connections.{$cola}.connection"), config("cache.stores.{$cache}.connection"), config("cache.stores.{$cache}.lock_connection"), config('session.connection')] as $conexion) {
            if ($conexion !== null && $conexion !== config('database.default')) {
                throw new RechazoOperacionMundosException('La cola, caché y sesiones deben usar los recursos del destino certificado.');
            }
        }
    }

    private function rutaReal(string $ruta): string
    {
        if (! str_starts_with($ruta, '/') || str_contains($ruta, '/..') || $ruta === '/') {
            throw new RechazoOperacionMundosException('El destino contiene una ruta no válida.');
        }
        $real = realpath($ruta);
        if ($real !== false) {
            return $real;
        }

        return $this->rutaReal(dirname($ruta)).'/'.basename($ruta);
    }
}
