<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas del módulo de intervención comunitaria (paso 3.1 de sus instrucciones).
 *
 * Directorio común (espacios, entidades y contactos), vínculos de cada centro, reuniones y
 * actividades con sus sesiones. La fecha, las horas, el lugar, el desplazamiento y los
 * profesionales de reuniones y sesiones viven en el evento de agenda: no se duplican aquí.
 * Ninguna tabla guarda datos de ciudadanos (RN-14).
 */
return new class extends Migration
{
    /**
     * Crea las tablas y los índices únicos parciales.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('entidades_comunitarias', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('tipo_entidad');
            $table->string('sector');
            $table->string('nif', 20)->nullable()->index();
            $table->string('direccion')->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('web')->nullable();
            $table->string('ambito_tipo')->nullable();
            $table->unsignedBigInteger('ambito_id')->nullable();
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->date('fecha_baja')->nullable();
            $table->string('motivo_baja')->nullable();
            $table->foreignId('creado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('espacios_comunitarios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('tipo_espacio');
            $table->string('ambito_tipo')->nullable();
            $table->unsignedBigInteger('ambito_id')->nullable();
            $table->string('convoca_texto')->nullable();
            $table->foreignId('convoca_entidad_id')->nullable()->constrained('entidades_comunitarias')->nullOnDelete();
            $table->string('periodicidad_texto')->nullable();
            $table->string('direccion')->nullable();
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->date('fecha_baja')->nullable();
            $table->string('motivo_baja')->nullable();
            $table->foreignId('creado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('espacio_comunitario_tematica', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_comunitario_id')->constrained('espacios_comunitarios')->cascadeOnDelete();
            $table->string('tematica');
            $table->unique(['espacio_comunitario_id', 'tematica']);
        });

        Schema::create('espacio_entidad', function (Blueprint $table) {
            $table->id();
            $table->foreignId('espacio_comunitario_id')->constrained('espacios_comunitarios')->cascadeOnDelete();
            $table->foreignId('entidad_comunitaria_id')->constrained('entidades_comunitarias')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['espacio_comunitario_id', 'entidad_comunitaria_id']);
        });

        Schema::create('contactos_comunitarios', function (Blueprint $table) {
            $table->id();
            $table->morphs('contactable');
            $table->string('nombre');
            $table->string('apellidos')->nullable();
            $table->string('cargo')->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('email')->nullable();
            $table->boolean('es_referencia')->default(false);
            $table->text('observaciones')->nullable();
            $table->boolean('activo')->default(true);
            $table->date('fecha_baja')->nullable();
            $table->string('motivo_baja')->nullable();
            $table->timestamps();
        });
        // Una sola referencia activa por espacio o entidad (RN-04)
        DB::statement('CREATE UNIQUE INDEX contactos_comunitarios_una_referencia ON contactos_comunitarios (contactable_type, contactable_id) WHERE es_referencia AND activo');

        Schema::create('vinculos_comunitarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centro_id')->constrained('centros');
            $table->morphs('vinculable');
            $table->string('rol_centro')->nullable();
            $table->foreignId('referente_usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->smallInteger('desplazamiento_ida_min')->nullable();
            $table->smallInteger('desplazamiento_vuelta_min')->nullable();
            $table->date('desde');
            $table->date('hasta')->nullable();
            $table->boolean('activo')->default(true);
            $table->string('motivo_baja')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
        // Un vínculo activo por centro y espacio o entidad (RN-03)
        DB::statement('CREATE UNIQUE INDEX vinculos_comunitarios_uno_activo ON vinculos_comunitarios (centro_id, vinculable_type, vinculable_id) WHERE activo');

        Schema::create('reuniones_comunitarias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_agenda_id')->unique()->constrained('eventos_agenda');
            $table->foreignId('vinculo_comunitario_id')->constrained('vinculos_comunitarios');
            $table->text('notas')->nullable();
            $table->text('acuerdos')->nullable();
            $table->foreignId('cerrada_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cerrada_en')->nullable();
            $table->string('motivo_cancelacion')->nullable();
            $table->foreignId('cancelada_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelada_en')->nullable();
            $table->timestamps();
        });

        Schema::create('reunion_contacto_comunitario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reunion_comunitaria_id')->constrained('reuniones_comunitarias')->cascadeOnDelete();
            $table->foreignId('contacto_comunitario_id')->constrained('contactos_comunitarios');
            $table->unique(['reunion_comunitaria_id', 'contacto_comunitario_id']);
        });

        Schema::create('actividades_comunitarias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centro_id')->constrained('centros');
            $table->string('titulo');
            $table->string('tipo_actividad');
            $table->string('tematica_principal');
            $table->text('descripcion')->nullable();
            $table->foreignId('reunion_origen_id')->nullable()->constrained('reuniones_comunitarias')->nullOnDelete();
            $table->string('estado')->default('acordada');
            $table->text('valoracion')->nullable();
            $table->string('motivo_cancelacion')->nullable();
            $table->foreignId('creada_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['centro_id', 'estado']);
        });

        Schema::create('actividad_comunitaria_tematica', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actividad_comunitaria_id')->constrained('actividades_comunitarias')->cascadeOnDelete();
            $table->string('tematica');
            $table->unique(['actividad_comunitaria_id', 'tematica']);
        });

        Schema::create('actividad_comunitaria_publico', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actividad_comunitaria_id')->constrained('actividades_comunitarias')->cascadeOnDelete();
            $table->string('publico');
            $table->unique(['actividad_comunitaria_id', 'publico']);
        });

        Schema::create('actividad_comunitaria_vinculo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actividad_comunitaria_id')->constrained('actividades_comunitarias')->cascadeOnDelete();
            $table->foreignId('vinculo_comunitario_id')->constrained('vinculos_comunitarios');
            $table->unique(['actividad_comunitaria_id', 'vinculo_comunitario_id']);
        });

        Schema::create('sesiones_actividad_comunitaria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actividad_comunitaria_id')->constrained('actividades_comunitarias');
            $table->foreignId('evento_agenda_id')->unique()->constrained('eventos_agenda');
            $table->string('estado')->default('programada');
            $table->smallInteger('asistentes_hombres')->nullable();
            $table->smallInteger('asistentes_mujeres')->nullable();
            $table->smallInteger('asistentes_otros')->nullable();
            $table->foreignId('cerrada_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cerrada_en')->nullable();
            $table->string('motivo_cancelacion')->nullable();
            $table->timestamps();
        });
        DB::statement('ALTER TABLE sesiones_actividad_comunitaria ADD CONSTRAINT sesiones_asistentes_no_negativos CHECK (coalesce(asistentes_hombres, 0) >= 0 AND coalesce(asistentes_mujeres, 0) >= 0 AND coalesce(asistentes_otros, 0) >= 0)');
    }

    /**
     * Borra las tablas en orden inverso.
     *
     * @return void
     */
    public function down(): void
    {
        foreach ([
            'sesiones_actividad_comunitaria', 'actividad_comunitaria_vinculo', 'actividad_comunitaria_publico',
            'actividad_comunitaria_tematica', 'actividades_comunitarias', 'reunion_contacto_comunitario',
            'reuniones_comunitarias', 'vinculos_comunitarios', 'contactos_comunitarios', 'espacio_entidad',
            'espacio_comunitario_tematica', 'espacios_comunitarios', 'entidades_comunitarias',
        ] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
