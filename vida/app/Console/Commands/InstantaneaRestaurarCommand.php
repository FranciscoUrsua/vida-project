<?php

namespace App\Console\Commands;

use App\Services\Instantaneas\GestorInstantaneas;
use Illuminate\Console\Command;

class InstantaneaRestaurarCommand extends Command
{
    protected $signature = 'vida:instantanea:restaurar
        {nombre : Nombre de la instantánea}
        {--confirmar : Confirma expresamente la pérdida de toda actividad posterior}';

    protected $description = 'Restaura globalmente un punto en un destino de prueba habilitado.';

    public function handle(GestorInstantaneas $gestor): int
    {
        $nombre = (string) $this->argument('nombre');
        try {
            $manifiesto = $gestor->comprobarRestaurable($nombre);
            $this->warn("Se devolverá la base «{$manifiesto['base']}» y sus ficheros al {$manifiesto['fecha']}. Se pierde toda la actividad y configuración posterior.");
            $confirmacion = $this->option('confirmar') ? $nombre : ($this->input->isInteractive() ? $this->ask("Escribe «{$nombre}» para confirmar") : null);
            $gestor->restaurar($nombre, (string) $confirmacion);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Instantánea «{$nombre}» restaurada.");

        return self::SUCCESS;
    }
}
