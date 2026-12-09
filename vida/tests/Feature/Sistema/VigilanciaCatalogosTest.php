<?php

namespace Tests\Feature\Sistema;

use App\Models\Callejero\CallejeroImportacion;
use App\Models\User;
use App\Services\Sistema\LatidoPlanificador;
use App\Services\Sistema\VigilanciaSistema;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Process;
use Modules\Centro\Database\Factories\TipoCentroFactory;
use Modules\Mensajes\Models\Alerta;
use Modules\Mensajes\Models\AlertaDestinatario;
use Modules\Prestaciones\Models\Prestacion;
use Modules\Prestaciones\Models\PrestacionTipoCentro;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CatalogosVigilados;
use Tests\TestCase;

/**
 * Cierre de la 1.0, P8 (`DS-2026-12-07-03`): `sistema:vigilar` avisa a `adm_sistema` si no hay
 * ningún colectivo protegido activo, ningún tipo de plan principal activo o hay prestaciones
 * activas sin ningún tipo de centro (TF-CIE-24 a 26). El resto de comprobaciones, en verde.
 */
class VigilanciaCatalogosTest extends TestCase
{
    use CatalogosVigilados;
    use RefreshDatabase;

    private User $admSistema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->catalogosMinimosVigilados();

        $this->admSistema = User::factory()->create();
        $this->admSistema->assignRole('adm_sistema');

        Process::fake();
        config(['sistema.vigilancia.disco_minimo_porcentaje' => 0]);
        CallejeroImportacion::create(['version' => '202611', 'origen' => 'prueba', 'numeros' => 10, 'importado_en' => now()->subDays(3)]);
        app(LatidoPlanificador::class)->registrar();
    }

    /** TF-CIE-24 — Sin ningún colectivo protegido activo, alerta. */
    #[Test]
    public function tf_cie_24_sin_colectivo_protegido_activo(): void
    {
        $this->colectivoVigilado->update(['activo' => false]);

        $this->artisan('sistema:vigilar')->assertFailed();

        $this->assertSame([VigilanciaSistema::TITULO_PREFIJO.'no hay ningún colectivo protegido activo'], $this->titulos());
    }

    /** TF-CIE-25 — Con tipos de plan activos pero ninguno principal, alerta; sin ninguno activo, otra distinta. */
    #[Test]
    public function tf_cie_25_tipo_de_plan_sin_principal(): void
    {
        $this->planPrincipalVigilado->update(['es_principal' => false]);

        $this->artisan('sistema:vigilar')->assertFailed();
        $this->assertSame([VigilanciaSistema::TITULO_PREFIJO.'no hay ningún tipo de plan principal activo'], $this->titulos());

        $this->planPrincipalVigilado->update(['activo' => false]);
        $this->artisan('sistema:vigilar')->assertFailed();
        $this->assertSame([
            VigilanciaSistema::TITULO_PREFIJO.'no hay ningún tipo de plan principal activo',
            VigilanciaSistema::TITULO_PREFIJO.'no hay ningún tipo de plan activo',
        ], $this->titulos());
    }

    /** TF-CIE-26 — Prestación activa sin tipos de centro: alerta; con todo bien, ninguna; la segunda ejecución con el mismo fallo no repite. [negativo] */
    #[Test]
    public function tf_cie_26_prestacion_sin_tipos_de_centro(): void
    {
        $tipo = TipoCentroFactory::new()->create();
        $ofrecida = Prestacion::factory()->create(['nombre' => 'Ayuda a domicilio', 'activa' => true]);
        PrestacionTipoCentro::create(['prestacion_id' => $ofrecida->id, 'tipo_centro_id' => $tipo->id]);
        Prestacion::factory()->create(['nombre' => 'Teleasistencia antigua', 'activa' => false]);

        $this->artisan('sistema:vigilar')->expectsOutputToContain('Todo en orden.')->assertSuccessful();
        $this->assertSame([], $this->titulos());

        $huerfana = Prestacion::factory()->create(['nombre' => 'Comida a domicilio', 'activa' => true]);

        $this->artisan('sistema:vigilar')->assertFailed();
        $avisos = $this->avisos();
        $this->assertCount(1, $avisos);
        $this->assertSame(VigilanciaSistema::TITULO_PREFIJO.'hay prestaciones activas sin ningún tipo de centro', $avisos->first()->titulo);
        $this->assertStringContainsString("Comida a domicilio (#{$huerfana->id})", $avisos->first()->cuerpo);
        $this->assertStringNotContainsString('Ayuda a domicilio', $avisos->first()->cuerpo);

        $this->artisan('sistema:vigilar')->assertFailed();
        $this->assertCount(1, $this->avisos(), 'El mismo fallo no repite el aviso.');
    }

    /**
     * @return Collection<int, Alerta>
     */
    private function avisos(): Collection
    {
        return Alerta::whereIn('id', AlertaDestinatario::where('usuario_id', $this->admSistema->id)->pluck('alerta_id'))->orderBy('id')->get();
    }

    /**
     * @return list<string>
     */
    private function titulos(): array
    {
        return $this->avisos()->pluck('titulo')->values()->all();
    }
}
