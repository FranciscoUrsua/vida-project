<?php

namespace Modules\Prestaciones\Tests\Feature;

use App\Models\CatalogoSistema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Prestaciones\Database\Seeders\CatalogosSistemaSeeder;
use Modules\Prestaciones\Database\Seeders\PrestacionesSeeder;
use Modules\Prestaciones\Models\Prestacion;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * Tests del seeder del módulo Prestaciones.
 *
 * Verifican que los seeders cargan los datos correctamente y son idempotentes.
 */
class PrestacionSeederTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Las prestaciones de la guía se enlazan a los tipos de centro y sin ellos fallan (separación de Madrid, tarea 1.4)
        $this->cargarTiposCentroMadrid();
    }

    // -------------------------------------------------------------------------
    // CatalogosSistemaSeeder
    // -------------------------------------------------------------------------

    /** Los objetivos generales son de la guía de cada municipio (DS-2026-12-15-01). [negativo] */
    #[Test]
    public function el_seeder_de_catalogos_no_crea_los_objetivos_generales(): void
    {
        (new CatalogosSistemaSeeder)->run();

        $this->assertFalse(CatalogoSistema::where('grupo', 'prestacion.objetivo_general')->exists());
        $this->assertTrue(CatalogoSistema::where('grupo', 'prestacion.nivel_atencion')->exists());
    }

    #[Test]
    public function el_seeder_de_catalogos_es_idempotente(): void
    {
        (new CatalogosSistemaSeeder)->run();
        $conteo = CatalogoSistema::count();

        (new CatalogosSistemaSeeder)->run();

        $this->assertEquals($conteo, CatalogoSistema::count());
    }

    // -------------------------------------------------------------------------
    // PrestacionesSeeder
    // -------------------------------------------------------------------------

    #[Test]
    public function el_seeder_de_prestaciones_carga_las_prestaciones_esperadas(): void
    {
        (new CatalogosSistemaSeeder)->run();
        (new PrestacionesSeeder)->run();

        // Las 113 fichas de la Guía de Prestaciones 2026 (B23)
        $this->assertEquals(113, Prestacion::count());
    }

    #[Test]
    public function el_seeder_de_prestaciones_es_idempotente(): void
    {
        (new CatalogosSistemaSeeder)->run();
        (new PrestacionesSeeder)->run();
        $conteo = Prestacion::count();

        (new PrestacionesSeeder)->run();

        $this->assertEquals($conteo, Prestacion::count());
    }

    #[Test]
    public function todas_las_prestaciones_del_seeder_tienen_campos_obligatorios(): void
    {
        (new CatalogosSistemaSeeder)->run();
        (new PrestacionesSeeder)->run();

        $invalidas = Prestacion::whereNull('codigo')
            ->orWhereNull('nombre')
            ->orWhereNull('tipo_prestacion')
            ->orWhereNull('nivel_garantia')
            ->orWhere('codigo', '')
            ->orWhere('nombre', '')
            ->count();

        $this->assertEquals(0, $invalidas);
    }

    #[Test]
    public function los_codigos_del_seeder_son_unicos(): void
    {
        (new CatalogosSistemaSeeder)->run();
        (new PrestacionesSeeder)->run();

        $total = Prestacion::count();
        $unicos = Prestacion::distinct('codigo')->count();

        $this->assertEquals($total, $unicos);
    }
}
