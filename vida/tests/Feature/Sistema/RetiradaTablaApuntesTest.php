<?php

namespace Tests\Feature\Sistema;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Intervencion\Enums\TipoApunte;
use Modules\Intervencion\Enums\VisibilidadApunte;
use Modules\Intervencion\Models\Apunte;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * Retirada de la tabla heredada `apuntes` (DS-2026-12-29-01): solo se borra vacía y sin
 * dependencias; en cualquier otro caso la migración falla y no toca nada.
 */
class RetiradaTablaApuntesTest extends TestCase
{
    use RefreshDatabase;

    private HistoriaSocial $historia;

    private User $autor;

    protected function setUp(): void
    {
        parent::setUp();

        $uo = UnidadOrganizativa::create(['nombre' => 'UO de prueba', 'tipo' => 'servicio', 'activa' => true]);
        $this->autor = User::factory()->create();
        $this->historia = HistoriaSocial::create([
            'ciudadano_id' => Ciudadano::factory()->create()->id,
            'unidad_organizativa_id' => $uo->id,
            'ciudadano_protegido' => false,
            'estado' => 'abierta',
        ]);
    }

    private function migrar(string $sentido): void
    {
        $migracion = require database_path('migrations/2026_12_30_100001_retira_tabla_heredada_apuntes.php');
        $migracion->{$sentido}();
    }

    /** Vuelve a crear la tabla con la migración original, como en una instalación anterior. */
    private function crearStub(): void
    {
        (require database_path('migrations/2026_03_11_153336_create_apuntes_table.php'))->up();
    }

    /** @return list<array<string, mixed>> Columnas, índices y claves foráneas, para comparar esquemas. */
    private function esquema(string $tabla): array
    {
        return [...Schema::getColumns($tabla), ...Schema::getIndexes($tabla), ...Schema::getForeignKeys($tabla)];
    }

    #[Test]
    public function una_instalacion_nueva_no_tiene_la_tabla(): void
    {
        $this->assertFalse(Schema::hasTable('apuntes'));
        $this->assertTrue(Schema::hasTable('plan_apuntes'));

        $this->migrar('up');
        $this->assertFalse(Schema::hasTable('apuntes'));
    }

    #[Test]
    public function retira_la_tabla_vacia_y_no_toca_plan_apuntes(): void
    {
        $this->crearStub();
        $apunte = Apunte::create([
            'historia_id' => $this->historia->id,
            'autor_id' => $this->autor->id,
            'fecha' => today()->toDateString(),
            'tipo' => TipoApunte::Anotacion,
            'contenido' => 'Anotación de prueba',
            'visibilidad' => VisibilidadApunte::Profesionales,
        ]);
        $esquema = $this->esquema('plan_apuntes');
        $fila = DB::table('plan_apuntes')->where('id', $apunte->id)->sole();

        $this->migrar('up');

        $this->assertFalse(Schema::hasTable('apuntes'));
        $this->assertSame($esquema, $this->esquema('plan_apuntes'));
        $this->assertEquals($fila, DB::table('plan_apuntes')->where('id', $apunte->id)->sole());
    }

    /** @return array<string, array{0: bool}> */
    public static function filas(): array
    {
        return ['activa' => [false], 'dada de baja' => [true]];
    }

    /** Con una sola fila, también dada de baja, la migración falla y la fila sigue. [negativo] */
    #[Test]
    #[DataProvider('filas')]
    public function no_retira_la_tabla_con_filas(bool $deBaja): void
    {
        $this->crearStub();
        DB::table('apuntes')->insert([
            'historia_social_id' => $this->historia->id,
            'profesional_id' => $this->autor->id,
            'tipo' => 'anotacion',
            'deleted_at' => $deBaja ? now() : null,
        ]);

        $this->assertFalla('tiene 1 filas');

        $this->assertSame(1, DB::table('apuntes')->count());
    }

    /** Una vista o una clave foránea de otra tabla impiden el borrado y no se eliminan. [negativo] */
    #[Test]
    public function no_retira_la_tabla_si_algo_depende_de_ella(): void
    {
        $this->crearStub();
        DB::statement('CREATE VIEW vista_de_prueba AS SELECT id FROM apuntes');
        Schema::create('dependiente_de_prueba', function ($tabla): void {
            $tabla->id();
            $tabla->foreignId('apunte_id')->constrained('apuntes');
        });

        $mensaje = $this->assertFalla('dependen de ella');

        $this->assertStringContainsString('vista vista_de_prueba', $mensaje);
        $this->assertStringContainsString('dependiente_de_prueba', $mensaje);
        $this->assertTrue(Schema::hasTable('apuntes'));
        $this->assertTrue(Schema::hasView('vista_de_prueba'));
        $this->assertCount(1, Schema::getForeignKeys('dependiente_de_prueba'));
    }

    #[Test]
    public function revertir_recrea_la_estructura_original_vacia(): void
    {
        $this->crearStub();
        $original = $this->esquema('apuntes');
        $this->migrar('up');

        $this->migrar('down');
        $this->assertSame($original, $this->esquema('apuntes'));
        $this->assertSame(0, DB::table('apuntes')->count());

        // Con la tabla ya presente no hace nada
        $this->migrar('down');
        $this->assertTrue(Schema::hasTable('apuntes'));
    }

    private function assertFalla(string $motivo): string
    {
        try {
            $this->migrar('up');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($motivo, $e->getMessage());

            return $e->getMessage();
        }

        $this->fail('La migración debía negarse a retirar la tabla.');
    }
}
