<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Retira el grupo `documento.tipo` de `catalogos_sistema` y desactiva el tipo documental
 * `informe_generado` (L11 de docs/instrucciones-cli/2026-11-low-hanging-fruit.md).
 *
 * Desde la custodia v2 los tipos de documento viven en `tipos_documentales`; el grupo
 * solo lo leía `TiposDocumentalesSeeder`, que ya lleva la lista. `informe_generado` no
 * se borra (puede tener documentos): se desactiva, porque los informes de VIDA usan
 * `informe_profesional`. Ninguna tabla referencia `catalogos_sistema` por clave ajena.
 * Idempotente.
 */
return new class extends Migration
{
    /**
     * Borra el grupo del catálogo y desactiva el tipo, con recuento en el log.
     *
     * @return void
     */
    public function up(): void
    {
        $antes = DB::table('catalogos_sistema')->where('grupo', 'documento.tipo')->count();

        DB::transaction(function (): void {
            DB::table('catalogos_sistema')->where('grupo', 'documento.tipo')->delete();
            DB::table('tipos_documentales')->where('codigo', 'informe_generado')->update(['activo' => false]);
        });

        Log::info('Migración L11: grupo documento.tipo retirado de catalogos_sistema.', [
            'filas_antes' => $antes,
            'filas_despues' => DB::table('catalogos_sistema')->where('grupo', 'documento.tipo')->count(),
        ]);
    }

    /**
     * Reactiva el tipo documental; el grupo del catálogo no se recrea (lo usaba solo el seeder).
     *
     * @return void
     */
    public function down(): void
    {
        DB::table('tipos_documentales')->where('codigo', 'informe_generado')->update(['activo' => true]);
    }
};
