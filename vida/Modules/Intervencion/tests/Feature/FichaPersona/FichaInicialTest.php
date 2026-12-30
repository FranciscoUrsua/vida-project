<?php

namespace Modules\Intervencion\Tests\Feature\FichaPersona;

use App\Models\CatalogoSistema;
use App\Models\Ciudadano;
use App\Models\User;
use App\Support\Fichas\ValidadorDatosFicha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Intervencion\Database\Seeders\FichaSociodemograficaSeeder;
use Modules\Intervencion\Http\Livewire\RegistrarValoracionPage;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Ficha inicial «Datos sociodemográficos» (TF-SDE-32 a 34, bloque E): la siembra la migración de
 * datos, el seeder no pisa lo editado en el backoffice y no se ofrece como valoración.
 *
 * @see docs/instrucciones-cli/2026-11-ficha-sociodemografica.md, bloque E
 */
class FichaInicialTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    #[Test]
    public function tf_sde_32_tras_la_migracion_existe_la_ficha_sociodemografica_con_sus_diez_campos(): void
    {
        $tipo = TipoFicha::where('codigo', 'sociodemografica')->first();

        $this->assertNotNull($tipo, 'La migración de datos siembra la ficha inicial.');
        $this->assertSame('persona', $tipo->uso);
        $this->assertTrue($tipo->activo);

        $campos = collect($tipo->schema['campos']);
        $this->assertSame([
            'pais_nacimiento', 'nacionalidad', 'segunda_nacionalidad', 'anio_llegada_espana', 'idioma_principal',
            'nivel_estudios', 'situacion_laboral', 'ingresos_netos_mensuales', 'numero_pagas', 'fecha_referencia_ingresos',
        ], $campos->pluck('id')->all());

        $this->assertSame(
            ['pais_nacimiento' => 'comun.pais', 'nacionalidad' => 'comun.pais', 'segunda_nacionalidad' => 'comun.pais', 'idioma_principal' => 'comun.idioma', 'nivel_estudios' => 'comun.nivel_estudios', 'situacion_laboral' => 'comun.situacion_laboral'],
            $campos->where('tipo', 'catalogo')->pluck('catalogo', 'id')->all(),
        );
        $this->assertSame('Estudios terminados de mayor nivel', $campos->firstWhere('id', 'nivel_estudios')['etiqueta']);
        $this->assertSame('€', $campos->firstWhere('id', 'ingresos_netos_mensuales')['unidad']);
        $this->assertSame('fecha', $campos->firstWhere('id', 'fecha_referencia_ingresos')['tipo']);
        $this->assertFalse($campos->contains(fn (array $c) => $c['obligatorio']), 'Todo es voluntario (SD-9).');

        // Cada grupo de catálogo tiene valores con los que contestar
        foreach ($campos->where('tipo', 'catalogo')->pluck('catalogo')->unique() as $grupo) {
            $this->assertGreaterThan(1, CatalogoSistema::where('grupo', $grupo)->vigentes()->count(), $grupo);
        }
    }

    #[Test]
    public function solo_los_campos_de_nacionalidad_admiten_las_claves_sin_nacionalidad(): void
    {
        $tipo = TipoFicha::where('codigo', 'sociodemografica')->firstOrFail();
        $admiten = fn (): array => collect($tipo->refresh()->schema['campos'])->where('admite_restringidos', ['sin_nacionalidad'])->pluck('id')->all();
        $this->assertSame(['nacionalidad', 'segunda_nacionalidad'], $admiten());

        // Instalación anterior: ficha sin la opción, con la etiqueta cambiada y un campo retirado
        $schema = $tipo->schema;
        unset($schema['campos'][1]['admite_restringidos'], $schema['campos'][2]);
        $schema['campos'] = array_values($schema['campos']);
        $schema['campos'][1]['etiqueta'] = 'Nacionalidad actual';
        $tipo->update(['schema' => $schema]);
        CatalogoSistema::where('grupo', 'comun.pais')->where('clave', 'XXA')->delete();

        $migracion = require module_path('Intervencion', 'database/migrations/2026_12_30_100002_admite_claves_sin_nacionalidad.php');
        $migracion->up();
        $migracion->up();
        $this->migracionRestringidos()->up();

        $this->assertSame(['nacionalidad'], $admiten());
        $this->assertCount(9, $tipo->schema['campos']);
        $this->assertSame('Nacionalidad actual', $tipo->schema['campos'][1]['etiqueta']);
        $this->assertSame('Apátrida', CatalogoSistema::etiquetaDe('comun.pais', 'XXA'));
    }

    #[Test]
    public function tf_sde_37_la_migracion_renombra_la_marca_y_respeta_lo_demas(): void
    {
        // Dado lo que dejó 2026_12_30_100002, con cambios de la instalación y una ficha guardada
        $tipo = TipoFicha::where('codigo', 'sociodemografica')->firstOrFail();
        $schema = $tipo->schema;
        foreach ([1 => true, 2 => false] as $i => $admite) {
            unset($schema['campos'][$i]['admite_restringidos']);
            $schema['campos'][$i]['admite_sin_nacionalidad'] = $admite;
        }
        $schema['campos'][1]['etiqueta'] = 'Nacionalidad actual';
        $schema['campos'][1]['propio'] = ['vacio' => (object) [], 'decimal' => 1.0];
        $json = (string) json_encode($schema, JSON_PRESERVE_ZERO_FRACTION);
        DB::table('tipo_fichas')->where('id', $tipo->id)->update(['schema' => $json]);

        $ficha = Ficha::create([
            'ciudadano_id' => Ciudadano::factory()->create()->id, 'tipo_ficha_id' => $tipo->id, 'schema_snapshot' => [],
            'profesional_id' => User::factory()->create()->id, 'datos' => ['nacionalidad' => 'XXB'], 'completada' => true,
        ]);
        DB::table('fichas')->where('id', $ficha->id)->update(['schema_snapshot' => $json]);
        DB::table('catalogos_sistema')->where('grupo', 'comun.pais')->where('clave', 'XXA')->update(['atributos' => '{"sin_nacionalidad": true, "ue": false, "propio": 1}']);

        $leer = fn (): array => [
            DB::table('tipo_fichas')->where('id', $tipo->id)->value('schema'),
            DB::table('fichas')->where('id', $ficha->id)->value('schema_snapshot'),
        ];
        $antes = $leer();

        // Cuando se aplica
        $this->migracionRestringidos()->up();

        // Entonces solo cambia la clave, en el tipo y en la copia de la ficha
        $esperado = $schema;
        foreach ([1 => ['sin_nacionalidad'], 2 => []] as $i => $motivos) {
            unset($esperado['campos'][$i]['admite_sin_nacionalidad']);
            $esperado['campos'][$i]['admite_restringidos'] = $motivos;
        }
        foreach ($leer() as $guardado) {
            $this->assertJsonStringEqualsJsonString((string) json_encode($esperado), $guardado);
        }
        $this->assertEquals(['restringido' => 'sin_nacionalidad', 'ue' => false, 'propio' => 1], CatalogoSistema::where('grupo', 'comun.pais')->where('clave', 'XXA')->sole()->atributos);
        $this->assertSame(['nacionalidad' => 'XXB'], $ficha->fresh()->datos);
        $this->assertContains('XXB', ValidadorDatosFicha::valoresPermitidos(['origen' => 'catalogo'] + $ficha->fresh()->schema_snapshot['campos'][1]));

        // Y down() lo devuelve a como estaba
        $this->migracionRestringidos()->down();
        $this->assertSame($antes, $leer());
        $this->assertEquals(['sin_nacionalidad' => true, 'ue' => false, 'propio' => 1], CatalogoSistema::where('grupo', 'comun.pais')->where('clave', 'XXA')->sole()->atributos);
    }

    #[Test]
    public function tf_sde_38_un_campo_sin_id_no_rompe_la_migracion_de_nacionalidad(): void
    {
        $campo = fn (array $cambios): array => $cambios + ['tipo' => 'catalogo', 'catalogo' => 'comun.pais'];
        DB::table('tipo_fichas')->where('codigo', 'sociodemografica')->update(['schema' => json_encode(['campos' => [
            $campo(['etiqueta' => 'Sin id']), $campo(['id' => 'pais_nacimiento']), $campo(['id' => 'nacionalidad']),
        ]])]);

        // [negativo] Sin `?? null`, el primer campo lanza un índice indefinido
        (require module_path('Intervencion', 'database/migrations/2026_12_30_100002_admite_claves_sin_nacionalidad.php'))->up();

        $campos = TipoFicha::where('codigo', 'sociodemografica')->firstOrFail()->schema['campos'];
        $this->assertSame([false, false, true], array_map(fn (array $c): bool => $c['admite_sin_nacionalidad'] ?? false, $campos));
    }

    #[Test]
    public function tf_sde_33_volver_a_ejecutar_el_seeder_no_sobrescribe_un_schema_editado(): void
    {
        $tipo = TipoFicha::where('codigo', 'sociodemografica')->firstOrFail();
        $schema = $tipo->schema;
        array_pop($schema['campos']);
        $schema['campos'][0]['etiqueta'] = 'País donde nació';
        $tipo->update(['schema' => $schema, 'nombre' => 'Datos sociodemográficos (editada)', 'activo' => false]);

        $this->seed(FichaSociodemograficaSeeder::class);

        $this->assertSame(1, TipoFicha::where('codigo', 'sociodemografica')->count(), 'No duplica.');
        $tipo->refresh();
        $this->assertCount(9, $tipo->schema['campos']);
        $this->assertSame('País donde nació', $tipo->schema['campos'][0]['etiqueta']);
        $this->assertSame('Datos sociodemográficos (editada)', $tipo->nombre);
        $this->assertFalse($tipo->activo, 'Tampoco la reactiva.');

        // Sin el tipo, el seeder la vuelve a crear entera
        $tipo->delete();
        $this->seed(FichaSociodemograficaSeeder::class);
        $this->assertCount(10, TipoFicha::where('codigo', 'sociodemografica')->firstOrFail()->schema['campos']);
    }

    #[Test]
    public function tf_sde_34_la_ficha_inicial_no_aparece_en_el_selector_de_valoraciones_de_ningun_centro(): void
    {
        $this->montarCircuito();
        $tipo = TipoFicha::where('codigo', 'sociodemografica')->firstOrFail();

        // Aunque un tipo de centro la tuviera en su catálogo de fichas (SD-11 y uso persona)
        $this->tipoCss->tiposFicha()->syncWithoutDetaching([$tipo->id]);

        foreach (Centro::all() as $centro) {
            $this->assertNotContains($tipo->id, app(ConfiguracionEfectivaCentro::class)->tiposFicha($centro)->pluck('id')->all(), $centro->nombre);
        }
        $this->assertNotContains($tipo->id, TipoFicha::activos()->deValoracion()->pluck('id')->all());

        $this->actingAs($this->tsNorte);
        $pagina = Livewire::test(RegistrarValoracionPage::class, ['historia' => $this->historiaAna])->instance();
        $this->assertInstanceOf(RegistrarValoracionPage::class, $pagina);
        $this->assertArrayNotHasKey($tipo->id, $pagina->fichasDisponibles());
    }

    private function migracionRestringidos(): object
    {
        return require module_path('Intervencion', 'database/migrations/2026_12_30_100003_generaliza_valores_restringidos.php');
    }
}
