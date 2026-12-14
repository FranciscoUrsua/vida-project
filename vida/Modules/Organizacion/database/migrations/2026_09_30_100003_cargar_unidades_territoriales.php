<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Sin efecto desde el 14 dic 2026: la carga territorial (distritos, barrios y secciones) es del
 * paquete municipal (separación del municipio de Madrid, tarea 1.2). Se deja vacía y no se borra
 * porque ya está aplicada en las instalaciones existentes, que conservan sus datos.
 */
return new class extends Migration
{
    public function up(): void {}

    /** Los barrios y las secciones ya no son de esta migración: deshacerla no los borra. */
    public function down(): void {}
};
