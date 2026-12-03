<?php

namespace Tests\Feature\Busqueda;

use App\Models\Ciudadano;
use App\Services\Busqueda\IndiceBusquedaCiudadanos;
use App\Support\Busqueda\NormalizadorBusqueda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Intervencion\Http\Livewire\BuscarCiudadanoPage;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Índice de búsqueda ciego de nombres y fecha de nacimiento (B15 de los bloqueantes de la 1.0):
 * huellas HMAC de cada palabra normalizada y de sus prefijos de 3 o más letras, con una clave
 * propia. Sustituye el filtrado en PHP de 500 registros descifrados.
 *
 * @see docs/instrucciones-cli/2026-12-bloqueantes-1-0.md (fase 4, TF-BLQ-36 a 44)
 */
class IndiceBusquedaTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    private IndiceBusquedaCiudadanos $indice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
        $this->indice = app(IndiceBusquedaCiudadanos::class);
    }

    /** TF-BLQ-36 — «José María», «JOSE MARIA» y «jose-maria» dan las mismas huellas; «Muñoz» y «munoz», también. */
    #[Test]
    public function tf_blq_36_normalizacion(): void
    {
        $this->assertSame(['jose', 'maria'], NormalizadorBusqueda::palabras('José María'));
        $huellas = fn (string $texto) => $this->indice->huellasDeTexto($texto);

        $this->assertSame($huellas('José María'), $huellas('JOSE MARIA'));
        $this->assertSame($huellas('José María'), $huellas('jose-maria'));
        $this->assertSame($huellas('Muñoz'), $huellas('munoz'));
        $this->assertNotSame($huellas('Muñoz'), $huellas('Muñiz'));
    }

    /** TF-BLQ-37 — «garc lop» encuentra a García López y no a García Martín. [negativo] */
    #[Test]
    public function tf_blq_37_busqueda_por_prefijo(): void
    {
        $lopez = $this->persona('Lucía', 'García', 'López');
        $martin = $this->persona('Lucía', 'García', 'Martín');

        $ids = $this->buscar('garc lop');
        $this->assertContains($lopez->id, $ids);
        $this->assertNotContains($martin->id, $ids);

        // La palabra completa va antes que el prefijo
        $garcilaso = $this->persona('Pedro', 'Garcilaso', 'Ruiz');
        $orden = $this->buscar('garcia');
        $this->assertNotContains($garcilaso->id, $orden);
        $this->assertSame([$lopez->id, $martin->id], array_values(array_intersect($this->buscar('garc'), [$lopez->id, $martin->id])));
        $this->assertContains($garcilaso->id, $this->buscar('garc'));
    }

    /** TF-BLQ-38 — Una palabra de 2 letras no se busca y la pantalla lo indica. [negativo] */
    #[Test]
    public function tf_blq_38_menos_de_tres_letras(): void
    {
        $this->persona('Li', 'Wang', null);
        $this->assertSame([], $this->buscar('li'));

        Livewire::actingAs($this->tsNorte)->test(BuscarCiudadanoPage::class)
            ->set('campoBusqueda', 'nombre')
            ->set('query', 'li')
            ->call('buscar')
            ->assertSet('resultados', [])
            ->assertSee('al menos 3 letras');
    }

    /** TF-BLQ-39 — El filtro por fecha de nacimiento reduce los resultados a la persona correcta. */
    #[Test]
    public function tf_blq_39_fecha_de_nacimiento(): void
    {
        $una = $this->persona('Marta', 'Sanz', null, '1980-03-15');
        $otra = $this->persona('Marta', 'Sanz', null, '1991-07-02');

        $this->assertEqualsCanonicalizing([$una->id, $otra->id], array_values(array_intersect($this->buscar('marta sanz'), [$una->id, $otra->id])));
        $this->assertSame([$una->id], $this->buscar('marta sanz', '1980-03-15'));

        Livewire::actingAs($this->tsNorte)->test(BuscarCiudadanoPage::class)
            ->set('campoBusqueda', 'nombre')
            ->set('query', 'marta sanz')
            ->set('fechaNacimiento', '1991-07-02')
            ->call('buscar')
            ->assertCount('resultados', 1)
            ->assertSet('resultados.0.ciudadano_id', $otra->id);
    }

    /** TF-BLQ-40 — La tabla de tokens no contiene el nombre ni sus prefijos en claro. [negativo] */
    #[Test]
    public function tf_blq_40_sin_texto_en_claro(): void
    {
        $persona = $this->persona('Bartolomé', 'Zuluaga', 'Etxeberria', '1975-01-20');
        $filas = DB::table('ciudadano_tokens_busqueda')->where('ciudadano_id', $persona->id)->get();
        $this->assertNotEmpty($filas);

        $volcado = mb_strtolower($filas->toJson());
        foreach (['bartolome', 'bar', 'zuluaga', 'zul', 'etxeberria', 'etx', '1975-01-20', '1975'] as $texto) {
            $this->assertStringNotContainsString($texto, $volcado, "«{$texto}» no está en claro");
        }
        $this->assertTrue($filas->every(fn ($f) => preg_match('/^[0-9a-f]{64}$/', $f->token) === 1), 'Solo huellas');
    }

    /** TF-BLQ-41 — Al cambiar el apellido, el antiguo ya no la encuentra y el nuevo sí; dada de baja, no sale. */
    #[Test]
    public function tf_blq_41_mantenimiento(): void
    {
        $persona = $this->persona('Irene', 'Quintana', null);
        $this->assertContains($persona->id, $this->buscar('irene quintana'));

        $persona->update(['apellido1' => 'Valdivia']);
        $this->assertNotContains($persona->id, $this->buscar('irene quintana'));
        $this->assertContains($persona->id, $this->buscar('irene valdivia'));

        $persona->delete();
        $this->assertNotContains($persona->id, $this->buscar('irene valdivia'));
    }

    /** TF-BLQ-42 — Con 600 personas, el buscador encuentra a la número 600 (antes, solo las 500 primeras). */
    #[Test]
    public function tf_blq_42_mas_de_quinientas(): void
    {
        Ciudadano::factory()->count(599)->create();
        $ultima = $this->persona('Eustaquia', 'Benavente', null);

        $resultados = Livewire::actingAs($this->tsNorte)->test(BuscarCiudadanoPage::class)
            ->set('campoBusqueda', 'nombre')
            ->set('query', 'eustaquia benavente')
            ->call('buscar')
            ->get('resultados');

        $this->assertContains($ultima->id, array_column($resultados, 'ciudadano_id'));
    }

    /** TF-BLQ-43 — Una protegida encontrada por el índice sigue enmascarada para quien no la gestiona. [negativo] */
    #[Test]
    public function tf_blq_43_protegidas_en_la_busqueda(): void
    {
        $resultados = Livewire::actingAs($this->coordIgualdad)->test(BuscarCiudadanoPage::class)
            ->set('campoBusqueda', 'nombre')
            ->set('query', $this->marta->nombre.' '.$this->marta->apellido1)
            ->call('buscar')
            ->get('resultados');

        /** @var list<array<string, mixed>> $resultados */
        $fila = collect($resultados)->firstWhere('ciudadano_id', $this->marta->id);
        $this->assertNotNull($fila, 'El índice la encuentra');
        $this->assertNull($fila['nombre'], 'Enmascarada');
        $this->assertSame('solicitar_acceso', $fila['accion']);
    }

    /** TF-BLQ-44 — `busqueda:reindexar` con una clave nueva deja la búsqueda funcionando; dos ejecuciones, el mismo resultado. */
    #[Test]
    public function tf_blq_44_reindexar(): void
    {
        $persona = $this->persona('Leocadia', 'Ferrándiz', null);
        $antes = DB::table('ciudadano_tokens_busqueda')->where('ciudadano_id', $persona->id)->pluck('token')->sort()->values()->all();

        config(['busqueda.clave' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->app->forgetInstance(IndiceBusquedaCiudadanos::class);
        $this->assertNotContains($persona->id, app(IndiceBusquedaCiudadanos::class)->buscarIds('leocadia'), 'Con la clave nueva, el índice viejo no sirve');

        $this->artisan('busqueda:reindexar')->assertSuccessful();
        $primera = DB::table('ciudadano_tokens_busqueda')->orderBy('ciudadano_id')->orderBy('campo')->orderBy('token')->get(['ciudadano_id', 'campo', 'token', 'completa'])->toJson();
        $this->artisan('busqueda:reindexar')->assertSuccessful();
        $segunda = DB::table('ciudadano_tokens_busqueda')->orderBy('ciudadano_id')->orderBy('campo')->orderBy('token')->get(['ciudadano_id', 'campo', 'token', 'completa'])->toJson();

        $this->assertSame($primera, $segunda, 'Idempotente');
        $despues = DB::table('ciudadano_tokens_busqueda')->where('ciudadano_id', $persona->id)->pluck('token')->sort()->values()->all();
        $this->assertNotSame($antes, $despues, 'Huellas nuevas');
        $this->assertContains($persona->id, app(IndiceBusquedaCiudadanos::class)->buscarIds('leocadia ferr'));

        // Una sola persona
        $this->artisan('busqueda:reindexar', ['ciudadano' => $persona->id])->expectsOutputToContain('1')->assertSuccessful();
    }

    private function persona(string $nombre, string $apellido1, ?string $apellido2, string $fecha = '1970-01-01'): Ciudadano
    {
        return Ciudadano::factory()->create(['nombre' => $nombre, 'apellido1' => $apellido1, 'apellido2' => $apellido2, 'fecha_nacimiento' => $fecha]);
    }

    /** @return list<int> */
    private function buscar(string $texto, ?string $fecha = null): array
    {
        return app(IndiceBusquedaCiudadanos::class)->buscarIds($texto, $fecha);
    }
}
