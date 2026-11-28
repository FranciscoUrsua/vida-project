<?php

namespace Tests\Feature\Acceso;

use App\Models\Ciudadano;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Ciudadania\Http\Livewire\AltaCiudadano;
use Modules\Ciudadania\Http\Livewire\FichaCiudadanoPage;
use Modules\Ciudadania\Models\CiudadanoIdentificador;
use Modules\Intervencion\Http\Livewire\BuscarCiudadanoPage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-LHF-15 a 17 — Forma canónica de los documentos de identidad (L4 de
 * docs/instrucciones-cli/2026-11-low-hanging-fruit.md): mayúsculas, sin espacios,
 * guiones, puntos ni barras, al guardar, al calcular el hash y al buscar.
 */
class DocumentoCanonicoTest extends TestCase
{
    use RefreshDatabase;

    private User $ts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);

        $uo = UnidadOrganizativa::create(['nombre' => 'CSS Documentos', 'tipo' => 'centro', 'parent_id' => null, 'activa' => true]);
        $this->tipoCentroId('css_quien_abre', ['modo_asignacion_referencia' => 'quien_abre']);
        $this->centroParaUo($uo, 'css_quien_abre');

        $this->ts = User::create(['name' => 'ts.documentos', 'email' => 'ts.documentos@vida360.test', 'password' => 'secreto', 'email_verified_at' => now(), 'primer_acceso' => false]);
        $this->ts->assignRole('intervencion');
        UsuarioUo::create(['usuario_id' => $this->ts->id, 'unidad_organizativa_id' => $uo->id, 'tipo_vinculo' => 'interno', 'fecha_inicio' => today()->toDateString()]);
    }

    /** TF-LHF-15 — Un NIE dado de alta con guiones se guarda canónico y se encuentra escrito de tres formas. */
    #[Test]
    public function tf_lhf_15_nie_con_y_sin_guiones(): void
    {
        $id = $this->alta('Nora', 'nie', 'X-1234567-L');

        $this->assertSame('X1234567L', CiudadanoIdentificador::where('ciudadano_id', $id)->sole()->valor);
        foreach (['X1234567L', 'x1234567l', 'X-1234567-L', ' x 1234567.l '] as $escrito) {
            $this->assertSame([$id], array_column($this->buscar($escrito), 'ciudadano_id'), $escrito);
        }
    }

    /** TF-LHF-16 — Un NIF guardado con guion desde la ficha queda canónico y se encuentra. */
    #[Test]
    public function tf_lhf_16_nif_desde_la_ficha(): void
    {
        $id = $this->alta('Pedro', 'nif', '');

        Livewire::actingAs($this->ts)
            ->test(FichaCiudadanoPage::class, ['ciudadano' => $id])
            ->call('abrirModalDocumento')
            ->set('nuevoTipoDocumento', 'nif')
            ->set('nuevoValorDocumento', '12345678-Z')
            ->call('guardarDocumento')
            ->assertHasNoErrors();

        $this->assertSame('12345678Z', CiudadanoIdentificador::where('ciudadano_id', $id)->whereNull('fecha_fin')->sole()->valor);
        $this->assertSame([$id], array_column($this->buscar('12345678Z'), 'ciudadano_id'));
    }

    /** TF-LHF-17 — La migración deja las filas antiguas en forma canónica con su hash; la segunda no cambia nada. */
    #[Test]
    public function tf_lhf_17_migracion_de_documentos(): void
    {
        $persona = Ciudadano::factory()->create();
        // Filas como las dejaba el código anterior: valor tal cual y hash solo en minúsculas
        $antiguos = CiudadanoIdentificador::withoutEvents(fn () => collect(['X-1234567-L', '1234 5678 z', 'ab/12.345'])
            ->map(fn (string $valor) => CiudadanoIdentificador::create([
                'ciudadano_id' => $persona->id, 'tipo' => 'nie', 'valor' => $valor, 'valor_hash' => hash('sha256', strtolower($valor)),
                'fecha_inicio' => '2026-01-01', 'verificado' => false, 'fuente' => 'manual',
            ])));
        // [negativo] Antes de migrar, la búsqueda canónica no las encuentra
        $this->assertFalse(CiudadanoIdentificador::where('valor_hash', CiudadanoIdentificador::hashDe('X1234567L'))->exists());

        $migracion = require database_path('migrations/2026_11_28_100003_documentos_identidad_forma_canonica.php');
        $migracion->up();

        $esperados = ['X1234567L', '12345678Z', 'AB12345'];
        foreach ($antiguos as $i => $antiguo) {
            $fila = CiudadanoIdentificador::findOrFail($antiguo->id);
            $this->assertSame($esperados[$i], $fila->valor);
            $this->assertSame(CiudadanoIdentificador::hashDe($esperados[$i]), $fila->valor_hash);
        }

        $antes = CiudadanoIdentificador::orderBy('id')->get(['id', 'valor_hash', 'updated_at'])->toArray();
        $migracion->up();
        $this->assertSame($antes, CiudadanoIdentificador::orderBy('id')->get(['id', 'valor_hash', 'updated_at'])->toArray());
    }

    /**
     * Alta de una persona desde el formulario, con documento si se da.
     *
     * @param string $nombre
     * @param string $tipo
     * @param string $valor
     *
     * @return int ID del ciudadano creado.
     */
    private function alta(string $nombre, string $tipo, string $valor): int
    {
        Livewire::actingAs($this->ts)
            ->test(AltaCiudadano::class)
            ->set('fase', 'formulario')
            ->set('nombre', $nombre)
            ->set('apellido1', 'Canónico')
            ->set('sexo', 'F')
            ->set('fechaNacimiento', '1985-05-05')
            ->set('tipoDocumento', $tipo)
            ->set('valorDocumento', $valor)
            ->call('guardar')
            ->assertSet('fase', 'confirmacion');

        // Los nombres van cifrados: el recién creado es el último
        return (int) Ciudadano::withoutGlobalScopes()->latest('id')->value('id');
    }

    /**
     * Resultados del buscador por documento.
     *
     * @param string $termino
     *
     * @return list<array<string, mixed>>
     */
    private function buscar(string $termino): array
    {
        return Livewire::actingAs($this->ts)
            ->test(BuscarCiudadanoPage::class)
            ->set('campoBusqueda', 'doc')
            ->set('query', $termino)
            ->call('buscar')
            ->get('resultados');
    }
}
