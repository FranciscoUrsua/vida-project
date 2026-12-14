<?php

namespace App\Console\Commands;

use App\Services\Municipios\Carga\CargadorPaquete;
use App\Services\Municipios\PaqueteMunicipal;
use Illuminate\Console\Command;
use Throwable;

/**
 * Carga un paquete municipal (separación del municipio de Madrid, tarea 2.3). Funciona en
 * producción: son datos de producción, y solo crea lo que falta.
 */
class MunicipioCargarCommand extends Command
{
    protected $signature = 'vida:municipio:cargar
                            {slug : Paquete de database/municipios/}
                            {--solo= : Módulos que cargar, separados por comas (por defecto, todos los del manifiesto)}
                            {--dry-run : Informa de lo que haría sin escribir nada}
                            {--ruta= : Carpeta del paquete, si no está en database/municipios/<slug>}';

    protected $description = 'Carga un paquete municipal: crea lo que falta y no modifica lo que existe';

    public function handle(CargadorPaquete $cargador): int
    {
        try {
            $ruta = $this->option('ruta');
            $paquete = is_string($ruta) && $ruta !== ''
                ? PaqueteMunicipal::desde($ruta, (string) $this->argument('slug'))
                : PaqueteMunicipal::porSlug((string) $this->argument('slug'));
            $solo = is_string($this->option('solo')) && $this->option('solo') !== ''
                ? array_map('trim', explode(',', $this->option('solo')))
                : null;
            $simular = (bool) $this->option('dry-run');

            ['validacion' => $validacion, 'informe' => $informe] = $cargador->cargar($paquete, $solo, $simular);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($informe === null) {
            foreach ($validacion->errores as $error) {
                $this->error('Error: '.$error);
            }
            $this->error('El paquete tiene errores: no se ha cargado nada.');

            return self::FAILURE;
        }

        if ($simular) {
            $this->warn('Simulación (--dry-run): no se ha escrito nada.');
        }
        foreach ($informe->modulos() as $modulo => $datos) {
            $this->line(sprintf('<info>%s</info>: %d creados, %d ya existentes, %d distintos del paquete, %d omitidos.', $modulo, count($datos['creados']), $datos['existentes'], count($datos['distintos']), count($datos['omitidos'])));
            foreach ($datos['distintos'] as $distinto) {
                $this->line('  Distinto del paquete (no se toca): '.$distinto);
            }
            foreach ($datos['omitidos'] as $omitido) {
                $this->line('  Omitido: '.$omitido);
            }
            foreach ($datos['avisos'] as $aviso) {
                $this->line('  Aviso: '.$aviso);
            }
        }
        foreach ($informe->pendientesVerificar() as $pendiente) {
            $this->line('Pendiente de verificar: '.$pendiente);
        }

        return self::SUCCESS;
    }
}
