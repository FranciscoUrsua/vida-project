<?php

namespace Modules\Agenda\Tests\Feature;

use Illuminate\Database\Migrations\Migration;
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

        $migracion = $this->migracion('2026_12_27_200001_drop_horario_centro_tipo_slot_table');
        $migracion->down();
        $this->assertEqualsCanonicalizing(
            ['id', 'horario_centro_id', 'tipo_slot_id', 'created_at', 'updated_at'],
            Schema::getColumnListing('horario_centro_tipo_slot'),
        );

        $migracion->up();
        $this->assertFalse(Schema::hasTable('horario_centro_tipo_slot'));
    }

    /** @return Migration&object{up: callable, down: callable} */
    private function migracion(string $nombre): Migration
    {
        return require module_path('Agenda', "database/migrations/{$nombre}.php");
    }
}
