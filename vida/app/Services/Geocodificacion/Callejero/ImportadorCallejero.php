<?php

namespace App\Services\Geocodificacion\Callejero;

use App\Models\Callejero\CallejeroImportacion;
use Illuminate\Support\Facades\DB;

/**
 * Carga en `callejero_portales` las filas que entrega el importador del municipio
 * (`ImportadorCallejeroInterface`, el que declara el paquete cargado) y deja constancia en
 * `callejero_importaciones`.
 *
 * Sustituye la copia entera dentro de una transacción: si el fichero ha cambiado de formato o hay
 * demasiadas filas ilegibles, la tabla se queda como estaba.
 */
class ImportadorCallejero
{
    /** Filas por cada INSERT. */
    private const LOTE = 1000;

    public function __construct(private readonly ImportadoresCallejero $importadores) {}

    /**
     * @param string $ruta Fichero local.
     * @param string $version Versión del fichero, o «local».
     * @param string $origen URL de la que se descargó, o la ruta local.
     * @param ImportadorCallejeroInterface|null $formato El del paquete cargado si no se da.
     *
     * @throws ImportacionCallejeroException Si no hay importador o el fichero no es válido; la tabla no cambia.
     */
    public function importar(string $ruta, string $version, string $origen, ?ImportadorCallejeroInterface $formato = null): CallejeroImportacion
    {
        $formato ??= $this->importadores->delPaqueteCargado()
            ?? throw new ImportacionCallejeroException('El paquete municipal cargado no declara un importador del callejero.');

        return DB::transaction(fn () => $this->sustituir($formato, $ruta, $version, $origen));
    }

    /** Vacía la tabla y la rellena (se ejecuta dentro de la transacción). */
    private function sustituir(ImportadorCallejeroInterface $formato, string $ruta, string $version, string $origen): CallejeroImportacion
    {
        $ahora = now();
        $leidas = 0;
        $descartadas = 0;
        $importadas = 0;
        $lote = [];

        DB::table('callejero_portales')->delete();

        foreach ($formato->filas($ruta) as $fila) {
            $leidas++;

            if ($fila === null) {
                $descartadas++;

                continue;
            }

            $lote[] = [...$fila, 'importado_en' => $ahora];

            if (count($lote) === self::LOTE) {
                DB::table('callejero_portales')->insert($lote);
                $importadas += count($lote);
                $lote = [];
            }
        }

        if ($lote !== []) {
            DB::table('callejero_portales')->insert($lote);
            $importadas += count($lote);
        }

        $maximo = (float) config('geocodificacion.callejero.max_descartados', 0.01);

        if ($importadas === 0 || $descartadas / max(1, $leidas) > $maximo) {
            throw new ImportacionCallejeroException("No se importa el callejero: {$descartadas} de {$leidas} filas no se pueden interpretar. Puede que haya cambiado el formato.");
        }

        return CallejeroImportacion::create([
            'version' => $version,
            'origen' => mb_substr($origen, 0, 500),
            'numeros' => $importadas,
            'descartados' => $descartadas,
            'importado_en' => $ahora,
        ]);
    }
}
