<?php

namespace App\Console\Commands;

use App\Services\Instantaneas\GestorInstantaneas;
use Illuminate\Console\Command;

class InstantaneaCrearCommand extends Command
{
    /** @var string */
    protected $signature = 'vida:instantanea:crear
        {nombre : Nombre de la instantánea (minúsculas, cifras, punto, guion y guion bajo)}
        {--sobrescribir : Sustituye la instantánea si ya existe, sin preguntar}
        {--limpia : Punto de partida sin datos simulados}
        {--certificar : Certifica expresamente que el punto limpio está preparado}';

    /** @var string */
    protected $description = 'Guarda la base de datos y los ficheros de storage/app y de los documentos como punto de restauración.';

    public function handle(GestorInstantaneas $gestor): int
    {
        $nombre = (string) $this->argument('nombre');

        try {
            $sobrescribir = (bool) $this->option('sobrescribir');
            if (! $sobrescribir && $gestor->existe($nombre)) {
                if (! $this->confirm("Ya existe la instantánea «{$nombre}». ¿Sustituirla?")) {
                    $this->warn('No se ha cambiado nada.');

                    return self::FAILURE;
                }
                $sobrescribir = true;
            }

            $inicio = microtime(true);
            $limpia = (bool) $this->option('limpia');
            $certificada = (bool) $this->option('certificar');
            if ($limpia && ! $certificada && $this->input->isInteractive()) {
                $certificada = $this->confirm('¿Certificas que el punto contiene la configuración de partida sin datos simulados ni actividad de prueba?');
            }
            $manifiesto = $gestor->crear($nombre, $sobrescribir, $limpia ? 'limpia' : 'trabajo', $certificada);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Instantánea «%s» creada en %s (%s, %.0f s). Base %s, commit %s, última migración %s.',
            $nombre,
            $gestor->carpeta($nombre),
            InstantaneaListarCommand::tamano((int) $manifiesto['bytes']),
            microtime(true) - $inicio,
            $manifiesto['base'],
            substr((string) $manifiesto['commit'], 0, 8),
            $manifiesto['ultima_migracion'],
        ));

        return self::SUCCESS;
    }
}
