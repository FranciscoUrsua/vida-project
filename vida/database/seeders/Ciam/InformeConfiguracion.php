<?php

namespace Database\Seeders\Ciam;

use Illuminate\Console\Command;

/**
 * Lo que la configuración ha creado y lo que ya existía y no ha tocado, para decirlo por consola.
 */
class InformeConfiguracion
{
    /** @var array<string, list<string>> */
    private array $creados = [];

    /** @var array<string, list<string>> */
    private array $existentes = [];

    public function __construct(private readonly ?Command $command) {}

    public function creado(string $clase, string $nombre): void
    {
        $this->creados[$clase][] = $nombre;
    }

    public function existente(string $clase, string $nombre): void
    {
        $this->existentes[$clase][] = $nombre;
        $this->command?->line("  {$clase} «{$nombre}» ya existe: no se toca.");
    }

    public function aviso(string $texto): void
    {
        $this->command?->warn('  '.$texto);
    }

    /** @return array<string, list<string>> */
    public function creados(): array
    {
        return $this->creados;
    }

    public function resumen(): void
    {
        foreach ($this->creados as $clase => $nombres) {
            $this->command?->info(sprintf('%s: %d creados.', $clase, count($nombres)));
        }
        foreach ($this->existentes as $clase => $nombres) {
            $this->command?->info(sprintf('%s: %d ya existían.', $clase, count($nombres)));
        }
    }
}
