<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Ciudadania\Database\Seeders\TipoRelacionSeeder;

/**
 * Representación legal (docs/modulo-consentimientos.md §5, paso 1 de la instrucción).
 *
 * Las columnas nuevas de `ciudadano_relaciones` solo tienen sentido en la fila del representado
 * (la de la implicación funcional): la recíproca no las copia. Los tipos de relación nuevos se
 * crean aquí, además de en el seeder, para que lleguen a staging con el despliegue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ciudadano_relaciones', function (Blueprint $table) {
            $table->jsonb('alcance_representacion')->nullable();
            $table->boolean('patria_potestad_limitada')->default(false);
            $table->text('motivo_limitacion')->nullable()->comment('Cifrado');
            $table->foreignId('documento_soporte_id')->nullable()->constrained('documentos')->nullOnDelete();
        });

        Schema::create('tutelas_entidad_publica', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ciudadano_id')->constrained('ciudadanos');
            $table->string('organo', 200);
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->foreignId('documento_id')->nullable()->constrained('documentos')->nullOnDelete();
            $table->text('observaciones')->nullable()->comment('Cifrado');
            $table->timestamps();
            $table->index('ciudadano_id');
        });

        DB::statement('CREATE UNIQUE INDEX tutelas_entidad_publica_una_vigente ON tutelas_entidad_publica (ciudadano_id) WHERE fecha_fin IS NULL');

        (new TipoRelacionSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('tutelas_entidad_publica');

        Schema::table('ciudadano_relaciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('documento_soporte_id');
            $table->dropColumn(['alcance_representacion', 'patria_potestad_limitada', 'motivo_limitacion']);
        });
    }
};
