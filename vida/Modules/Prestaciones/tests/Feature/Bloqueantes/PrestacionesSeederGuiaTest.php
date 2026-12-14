<?php

namespace Modules\Prestaciones\Tests\Feature\Bloqueantes;

use App\Models\CatalogoSistema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Prestaciones\Database\Seeders\PrestacionesSeeder;
use Modules\Prestaciones\Enums\ViaAcceso;
use Modules\Prestaciones\Models\Prestacion;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * `PrestacionesSeeder` carga la Guía 2026 creando solo lo que falta (B23). TF-BLQ-59.
 */
class PrestacionesSeederGuiaTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Las prestaciones de la guía se enlazan a los tipos de centro y sin ellos fallan (separación de Madrid, tarea 1.4)
        $this->cargarTiposCentroMadrid();
    }

    #[Test]
    public function tf_blq_59_no_cambia_una_prestacion_existente_crea_las_que_faltan_y_repetirlo_deja_lo_mismo(): void
    {
        $revisada = Prestacion::factory()->create([
            'codigo' => '010100',
            'nombre' => 'SIA revisado a mano en staging',
            'via_acceso' => ViaAcceso::Plaza,
            'activa' => false,
        ]);
        CatalogoSistema::create(['grupo' => 'prestacion.categoria', 'clave' => '0101', 'etiqueta' => 'Información (revisada)', 'orden' => 1, 'activo' => true]);
        $antes = $revisada->fresh()->getAttributes();

        (new PrestacionesSeeder)->run();

        $this->assertSame($antes, $revisada->fresh()->getAttributes());
        $this->assertSame('Información (revisada)', CatalogoSistema::where('grupo', 'prestacion.categoria')->where('clave', '0101')->sole()->etiqueta);
        $this->assertSame(113, Prestacion::count());
        $this->assertSame(22, CatalogoSistema::where('grupo', 'prestacion.categoria')->count());

        $huella = $this->huella();
        (new PrestacionesSeeder)->run();
        $this->assertSame($huella, $this->huella());
    }

    #[Test]
    public function no_carga_datos_de_prueba_ni_la_derivacion_al_pia(): void
    {
        (new PrestacionesSeeder)->run();

        $this->assertFalse(Prestacion::where('codigo', 'DER-PIA')->exists());
        $this->assertSame(0, Prestacion::where('via_acceso', ViaAcceso::Derivacion)->count());
    }

    #[Test]
    public function una_prestacion_dada_de_baja_logica_no_se_vuelve_a_crear(): void
    {
        Prestacion::factory()->create(['codigo' => '010100'])->delete();

        (new PrestacionesSeeder)->run();

        $this->assertSame(1, Prestacion::withTrashed()->where('codigo', '010100')->count());
    }

    #[Test]
    public function carga_los_campos_de_la_guia(): void
    {
        (new PrestacionesSeeder)->run();

        $sia = Prestacion::where('codigo', '010100')->sole();
        $this->assertSame('Servicio de información y acogida (SIA)', $sia->nombre);
        $this->assertSame(ViaAcceso::Directa, $sia->via_acceso);
        $this->assertSame(['presencial', 'telefonica', 'telematica'], $sia->modalidades);
        $this->assertSame(11, Prestacion::where('via_acceso', ViaAcceso::ExpedienteExterno)->where('unidad_tramitadora_tipo', 'centro_solicitud')->count());
    }

    private function huella(): string
    {
        return md5(json_encode([
            Prestacion::withTrashed()->orderBy('codigo')->get()->map->getAttributes()->all(),
            CatalogoSistema::where('grupo', 'prestacion.categoria')->orderBy('clave')->get()->map->getAttributes()->all(),
        ]) ?: '');
    }
}
