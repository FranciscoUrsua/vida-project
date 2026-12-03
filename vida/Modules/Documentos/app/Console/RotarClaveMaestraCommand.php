<?php

namespace Modules\Documentos\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Documentos\Contracts\ProveedorClavesMaestras;
use Modules\Documentos\Models\DocumentoVersion;

/**
 * Rotación de la clave maestra de documentos (B20).
 *
 * El cifrado es por sobre: cada versión tiene su clave de datos, envuelta con la clave
 * maestra. Rotar es volver a envolver esas claves con la clave vigente; los ficheros no se
 * tocan. Antes, la clave nueva va en `DOCUMENTOS_CLAVE_MAESTRA_FICHERO` y la anterior en
 * `DOCUMENTOS_CLAVES_ANTERIORES_FICHEROS`; después, la anterior se retira de la
 * configuración. La salida solo muestra recuentos e ids de versión.
 */
class RotarClaveMaestraCommand extends Command
{
    /** @var string */
    protected $signature = 'documentos:rotar-clave';

    /** @var string */
    protected $description = 'Vuelve a envolver con la clave maestra vigente las claves de datos cifradas con una anterior';

    public function handle(ProveedorClavesMaestras $claves): int
    {
        $actual = $claves->idClaveActual();
        $pendientes = DocumentoVersion::query()
            ->whereNotNull('clave_cifrada')
            ->where('id_clave_maestra', '!=', $actual);

        $total = (clone $pendientes)->count();
        $this->info("Clave vigente: {$actual}. Versiones por volver a envolver: {$total}.");

        $rotadas = 0;
        $fallidas = 0;

        $pendientes->chunkById(200, function ($versiones) use ($claves, &$rotadas, &$fallidas): void {
            foreach ($versiones as $version) {
                try {
                    $claveDatos = $claves->descifrarClave((string) $version->clave_cifrada, (string) $version->id_clave_maestra);
                    $nueva = $claves->cifrarClave($claveDatos);
                    sodium_memzero($claveDatos);

                    // Sin pasar por el modelo: es una operación técnica, no un cambio del documento.
                    DB::table('documento_versiones')->where('id', $version->id)->update([
                        'clave_cifrada' => $nueva['clave_cifrada'],
                        'id_clave_maestra' => $nueva['id_clave_maestra'],
                        'updated_at' => now(),
                    ]);
                    $rotadas++;
                } catch (\Throwable $e) {
                    $fallidas++;
                    $this->error("FALLO  versión #{$version->id}: ".class_basename($e));
                }
            }
        });

        $this->info("Versiones rotadas: {$rotadas}. Con fallo: {$fallidas}.");
        if ($fallidas > 0) {
            $this->warn('Las versiones con fallo siguen con su clave anterior: no retires esa clave de la configuración.');
        }

        return $fallidas === 0 ? self::SUCCESS : self::FAILURE;
    }
}
