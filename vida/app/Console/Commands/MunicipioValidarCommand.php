<?php

namespace App\Console\Commands;

use App\Services\Municipios\PaqueteMunicipal;
use App\Services\Municipios\Validacion\ValidadorPaquete;
use Illuminate\Console\Command;
use Throwable;

/**
 * Valida un paquete municipal sin tocar la base de datos (separación del municipio de Madrid, tarea 2.2).
 * Termina con 1 si hay errores; los avisos de un paquete parcial no lo impiden.
 */
class MunicipioValidarCommand extends Command
{
    protected $signature = 'vida:municipio:validar
                            {slug : Paquete de database/municipios/}
                            {--ruta= : Carpeta del paquete, si no está en database/municipios/<slug>}';

    protected $description = 'Valida un paquete municipal (esquema y referencias cruzadas) sin escribir en la base de datos';

    public function handle(ValidadorPaquete $validador): int
    {
        try {
            $ruta = $this->option('ruta');
            $paquete = is_string($ruta) && $ruta !== ''
                ? PaqueteMunicipal::desde($ruta, (string) $this->argument('slug'))
                : PaqueteMunicipal::porSlug((string) $this->argument('slug'));
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $resultado = $validador->validar($paquete);

        foreach ($resultado->avisos as $aviso) {
            $this->warn('Aviso: '.$aviso);
        }
        foreach ($resultado->errores as $error) {
            $this->error('Error: '.$error);
        }

        $this->line(sprintf('Paquete %s: %d errores, %d avisos.', $paquete->slug, count($resultado->errores), count($resultado->avisos)));

        return $resultado->valido() ? self::SUCCESS : self::FAILURE;
    }
}
