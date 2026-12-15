<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Amplía los códigos de barrio y de sección dentro del distrito (separación del municipio, tarea 4.3,
 * TER-5). Con `barrios.codigo` de 3 caracteres y `codigo_en_distrito` de 2, un municipio con más de
 * 99 barrios en un distrito, o con códigos propios más largos, no cabe. No toca datos: solo agranda
 * las columnas, y `down()` las devuelve a su tamaño (falla si ya hay códigos más largos).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barrios', function (Blueprint $table) {
            $table->string('codigo', 10)->comment('Código municipal completo del barrio, como lo da el paquete del municipio')->change();
            $table->string('codigo_en_distrito', 5)->comment('Número de barrio dentro del distrito')->change();
        });
        Schema::table('secciones_censales', function (Blueprint $table) {
            $table->string('codigo_en_distrito', 5)->comment('Número de sección dentro del distrito')->change();
        });
    }

    public function down(): void
    {
        Schema::table('barrios', function (Blueprint $table) {
            $table->string('codigo', 3)->comment('Código municipal completo: distrito + barrio, ej: 214')->change();
            $table->string('codigo_en_distrito', 2)->comment('Número de barrio dentro del distrito, tal como lo devuelve la BDC, ej: 4')->change();
        });
        Schema::table('secciones_censales', function (Blueprint $table) {
            $table->string('codigo_en_distrito', 3)->comment('Número de sección dentro del distrito, tal como lo devuelve la BDC, ej: 28')->change();
        });
    }
};
