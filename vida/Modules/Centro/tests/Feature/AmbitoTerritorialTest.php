<?php

namespace Modules\Centro\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Centro\Models\AmbitoTerritorial;
use Modules\Centro\Models\Centro;
use Modules\Organizacion\Models\Barrio;
use Modules\Organizacion\Models\Distrito;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * Tests funcionales — Sección 9.2: Ámbito territorial.
 *
 * @see docs/modulo-centros.md §9.2
 */
class AmbitoTerritorialTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Una base migrada ya no trae el territorio de Madrid (separación del municipio, tarea 1.2)
        $this->cargarTerritorioMadrid();
    }

    /**
     * Referencia a un distrito real del catálogo cargado por la migración.
     *
     * @param string $codigo Código de distrito de dos dígitos.
     *
     * @return array{referencia_id: int, referencia_tipo: class-string}
     */
    private function distrito(string $codigo): array
    {
        return ['referencia_id' => Distrito::where('codigo', $codigo)->value('id'), 'referencia_tipo' => Distrito::class];
    }

    private function crearCentro(): Centro
    {
        return Centro::create(['tipo_centro_id' => $this->tipoCentroId(),
            'nombre' => 'Centro de prueba',
            'tipo_gestion' => 'municipal_directo',
            'fecha_alta' => today()->toDateString(),
        ]);
    }

    // =========================================================================
    // TC-01 — Un centro puede tener ámbito ciudad_completa
    // =========================================================================

    #[Test]
    public function un_centro_puede_tener_ambito_ciudad_completa(): void
    {
        $centro = $this->crearCentro();

        AmbitoTerritorial::create([
            'centro_id' => $centro->id,
            'tipo' => 'ciudad_completa',
            'descripcion' => 'Todo el municipio',
        ]);

        $this->assertEquals(1, $centro->ambitosTeritoriales()->count());
    }

    // =========================================================================
    // TC-02 — ciudad_completa no puede coexistir con otros ámbitos
    // =========================================================================

    #[Test]
    public function ciudad_completa_no_puede_coexistir_con_otros_ambitos(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $centro = $this->crearCentro();

        AmbitoTerritorial::create([
            'centro_id' => $centro->id,
            'tipo' => 'ciudad_completa',
            'descripcion' => 'Todo el municipio',
        ]);

        // Intentar añadir un segundo ámbito de cualquier tipo debe lanzar excepción.
        AmbitoTerritorial::create([
            'centro_id' => $centro->id,
            'tipo' => 'demarcacion_oficial',
            'descripcion' => 'Distrito de Arganzuela',
            ...$this->distrito('02'),
        ]);
    }

    // =========================================================================
    // TC-03 — Un centro puede tener múltiples ámbitos de demarcación
    // =========================================================================

    #[Test]
    public function un_centro_puede_tener_multiples_ambitos_de_demarcacion(): void
    {
        $centro = $this->crearCentro();

        AmbitoTerritorial::create([
            'centro_id' => $centro->id,
            'tipo' => 'demarcacion_oficial',
            'descripcion' => 'Distrito de Arganzuela',
            ...$this->distrito('02'),
        ]);

        AmbitoTerritorial::create([
            'centro_id' => $centro->id,
            'tipo' => 'demarcacion_oficial',
            'descripcion' => 'Distrito de Retiro',
            ...$this->distrito('03'),
        ]);

        $this->assertEquals(2, $centro->ambitosTeritoriales()->count());
    }

    // =========================================================================
    // TC-04 — Un centro no combina niveles de ámbito (un solo nivel desde el 30 nov 2026)
    // =========================================================================

    #[Test]
    public function un_centro_no_puede_combinar_niveles_de_ambito(): void
    {
        $centro = $this->crearCentro();

        AmbitoTerritorial::create([
            'centro_id' => $centro->id,
            'tipo' => 'demarcacion_oficial',
            'descripcion' => 'Distrito de Arganzuela',
            ...$this->distrito('02'),
        ]);

        try {
            AmbitoTerritorial::create([
                'centro_id' => $centro->id,
                'tipo' => 'barrios',
                'descripcion' => 'Barrio de Embajadores',
                'referencia_id' => Barrio::where('codigo', '012')->value('id'),
            ]);
            $this->fail('Debía rechazarse un segundo nivel de ámbito');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('un solo nivel', $e->getMessage());
        }

        $this->assertEquals(1, $centro->ambitosTeritoriales()->count());
    }

    // =========================================================================
    // TC-05 — Un ámbito tipo poligono_gis requiere geojson
    // =========================================================================

    #[Test]
    public function un_ambito_tipo_poligono_requiere_geojson(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $centro = $this->crearCentro();

        AmbitoTerritorial::create([
            'centro_id' => $centro->id,
            'tipo' => 'poligono_gis',
            'descripcion' => 'Polígono sur',
            'geojson' => null,
        ]);
    }

    // =========================================================================
    // TC-06 — Eliminar un ámbito no afecta al centro
    // =========================================================================

    #[Test]
    public function eliminar_un_ambito_no_afecta_al_centro(): void
    {
        $centro = $this->crearCentro();

        $a1 = AmbitoTerritorial::create([
            'centro_id' => $centro->id,
            'tipo' => 'demarcacion_oficial',
            'descripcion' => 'Distrito A',
            ...$this->distrito('01'),
        ]);

        AmbitoTerritorial::create([
            'centro_id' => $centro->id,
            'tipo' => 'demarcacion_oficial',
            'descripcion' => 'Distrito B',
            ...$this->distrito('02'),
        ]);

        $a1->delete();

        $this->assertTrue($centro->fresh()->activo ?? true);
        $this->assertEquals(1, $centro->fresh()->ambitosTeritoriales()->count());
    }
}
