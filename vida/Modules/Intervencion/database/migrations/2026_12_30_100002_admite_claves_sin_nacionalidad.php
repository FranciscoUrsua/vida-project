<?php

use App\Services\Catalogos\CargaCatalogosOficiales;
use Illuminate\Database\Migrations\Migration;
use Modules\Intervencion\Database\Seeders\FichaSociodemograficaSeeder;
use Modules\Intervencion\Models\TipoFicha;

/**
 * Carga las claves de la OACI para apátridas y refugiados y las admite en los campos de
 * nacionalidad de la ficha sociodemográfica (DS-2026-12-29-03).
 *
 * Respeta lo que cada instalación haya cambiado en la ficha. Sin vuelta atrás: puede haber
 * fichas que ya guarden las claves nuevas.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new CargaCatalogosOficiales)->paises();

        $tipo = TipoFicha::withoutGlobalScopes()->where('codigo', FichaSociodemograficaSeeder::CODIGO)->first();
        if ($tipo === null) {
            return;
        }

        $schema = $tipo->schema;
        $campos = is_array($schema['campos'] ?? null) ? $schema['campos'] : [];
        foreach ($campos as $i => $campo) {
            if (in_array($campo['id'], ['nacionalidad', 'segunda_nacionalidad'], true)
                && ($campo['catalogo'] ?? null) === 'comun.pais' && ! isset($campo['admite_sin_nacionalidad'])) {
                $campos[$i]['admite_sin_nacionalidad'] = true;
            }
        }

        if ($campos !== ($schema['campos'] ?? null)) {
            $tipo->update(['schema' => ['campos' => $campos] + $schema]);
        }
    }

    public function down(): void {}
};
