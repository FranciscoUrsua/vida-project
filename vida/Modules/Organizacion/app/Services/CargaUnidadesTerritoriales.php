<?php

namespace Modules\Organizacion\Services;

use App\Services\Municipios\PaqueteMunicipal;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Carga idempotente del catálogo de barrios y secciones censales desde la carpeta
 * `territorio/` del paquete municipal (separación del municipio de Madrid, tarea 2.1).
 *
 * Solo crea los códigos que faltan y no toca los que existen: volver a cargar no duplica filas,
 * ni reactiva lo desactivado, ni deshace un cambio hecho a mano (tarea 2.3: el paquete crea lo que
 * falta y no modifica lo que existe).
 *
 * Fuentes:
 * - `barrios.csv`: fichero de barrios del Ayuntamiento de Madrid, tal cual
 *   (separador `;`, UTF-8 con BOM, fin de línea CRLF).
 * - `secciones_censales.csv`: distrito, barrio y sección extraídos de
 *   `fuentes/secciones_censales.topojson` (el TopoJSON conserva la geometría,
 *   que la v1 no usa).
 *
 * @see docs/modulo-asignacion.md §2
 */
class CargaUnidadesTerritoriales
{
    /**
     * Crea los barrios que faltan. Requiere los distritos ya cargados.
     *
     * @return int Barrios creados.
     *
     * @throws RuntimeException Si falta el fichero o un distrito referenciado.
     */
    public function cargarBarrios(PaqueteMunicipal $paquete): int
    {
        $distritos = $this->idsDistritos();
        $existentes = array_flip(DB::table('barrios')->pluck('codigo')->all());
        $ahora = now();
        $filas = [];

        foreach ($paquete->csv('territorio/barrios.csv', ';') as $fila) {
            $codigoDistrito = str_pad($fila['CODDIS'], 2, '0', STR_PAD_LEFT);
            $codigo = str_pad($fila['COD_BAR'], 3, '0', STR_PAD_LEFT);
            if (isset($existentes[$codigo])) {
                continue;
            }

            $filas[] = [
                'distrito_id' => $distritos[$codigoDistrito]
                    ?? throw new RuntimeException("Barrio {$codigo}: no existe el distrito {$codigoDistrito}."),
                'codigo' => $codigo,
                // El número de barrio es el último dígito del código municipal. No se usa la
                // columna NUM_BAR: en el fichero oficial Sol (016) figura con NUM_BAR = 8.
                'codigo_en_distrito' => substr($codigo, 2),
                'nombre' => $fila['NOMBRE'],
                'activo' => true,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ];
        }

        DB::table('barrios')->insert($filas);

        return count($filas);
    }

    /**
     * Crea las secciones censales que faltan. Requiere distritos y barrios cargados.
     *
     * @return int Secciones creadas.
     *
     * @throws RuntimeException Si falta el fichero, un distrito o un barrio referenciado.
     */
    public function cargarSecciones(PaqueteMunicipal $paquete): int
    {
        $distritos = $this->idsDistritos();
        $barrios = DB::table('barrios')->pluck('id', 'codigo')->all();
        $existentes = array_flip(DB::table('secciones_censales')->pluck('codigo_ine')->all());
        $municipio = (string) $paquete->manifiesto()['codigo_ine'];
        $ahora = now();
        $filas = [];

        foreach ($paquete->csv('territorio/secciones_censales.csv', ';') as $fila) {
            $codigoIne = $municipio.$fila['distrito'].$fila['seccion'];
            if (isset($existentes[$codigoIne])) {
                continue;
            }

            $filas[] = [
                'distrito_id' => $distritos[$fila['distrito']]
                    ?? throw new RuntimeException("Sección {$codigoIne}: no existe el distrito {$fila['distrito']}."),
                'barrio_id' => $barrios[$fila['barrio']]
                    ?? throw new RuntimeException("Sección {$codigoIne}: no existe el barrio {$fila['barrio']}."),
                'codigo_ine' => $codigoIne,
                'codigo_en_distrito' => ltrim($fila['seccion'], '0'),
                'activa' => true,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ];
        }

        foreach (array_chunk($filas, 500) as $lote) {
            DB::table('secciones_censales')->insert($lote);
        }

        return count($filas);
    }

    /**
     * Mapa código de distrito (dos dígitos) → id.
     *
     * @return array<string, int>
     */
    private function idsDistritos(): array
    {
        return DB::table('distritos')->pluck('id', 'codigo')->all();
    }
}
