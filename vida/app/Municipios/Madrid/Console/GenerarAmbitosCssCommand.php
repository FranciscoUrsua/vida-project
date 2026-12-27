<?php

namespace App\Municipios\Madrid\Console;

use App\Municipios\Madrid\Territorio\RepartoBarriosCss;
use App\Services\Municipios\PaqueteMunicipal;
use Illuminate\Console\Command;

/**
 * Regenera `centros/ambitos.yaml` del paquete de Madrid desde sus centros y sus barrios
 * (`RepartoBarriosCss`). Solo escribe ese fichero del repositorio: no toca la base de datos.
 */
class GenerarAmbitosCssCommand extends Command
{
    protected $signature = 'madrid:ambitos:generar';

    protected $description = 'Genera los ámbitos por barrios de los CSS de Madrid en el paquete municipal (criterio provisional)';

    private const CABECERA = <<<'YAML'
        # Ámbitos territoriales de los centros de servicios sociales (CSS) de Madrid, por barrios.
        #
        # CRITERIO PROVISIONAL POR BARRIOS aprobado por Francisco el 27 dic 2026 (DS-2026-12-26-06).
        # No procede de una fuente oficial de zonas de influencia: en producción real se trabaja por
        # secciones censales, con un reparto más granular.
        #
        # - Distrito con un solo CSS: todos sus barrios.
        # - Distrito con varios CSS: sus barrios, por orden alfabético, en tramos seguidos entre los CSS,
        #   también por orden alfabético; los primeros tramos llevan un barrio más si no salen iguales.
        #
        # Generado con `php artisan madrid:ambitos:generar` desde centros/centros.yaml y
        # territorio/barrios.csv. No editar a mano.

        YAML;

    public function handle(RepartoBarriosCss $reparto): int
    {
        $paquete = PaqueteMunicipal::porSlug('madrid');
        $ambitos = $reparto->delPaquete($paquete);
        file_put_contents($paquete->ruta('centros/ambitos.yaml'), $this->contenido($ambitos));

        $this->info(count($ambitos).' CSS y '.array_sum(array_map(fn (array $a) => count($a['barrios']), $ambitos)).' barrios escritos en el paquete madrid.');

        return self::SUCCESS;
    }

    /** @param list<array{centro: string, nombre: string, distrito: string, barrios: list<string>}> $ambitos */
    private function contenido(array $ambitos): string
    {
        $yaml = self::CABECERA."ambitos:\n";
        foreach ($ambitos as $ambito) {
            $barrios = implode(', ', array_map(fn (string $b) => "'{$b}'", $ambito['barrios']));
            $yaml .= "# Distrito {$ambito['distrito']} · {$ambito['nombre']}\n- centro: {$ambito['centro']}\n  tipo: barrios\n  barrios: [{$barrios}]\n";
        }

        return $yaml;
    }
}
