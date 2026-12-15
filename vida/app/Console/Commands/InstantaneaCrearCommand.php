<?php

namespace App\Console\Commands;

use App\Services\Instantaneas\GestorInstantaneas;
use App\Services\Instantaneas\InstantaneaException;
use Illuminate\Console\Command;

class InstantaneaCrearCommand extends Command
{
    /** @var string */
    protected $signature = 'vida:instantanea:crear
        {nombre : Nombre de la instantánea (minúsculas, cifras, punto, guion y guion bajo)}
        {--sobrescribir : Sustituye la instantánea si ya existe, sin preguntar}';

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
            $manifiesto = $gestor->crear($nombre, $sobrescribir);
        } catch (InstantaneaException $e) {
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
