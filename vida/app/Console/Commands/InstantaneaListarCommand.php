<?php

namespace App\Console\Commands;

use App\Services\Instantaneas\GestorInstantaneas;
use Illuminate\Console\Command;

class InstantaneaListarCommand extends Command
{
    /** @var string */
    protected $signature = 'vida:instantanea:listar';

    /** @var string */
    protected $description = 'Lista las instantáneas guardadas: nombre, fecha, commit y tamaño.';

    public function handle(GestorInstantaneas $gestor): int
    {
        $lista = $gestor->listar();
        if ($lista === []) {
            $this->info("No hay instantáneas en {$gestor->ruta()}.");

            return self::SUCCESS;
        }

        $this->table(['Nombre', 'Fecha', 'Commit', 'Base', 'Tamaño'], array_map(fn (array $m) => [
            $m['nombre'],
            $m['fecha'],
            substr((string) $m['commit'], 0, 8),
            $m['base'],
            self::tamano((int) $m['bytes']),
        ], $lista));

        return self::SUCCESS;
    }

    public static function tamano(int $bytes): string
    {
        return $bytes >= 1048576 ? sprintf('%.1f MB', $bytes / 1048576) : sprintf('%.0f KB', $bytes / 1024);
    }
}
