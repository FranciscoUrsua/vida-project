<?php

namespace Modules\Prestaciones\Tests\Feature\Solicitudes;

use App\Models\Ciudadano;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Prestaciones\Http\Livewire\BandejaTramitacionPage;
use Modules\Prestaciones\Models\SolicitudPrestacion;
use Modules\Prestaciones\Tests\Concerns\SolicitudesTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Paginación de la pestaña «Enviadas» de la bandeja de tramitación (paso 5.2 de la fase 5 de
 * low hanging fruit, junto a TF-LHF-39): se ordena en la BD y se pagina, también por el
 * nombre cifrado de la persona; las demás pestañas no se paginan.
 */
class BandejaEnviadasPaginacionTest extends TestCase
{
    use RefreshDatabase;
    use SolicitudesTestSetup;

    /**
     * Escenario de solicitudes.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarSolicitudes();
    }

    /** «Enviadas» pagina de 25 en 25, conserva el orden de la cabecera entre páginas y vuelve a la 1 al reordenar. */
    #[Test]
    public function enviadas_paginada_y_ordenada(): void
    {
        $original = $this->sadEnviada();
        $zoila = Ciudadano::factory()->create(['nombre' => 'Zoila', 'apellido1' => 'Zamora']);
        $aaron = Ciudadano::factory()->create(['nombre' => 'Aaron', 'apellido1' => 'Abad']);

        // 30 enviadas: la original (Ana) y 29 copias alternando a Zoila y Aaron, con movimientos escalonados
        for ($i = 1; $i <= 29; $i++) {
            $copia = $original->replicate();
            $copia->ciudadano_id = ($i % 2 === 0 ? $zoila : $aaron)->id;
            $copia->timestamps = false;
            $copia->updated_at = now()->subHours(100 - $i);
            $copia->save();
        }

        $bandeja = Livewire::actingAs($this->tramitadora1)->test(BandejaTramitacionPage::class)->call('verPestana', 'enviadas');
        $pagina1 = $bandeja->get('solicitudes');
        $this->assertSame(30, $pagina1->total());
        $this->assertCount(25, $pagina1->items());

        // Por persona (cifrada): todas las de Aaron, luego Ana y luego Zoila, también en la página 2
        $bandeja->call('ordenar', 'persona');
        $ids = $this->idsDeTodasLasPaginas($bandeja);
        $esperado = SolicitudPrestacion::where('estado', 'enviada')->get()
            ->sortBy(fn (SolicitudPrestacion $s) => [match ($s->ciudadano_id) {
                $aaron->id => 0, $zoila->id => 2, default => 1,
            }, $s->updated_at->getTimestamp(), $s->id])
            ->pluck('id')->values()->all();
        $this->assertSame($esperado, $ids);

        // Cambiar el orden vuelve a la primera página
        $bandeja->call('gotoPage', 2, 'enviadas')->call('ordenar', 'persona');
        $this->assertSame(1, $bandeja->get('solicitudes')->currentPage());
        $this->assertSame($zoila->id, $bandeja->get('solicitudes')->first()->ciudadano_id);

        // [negativo] Las demás pestañas siguen sin paginar
        $this->assertNotInstanceOf(Paginator::class, Livewire::actingAs($this->tramitadora1)->test(BandejaTramitacionPage::class)->get('solicitudes'));
    }

    /**
     * Ids de las solicitudes de todas las páginas de «Enviadas», en orden.
     *
     * @param Testable<Component> $bandeja
     *
     * @return list<int>
     */
    private function idsDeTodasLasPaginas(Testable $bandeja): array
    {
        $ids = [];
        $ultima = $bandeja->get('solicitudes')->lastPage();
        for ($pagina = 1; $pagina <= $ultima; $pagina++) {
            $bandeja->call('gotoPage', $pagina, 'enviadas');
            $ids = [...$ids, ...collect($bandeja->get('solicitudes')->items())->pluck('id')->all()];
        }

        return $ids;
    }
}
