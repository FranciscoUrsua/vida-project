<?php

namespace Modules\Encuestas\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Modules\Centro\Models\Centro;
use Modules\Encuestas\Enums\EstadoFolio;
use Modules\Encuestas\Models\EncuestaFolio;
use Modules\Encuestas\Models\EncuestaVersion;
use Modules\Encuestas\Support\FolioGenerator;
use Modules\Encuestas\Tests\Concerns\EncuestasTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Encuestas de satisfacción, grupo H (permisos), en las policies. Los servicios del paso 4 y las
 * acciones Livewire del paso 6 añaden sus comprobaciones en sus propios tests.
 *
 * @see docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md grupo H (TF-ENC, aquí TF-ESA: DS-2026-12-10-01)
 */
class PermisosTest extends TestCase
{
    use EncuestasTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEncuestas();
    }

    /** TF-ESA-32 — Matriz de permisos de §8 con DS-2026-12-10-01. */
    #[Test]
    public function tf_esa_32_matriz_de_permisos(): void
    {
        // Imprimen y graban en su centro: supervisión, intervención, consulta_basica y tramitación
        foreach ([$this->directoraVallecas, $this->psicologaVallecas, $this->auxVallecas, $this->tramitadorVallecas] as $usuario) {
            $this->assertTrue($this->recoge($usuario, $this->ciamVallecas), $usuario->email);
            // [negativo] No en un centro al que no están adscritos
            $this->assertFalse($this->recoge($usuario, $this->ciamUsera), $usuario->email);
        }
        $this->assertTrue($this->recoge($this->directoraUsera, $this->ciamUsera));

        // [negativo] Sin la opción en el tipo, nadie imprime ni graba
        $this->assertFalse($this->recoge($this->tsNorte, $this->cssNorte));
        $this->assertFalse($this->recoge($this->directoraNorte, $this->cssNorte));

        // [negativo] La UO superior y adm_sistema no imprimen ni graban
        foreach ([$this->coordIgualdad, $this->admin] as $usuario) {
            $this->assertFalse($this->recoge($usuario, $this->ciamVallecas), $usuario->email);
            $this->assertFalse($this->recoge($usuario, $this->ciamUsera), $usuario->email);
        }

        // Gestión de la recogida: su centro; la UO superior, sus descendientes; adm_sistema, todos
        $this->assertTrue($this->veGestion($this->directoraVallecas, $this->ciamVallecas));
        $this->assertTrue($this->veGestion($this->coordIgualdad, $this->ciamVallecas));
        $this->assertTrue($this->veGestion($this->coordIgualdad, $this->ciamUsera));
        $this->assertTrue($this->veGestion($this->admin, $this->cssNorte));
        // [negativo]
        $this->assertFalse($this->veGestion($this->coordIgualdad, $this->cssNorte));
        $this->assertFalse($this->veGestion($this->directoraUsera, $this->ciamVallecas));
        foreach ([$this->psicologaVallecas, $this->auxVallecas, $this->tramitadorVallecas] as $usuario) {
            $this->assertFalse($this->veGestion($usuario, $this->ciamVallecas), $usuario->email);
        }

        // La gestión no depende de la opción: desactivarla no oculta lo registrado (TF-ESA-03)
        $this->tipoCiam->update(['usa_encuestas_satisfaccion' => false]);
        $this->assertTrue($this->veGestion($this->directoraVallecas, $this->ciamVallecas->fresh()));
        $this->assertFalse($this->recoge($this->directoraVallecas, $this->ciamVallecas->fresh()));
        $this->tipoCiam->update(['usa_encuestas_satisfaccion' => true]);

        // Anular folios: supervisión del centro del folio y adm_sistema
        $folio = $this->folio($this->ciamVallecas);
        $this->assertTrue(Gate::forUser($this->directoraVallecas)->allows('anular', $folio));
        $this->assertTrue(Gate::forUser($this->admin)->allows('anular', $folio));
        // [negativo] Ni la UO superior (lectura), ni la directora de otro centro, ni quien graba
        foreach ([$this->coordIgualdad, $this->directoraUsera, $this->auxVallecas, $this->psicologaVallecas] as $usuario) {
            $this->assertFalse(Gate::forUser($usuario)->allows('anular', $folio), $usuario->email);
        }

        // Versiones: solo adm_sistema
        $this->assertTrue(Gate::forUser($this->admin)->allows('create', EncuestaVersion::class));
        foreach ([$this->directoraVallecas, $this->coordIgualdad, $this->psicologaVallecas, $this->auxVallecas] as $usuario) {
            $this->assertFalse(Gate::forUser($usuario)->allows('create', EncuestaVersion::class), $usuario->email);
            $this->assertFalse(Gate::forUser($usuario)->allows('viewAny', EncuestaVersion::class), $usuario->email);
        }
    }

    private function recoge(User $usuario, Centro $centro): bool
    {
        $gate = Gate::forUser($usuario);

        // Imprimir y grabar siguen siempre la misma regla
        $this->assertSame($gate->allows('imprimir', [EncuestaFolio::class, $centro]), $gate->allows('grabar', [EncuestaFolio::class, $centro]));

        return $gate->allows('grabar', [EncuestaFolio::class, $centro]);
    }

    private function veGestion(User $usuario, Centro $centro): bool
    {
        return Gate::forUser($usuario)->allows('encuestas-gestion-ver', $centro);
    }

    private function folio(Centro $centro): EncuestaFolio
    {
        return EncuestaFolio::create([
            'codigo' => FolioGenerator::nuevo(),
            'centro_id' => $centro->id,
            'periodo_impresion' => '2026-12-01',
            'estado' => EstadoFolio::Pendiente,
        ]);
    }
}
