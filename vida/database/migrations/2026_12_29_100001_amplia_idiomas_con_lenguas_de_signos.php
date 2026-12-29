<?php

use App\Services\Catalogos\CargaCatalogosOficiales;
use Illuminate\Database\Migrations\Migration;

/**
 * Carga en `comun.idioma` las lenguas de signos vivas (DS-2026-12-29-02).
 *
 * Sin vuelta atrás de los datos: puede haber fichas que ya guarden las claves nuevas.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new CargaCatalogosOficiales)->idiomas();
    }

    public function down(): void {}
};
