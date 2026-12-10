<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Activa el Padrón simulado (`padron.conector = mock`) en desarrollo y staging, para probar el
 * alta con convivientes con los documentos fijos de `config/padron.php` (paso 7).
 *
 * Nunca en producción (PAD-4; además `PadronService` lo ignora allí) ni en los tests, que
 * eligen el conector por su cuenta. No pisa un conector ya configurado.
 *
 * @see docs/instrucciones-cli/2026-12-padron-conectores.md
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment(['production', 'testing'])
            || DB::table('organizacion_configuracion')->where('clave', 'padron.conector')->exists()) {
            return;
        }

        DB::table('organizacion_configuracion')->insert([
            'clave' => 'padron.conector',
            'valor' => 'mock',
            'descripcion' => 'Conector del Padrón: mock (simulado, nunca en producción), epob_conecta (Madrid); vacío, sin Padrón',
            'tipo' => 'texto',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Retira la clave solo si sigue con el valor que puso esta migración. */
    public function down(): void
    {
        DB::table('organizacion_configuracion')
            ->where('clave', 'padron.conector')
            ->where('valor', 'mock')
            ->delete();
    }
};
