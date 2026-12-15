<?php

namespace App\Console\Commands;

use App\Services\Instantaneas\GestorInstantaneas;
use App\Services\Instantaneas\InstantaneaException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;

/**
 * Devuelve todo el entorno al momento de la instantánea: lo hecho después se pierde, también en
 * la base local si apunta a la de staging. Las carpetas se desempaquetan antes de tocar la base,
 * para que un fallo a mitad no deje ni la base ni los ficheros a medias.
 */
class InstantaneaRestaurarCommand extends Command
{
    /** Comprobaciones de los datos de demo que se lanzan al terminar: todas las registradas con este nombre. */
    public const COMPROBACIONES = '/^demo:[a-z0-9_-]+:comprobar$/';

    /** @var string */
    protected $signature = 'vida:instantanea:restaurar
        {nombre : Nombre de la instantánea}
        {--confirmar : No pide escribir el nombre para confirmar}';

    /** @var string */
    protected $description = 'Restaura la base de datos y los ficheros de una instantánea (nunca en producción).';

    public function handle(GestorInstantaneas $gestor): int
    {
        $nombre = (string) $this->argument('nombre');

        try {
            $manifiesto = $gestor->comprobarRestaurable($nombre);
        } catch (InstantaneaException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->warn("Se va a devolver la base «{$manifiesto['base']}» y sus ficheros al {$manifiesto['fecha']} (commit ".substr((string) $manifiesto['commit'], 0, 8).'). Lo hecho después se pierde.');
        if (! $this->option('confirmar') && $this->ask("Escribe «{$nombre}» para confirmar") !== $nombre) {
            $this->warn('No se ha cambiado nada.');

            return self::FAILURE;
        }

        $inicio = microtime(true);
        $mantenimiento = (bool) config('vida.instantaneas.mantenimiento', true);
        if ($mantenimiento) {
            Artisan::call('down', ['--render' => 'errors::503', '--retry' => 30]);
        }

        $preparadas = [];
        try {
            $preparadas = $gestor->prepararCarpetas($nombre, $manifiesto);
            $this->line('Conexiones cortadas: '.$gestor->cortarConexiones());
            $gestor->restaurarBase($nombre);
            $gestor->intercambiarCarpetas($preparadas);
            $preparadas = [];

            /** @var array<string, array<string, mixed>> $tras */
            $tras = config('vida.instantaneas.tras_restaurar', [
                'migrate' => ['--force' => true],
                'optimize:clear' => [],
                'queue:restart' => [],
            ]);
            foreach ($tras as $comando => $argumentos) {
                Artisan::call($comando, $argumentos, $this->output);
            }
            $this->ajustarPermisos();
        } catch (\Throwable $e) {
            $gestor->descartar($preparadas);
            $this->error('La restauración no ha terminado: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            if ($mantenimiento) {
                Artisan::call('up');
            }
        }

        $this->info(sprintf('Instantánea «%s» restaurada en %.0f s.', $nombre, microtime(true) - $inicio));

        $codigo = self::SUCCESS;
        foreach (array_keys(Artisan::all()) as $comando) {
            if (preg_match(self::COMPROBACIONES, $comando) === 1 && $this->call($comando) !== self::SUCCESS) {
                $codigo = self::FAILURE;
            }
        }

        return $codigo;
    }

    /**
     * Como el despliegue: storage y bootstrap/cache con escritura para el grupo, para que el
     * usuario del despliegue y el del servidor web compartan los ficheros restaurados. Solo se
     * pueden cambiar los ficheros propios; el resto se avisa y se sigue.
     */
    private function ajustarPermisos(): void
    {
        $resultado = Process::run(['chmod', '-R', 'ug+rwX', storage_path(), base_path('bootstrap/cache')]);
        if ($resultado->failed()) {
            $this->warn('No se han podido ajustar todos los permisos de storage: '.trim($resultado->errorOutput()));
        }
    }
}
