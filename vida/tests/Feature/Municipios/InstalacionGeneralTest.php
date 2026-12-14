<?php

namespace Tests\Feature\Municipios;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * Instalación general sin datos de Madrid (separación del municipio, fase 1).
 */
class InstalacionGeneralTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    private const MIGRACION_TERRITORIAL = 'Modules/Organizacion/database/migrations/2026_09_30_100003_cargar_unidades_territoriales.php';

    /** TF-MUN-03 — Migrar no carga el territorio de Madrid, y la migración territorial ya no lo toca. [negativo] */
    #[Test]
    public function tf_mun_03_migrar_no_carga_territorio(): void
    {
        // Dado una base recién migrada
        // Entonces no hay distritos, barrios ni secciones
        $this->assertSame(0, DB::table('distritos')->count(), 'Migrar no crea distritos.');
        $this->assertSame(0, DB::table('barrios')->count());
        $this->assertSame(0, DB::table('secciones_censales')->count());

        // Dado el territorio ya cargado, cuando se ejecutan el up() y el down() de la migración territorial
        $this->cargarTerritorioMadrid();
        $antes = $this->recuentoTerritorial();
        /** @var Migration $migracion */
        $migracion = require base_path(self::MIGRACION_TERRITORIAL);
        $migracion->up();
        $this->assertSame($antes, $this->recuentoTerritorial(), 'El up() no carga nada.');
        $migracion->down();

        // Entonces no cambia ni borra nada
        $this->assertSame($antes, $this->recuentoTerritorial(), 'El down() no borra barrios ni secciones.');
    }

    /** @return array<string, int> */
    private function recuentoTerritorial(): array
    {
        return [
            'distritos' => DB::table('distritos')->count(),
            'barrios' => DB::table('barrios')->count(),
            'secciones' => DB::table('secciones_censales')->count(),
        ];
    }
}
