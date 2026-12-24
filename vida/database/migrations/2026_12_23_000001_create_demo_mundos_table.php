<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_mundos', function (Blueprint $table) {
            $table->string('identidad', 100)->primary();
            $table->string('etiqueta', 60)->unique();
            $table->string('municipio', 50);
            $table->timestampTz('fecha_referencia');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_mundos');
    }
};
