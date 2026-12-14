<?php

namespace App\Console\Commands;

use App\Models\MunicipioPaquete;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Qué paquete municipal tiene la instalación y qué le falta para que un centro funcione con sus
 * datos (separación del municipio de Madrid, tarea 2.3). Es el sitio donde mirar en vez de los
 * avisos que antes se perdían en la consola de los seeders.
 */
class MunicipioEstadoCommand extends Command
{
    protected $signature = 'vida:municipio:estado';

    protected $description = 'Paquete municipal cargado y lo que falta en la instalación';

    public function handle(): int
    {
        $ultimo = MunicipioPaquete::ultimo();
        if ($ultimo === null) {
            $this->warn('Sin paquete municipal.');
        } else {
            $this->info(sprintf('Paquete %s, versión %d, cargado el %s por %s (módulos: %s).', $ultimo->slug, $ultimo->version, $ultimo->created_at->format('d/m/Y H:i'), $ultimo->usuario, implode(', ', $ultimo->modulos)));
            foreach ($ultimo->resumen['parciales'] ?? [] as $fichero) {
                $this->line("Parcial: {$fichero} no tiene todavía todos los registros (D1).");
            }
        }

        $faltas = array_filter([
            'sin tipos de centro' => DB::table('tipos_centro')->doesntExist(),
            'sin tipos de plan' => DB::table('tipos_plan')->doesntExist(),
            'sin territorio (distritos)' => DB::table('distritos')->doesntExist(),
            'sin territorio (secciones censales)' => DB::table('secciones_censales')->doesntExist(),
            'sin unidades organizativas' => DB::table('unidades_organizativas')->whereNull('deleted_at')->doesntExist(),
        ]);
        foreach (array_keys($faltas) as $falta) {
            $this->warn('Falta: '.$falta.'.');
        }

        if ($ultimo !== null) {
            foreach ($ultimo->resumen['modulos'] ?? [] as $modulo => $datos) {
                foreach ($datos['omitidos'] ?? [] as $omitido) {
                    $this->line("Omitido en la última carga ({$modulo}): {$omitido}");
                }
            }
            foreach ($ultimo->resumen['pendientes_verificar'] ?? [] as $pendiente) {
                $this->line('Pendiente de verificar: '.$pendiente);
            }
        }

        return self::SUCCESS;
    }
}
