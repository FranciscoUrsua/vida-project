<?php

use App\Services\Catalogos\CargaCatalogosOficiales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Carga las claves de la OACI para apátridas y refugiados y las admite en los campos de
 * nacionalidad de la ficha sociodemográfica (DS-2026-12-29-03).
 *
 * Respeta lo que cada instalación haya cambiado en la ficha. Sin vuelta atrás: puede haber
 * fichas que ya guarden las claves nuevas.
 *
 * El catálogo se carga con `CargaCatalogosOficiales`, que es código vivo: sus 253 filas salen de un
 * CSV y no es razonable copiarlas aquí (excepción de docs/decisiones-tecnicas.md §4.4).
 */
return new class extends Migration
{
    public function up(): void
    {
        (new CargaCatalogosOficiales)->paises();

        $tipo = DB::table('tipo_fichas')->where('codigo', 'sociodemografica')->first(['id', 'schema']);
        if ($tipo === null) {
            return;
        }

        $schema = json_decode($tipo->schema, true, 512, JSON_THROW_ON_ERROR);
        $campos = is_array($schema['campos'] ?? null) ? $schema['campos'] : [];
        foreach ($campos as $i => $campo) {
            if (in_array($campo['id'] ?? null, ['nacionalidad', 'segunda_nacionalidad'], true)
                && ($campo['catalogo'] ?? null) === 'comun.pais' && ! isset($campo['admite_sin_nacionalidad'])) {
                $campos[$i]['admite_sin_nacionalidad'] = true;
            }
        }

        if ($campos !== ($schema['campos'] ?? null)) {
            DB::table('tipo_fichas')->where('id', $tipo->id)->update([
                'schema' => json_encode(['campos' => $campos] + $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void {}
};
