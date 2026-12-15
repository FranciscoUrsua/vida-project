<?php

namespace App\Console\Commands;

use App\Services\Geocodificacion\Callejero\ImportacionCallejeroException;
use App\Services\Geocodificacion\Callejero\ImportadorCallejero;
use App\Services\Geocodificacion\Callejero\ImportadoresCallejero;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;

/**
 * Actualiza la copia local del callejero oficial del municipio, con el importador que declara el
 * paquete municipal cargado (tarea 3.3). Sin importador, termina con error sin descargar nada.
 *
 * Sin opciones, descarga la versión vigente de la fuente del municipio; con `--fichero`, importa
 * un fichero local (tests y emergencias). Si algo falla, la copia anterior se conserva.
 * Planificado semanalmente (routes/console.php).
 *
 * Uso:
 *   php artisan callejero:importar
 *   php artisan callejero:importar --fichero=/ruta/callejero_vigente_numeraciones_202611.csv
 *
 * @see docs/instrucciones-cli/2026-11-callejero-madrid.md
 */
class ImportarCallejeroCommand extends Command
{
    protected $signature = 'callejero:importar
                            {--fichero= : fichero local con el formato del callejero del municipio, en vez de descargarlo}';

    protected $description = 'Importa el callejero oficial del municipio (números con distrito, barrio, sección y coordenadas)';

    public function handle(ImportadoresCallejero $importadores, ImportadorCallejero $importador): int
    {
        $fuente = $importadores->delPaqueteCargado();
        if ($fuente === null) {
            $this->error('El paquete municipal cargado no declara un importador del callejero (adaptadores.importador_callejero de municipio.yaml), o no hay ningún paquete cargado. No se descarga nada.');

            return self::FAILURE;
        }

        $local = $this->option('fichero');
        $temporal = null;

        try {
            if ($local !== null) {
                if (! is_file($local)) {
                    $this->error("No existe el fichero {$local}.");

                    return self::FAILURE;
                }

                $ruta = $local;
                $version = $fuente->versionDe($local);
                $origen = (string) realpath($local);
            } else {
                ['url' => $origen, 'version' => $version] = $fuente->recursoVigente();
                $this->line("Descargando la versión {$version}…");
                $ruta = $temporal = storage_path('app/callejero/callejero-'.getmypid().'.csv');
                $fuente->descargar($origen, $ruta);
            }

            $importacion = $importador->importar($ruta, $version, $origen, $fuente);
        } catch (ImportacionCallejeroException|ConnectionException $e) {
            Log::warning('callejero:importar: '.$e->getMessage());
            $this->error($e->getMessage().' La copia anterior del callejero se conserva.');

            return self::FAILURE;
        } finally {
            if ($temporal !== null && is_file($temporal)) {
                unlink($temporal);
            }
        }

        $this->info("Callejero importado: {$importacion->numeros} números (versión {$importacion->version}, {$importacion->descartados} filas descartadas).");

        return self::SUCCESS;
    }
}
