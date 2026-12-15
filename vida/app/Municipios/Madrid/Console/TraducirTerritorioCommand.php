<?php

namespace App\Municipios\Madrid\Console;

use App\Municipios\Madrid\Territorio\TraductorTerritorioMadrid;
use App\Services\Municipios\PaqueteMunicipal;
use Illuminate\Console\Command;

/**
 * Regenera `territorio/barrios.csv` y `territorio/secciones_censales.csv` del paquete de Madrid
 * desde los ficheros del Ayuntamiento de `territorio/fuentes/`. Solo escribe ficheros del
 * repositorio: no toca la base de datos.
 */
class TraducirTerritorioCommand extends Command
{
    protected $signature = 'madrid:territorio:traducir';

    protected $description = 'Traduce los ficheros del territorio de Madrid a los CSV del paquete municipal';

    public function handle(TraductorTerritorioMadrid $traductor): int
    {
        $paquete = PaqueteMunicipal::porSlug('madrid');

        $barrios = $traductor->barrios($paquete);
        $traductor->escribir($paquete->ruta('territorio/barrios.csv'), TraductorTerritorioMadrid::BARRIOS, $barrios);
        $secciones = $traductor->secciones($paquete);
        $traductor->escribir($paquete->ruta('territorio/secciones_censales.csv'), TraductorTerritorioMadrid::SECCIONES, $secciones);

        $this->info(count($barrios).' barrios y '.count($secciones).' secciones censales escritos en el paquete madrid.');

        return self::SUCCESS;
    }
}
