<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Renombra la marca de apátridas y refugiados al mecanismo genérico de valores restringidos: en
 * `comun.pais`, `sin_nacionalidad` pasa a `restringido = 'sin_nacionalidad'`; en los campos de ficha,
 * `admite_sin_nacionalidad` pasa a `admite_restringidos` (lista de motivos).
 *
 * También en `fichas.schema_snapshot` (DS-2026-12-30-03): las fichas se corrigen con su copia del
 * schema, y sin la clave nueva dejarían de admitir el valor que ya guardan. Nada más cambia.
 *
 * Los JSON se decodifican como objetos para que un `{}` no vuelva como `[]`.
 */
return new class extends Migration
{
    private const MOTIVO = 'sin_nacionalidad';

    private const JSON = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR;

    public function up(): void
    {
        DB::transaction(function (): void {
            $this->cambiarCatalogo('sin_nacionalidad', function (object $atributos): void {
                if ($atributos->sin_nacionalidad) {
                    $atributos->restringido = self::MOTIVO;
                }
                unset($atributos->sin_nacionalidad);
            });

            $this->cambiarCampos('admite_sin_nacionalidad', function (object $campo): void {
                // En una instalación nueva el seeder ya escribe la clave nueva y 2026_12_30_100002 añade la antigua
                $motivos = (array) ($campo->admite_restringidos ?? []);
                if ($campo->admite_sin_nacionalidad && ! in_array(self::MOTIVO, $motivos, true)) {
                    $motivos[] = self::MOTIVO;
                }
                $campo->admite_restringidos = array_values($motivos);
                unset($campo->admite_sin_nacionalidad);
            });
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            $this->cambiarCatalogo('restringido', function (object $atributos): void {
                if ($atributos->restringido === self::MOTIVO) {
                    $atributos->sin_nacionalidad = true;
                    unset($atributos->restringido);
                }
            });

            $this->cambiarCampos('admite_restringidos', function (object $campo): void {
                $campo->admite_sin_nacionalidad = in_array(self::MOTIVO, (array) $campo->admite_restringidos, true);
                unset($campo->admite_restringidos);
            });
        });
    }

    /**
     * @param string $clave Atributo que tienen que llevar los valores que se cambian.
     * @param Closure(object): void $cambio
     */
    private function cambiarCatalogo(string $clave, Closure $cambio): void
    {
        foreach (DB::table('catalogos_sistema')->where('grupo', 'comun.pais')->whereNotNull("atributos->{$clave}")->get(['id', 'atributos']) as $fila) {
            $atributos = json_decode($fila->atributos, false, 512, JSON_THROW_ON_ERROR);
            $cambio($atributos);
            DB::table('catalogos_sistema')->where('id', $fila->id)->update(['atributos' => json_encode($atributos, self::JSON)]);
        }
    }

    /**
     * @param string $clave Opción que tienen que llevar los campos que se cambian.
     * @param Closure(object): void $cambio
     */
    private function cambiarCampos(string $clave, Closure $cambio): void
    {
        foreach (['tipo_fichas' => 'schema', 'fichas' => 'schema_snapshot'] as $tabla => $columna) {
            DB::table($tabla)->select(['id', $columna])->where($columna, 'like', "%\"{$clave}\"%")
                ->chunkById(200, function ($filas) use ($tabla, $columna, $clave, $cambio): void {
                    foreach ($filas as $fila) {
                        $schema = json_decode($fila->{$columna}, false, 512, JSON_THROW_ON_ERROR);
                        foreach ((array) ($schema->campos ?? []) as $campo) {
                            if (is_object($campo) && property_exists($campo, $clave)) {
                                $cambio($campo);
                            }
                        }
                        DB::table($tabla)->where('id', $fila->id)->update([$columna => json_encode($schema, self::JSON)]);
                    }
                });
        }
    }
};
