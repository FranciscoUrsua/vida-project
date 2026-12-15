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
 * Lee los CSV con las columnas del proyecto (tarea 3.2), sin saber de qué municipio son: cada
 * paquete traduce a esta forma los ficheros de su ayuntamiento.
 * - `barrios.csv`: `codigo`, `codigo_distrito`, `codigo_en_distrito`, `nombre`.
 * - `secciones_censales.csv`: `codigo_ine` (10 cifras), `codigo_distrito`, `codigo_barrio`,
 *   `codigo_en_distrito`.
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
            $codigo = $fila['codigo'];
            if (isset($existentes[$codigo])) {
                continue;
            }

            $filas[] = [
                'distrito_id' => $distritos[$fila['codigo_distrito']]
                    ?? throw new RuntimeException("Barrio {$codigo}: no existe el distrito {$fila['codigo_distrito']}."),
                'codigo' => $codigo,
                'codigo_en_distrito' => $fila['codigo_en_distrito'],
                'nombre' => $fila['nombre'],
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
        $ahora = now();
        $filas = [];

        foreach ($paquete->csv('territorio/secciones_censales.csv', ';') as $fila) {
            $codigoIne = $fila['codigo_ine'];
            if (isset($existentes[$codigoIne])) {
                continue;
            }

            $filas[] = [
                'distrito_id' => $distritos[$fila['codigo_distrito']]
                    ?? throw new RuntimeException("Sección {$codigoIne}: no existe el distrito {$fila['codigo_distrito']}."),
                'barrio_id' => $barrios[$fila['codigo_barrio']]
                    ?? throw new RuntimeException("Sección {$codigoIne}: no existe el barrio {$fila['codigo_barrio']}."),
                'codigo_ine' => $codigoIne,
                'codigo_en_distrito' => $fila['codigo_en_distrito'],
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
