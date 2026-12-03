<?php

namespace Tests\Feature\Busqueda;

use App\Models\Ciudadano;
use App\Services\Busqueda\IndiceBusquedaCiudadanos;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Prueba de volumen del índice de búsqueda (B15 de los bloqueantes de la 1.0): con 50 000 personas,
 * la búsqueda por dos palabras responde en menos de 300 ms en local. Tarda varios minutos en
 * preparar los datos, así que solo corre con VIDA_PRUEBA_VOLUMEN=1 (no en la suite nocturna).
 * Al terminar vacía las tablas de la BD de test.
 */
class VolumenBusquedaTest extends TestCase
{
    // Sin RefreshDatabase: 50 000 altas en una sola transacción de test (un savepoint por alta)
    // agotan la memoria compartida de PostgreSQL; aquí cada bloque confirma su transacción.
    use DatabaseTruncation;

    private const PERSONAS = 50000;

    #[Test]
    public function busqueda_por_dos_palabras_con_50000_personas(): void
    {
        if (getenv('VIDA_PRUEBA_VOLUMEN') !== '1') {
            $this->markTestSkipped('Prueba de volumen: lanzar con VIDA_PRUEBA_VOLUMEN=1.');
        }

        for ($hecho = 0; $hecho < self::PERSONAS - 1; $hecho += 1000) {
            DB::transaction(fn () => Ciudadano::factory()->count(min(1000, self::PERSONAS - 1 - $hecho))->create());
        }
        $buscada = Ciudadano::factory()->create(['nombre' => 'Remedios', 'apellido1' => 'Villalba', 'apellido2' => 'Ortega']);
        DB::statement('ANALYZE ciudadano_tokens_busqueda');

        $indice = app(IndiceBusquedaCiudadanos::class);
        $indice->buscarIds('rem vill');

        $tiempos = [];
        foreach (['remedios villalba', 'rem vill', 'villalba ortega', 'garcia lopez', 'mar san'] as $texto) {
            $inicio = hrtime(true);
            $ids = $indice->buscarIds($texto);
            $tiempos[$texto] = (hrtime(true) - $inicio) / 1e6;
            if (str_starts_with($texto, 'rem') || str_starts_with($texto, 'vill')) {
                $this->assertContains($buscada->id, $ids);
            }
        }

        fwrite(STDERR, sprintf("\nPersonas: %d; filas del índice: %d\n", Ciudadano::count(), DB::table('ciudadano_tokens_busqueda')->count()));
        foreach ($tiempos as $texto => $ms) {
            fwrite(STDERR, sprintf("  «%s»: %.1f ms\n", $texto, $ms));
        }

        $this->assertLessThan(300, max($tiempos));
    }
}
