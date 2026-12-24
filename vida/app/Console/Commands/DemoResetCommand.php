<?php

namespace App\Console\Commands;

use App\Services\Instantaneas\GestorInstantaneas;
use Illuminate\Console\Command;

class DemoResetCommand extends Command
{
    protected $signature = 'demo:reset
        {--world= : Identidad del mundo que se cargará}
        {--punto-limpio= : Punto limpio certificado}
        {--confirmar : Confirma expresamente la pérdida de toda actividad posterior}';

    protected $description = 'Reemplaza todos los mundos restaurando un punto limpio certificado.';

    public function handle(GestorInstantaneas $gestor): int
    {
        if (app()->isProduction()) {
            $this->error('Este comando NO puede ejecutarse en entorno de producción.');

            return self::FAILURE;
        }
        $nombre = (string) $this->option('punto-limpio');
        $mundo = (string) $this->option('world');
        if ($nombre === '' || $mundo === '') {
            $this->error('El reset antiguo permanece deshabilitado. El reemplazo requiere --punto-limpio y --world.');

            return self::FAILURE;
        }
        try {
            $manifiesto = $gestor->comprobarRestaurable($nombre);
            $this->warn("Se perderá toda actividad y configuración posterior al punto {$nombre} ({$manifiesto['fecha']}, base {$manifiesto['base']}). Se cargará {$mundo}.");
            $confirmacion = $this->option('confirmar') ? $nombre : ($this->input->isInteractive() ? $this->ask("Escribe «{$nombre}» para confirmar") : null);
            $gestor->restaurar($nombre, (string) $confirmacion, $mundo);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Mundo {$mundo} cargado desde el punto limpio {$nombre}.");

        return self::SUCCESS;
    }
}
