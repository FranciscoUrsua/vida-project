<?php

namespace Modules\Agenda\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Retirada de lo que el tipo de centro sustituyó en el horario (DS-2026-12-26-04). */
class RetiradaEsquemaHorarioTest extends TestCase
{
    use RefreshDatabase;

    /** TF-LH1-20 — Tras migrar no existe `horario_centro_tipo_slot`; `down()` la recrea y `up()` la vuelve a quitar. */
    #[Test]
    public function tf_lh1_20_tipos_de_slot_del_horario(): void
    {
        $this->assertFalse(Schema::hasTable('horario_centro_tipo_slot'));

        $migracion = require module_path('Agenda', 'database/migrations/2026_12_27_200001_drop_horario_centro_tipo_slot_table.php');
        $migracion->down();
        $this->assertEqualsCanonicalizing(
            ['id', 'horario_centro_id', 'tipo_slot_id', 'created_at', 'updated_at'],
            Schema::getColumnListing('horario_centro_tipo_slot'),
        );

        $migracion->up();
        $this->assertFalse(Schema::hasTable('horario_centro_tipo_slot'));
    }

    /** TF-LH1-20 — Tras migrar no existe `horarios_centro.modo_agenda`; `down()` la recrea y `up()` la vuelve a quitar. */
    #[Test]
    public function tf_lh1_20_modo_de_agenda_del_horario(): void
    {
        $this->assertFalse(Schema::hasColumn('horarios_centro', 'modo_agenda'));

        $migracion = require module_path('Agenda', 'database/migrations/2026_12_27_200002_drop_modo_agenda_from_horarios_centro.php');
        $migracion->down();
        $this->assertTrue(Schema::hasColumn('horarios_centro', 'modo_agenda'));

        $migracion->up();
        $this->assertFalse(Schema::hasColumn('horarios_centro', 'modo_agenda'));
    }
}
