<?php

namespace Modules\Intervencion\Tests\Feature\Fichas;

use App\Filament\Resources\TipoFichaResource\Pages\EditTipoFicha;
use App\Livewire\Fichas\SeleccionMultiple;
use App\Models\CatalogoSistema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Intervencion\Http\Livewire\RegistrarValoracionPage;
use Modules\Intervencion\Http\Livewire\TimelineHistoriaSocial;
use Modules\Intervencion\Models\Apunte;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\PlanFichaDiagnostico;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Services\Actuaciones\ContextoActuacion;
use Modules\Intervencion\Services\Actuaciones\FichaPersonaService;
use Modules\Intervencion\Services\Actuaciones\ValoracionService;
use Modules\Intervencion\Services\PlanPdfService;
use Modules\Prestaciones\Tests\Concerns\SolicitudesTestSetup;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Campo de selección múltiple en las fichas (TF-PFE-10 a 16, grupo C; RN-PFE-10 a 13, D5).
 */
class SeleccionMultipleTest extends TestCase
{
    use RefreshDatabase;
    use SolicitudesTestSetup;

    private TipoFicha $fichaConvivencia;

    private TipoFicha $fichaApoyos;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarSolicitudes();

        $this->fichaConvivencia = TipoFicha::create([
            'nombre' => 'Valoración de la convivencia',
            'activo' => true,
            'schema' => ['campos' => [$this->campoConvivientes()]],
        ]);

        for ($i = 1; $i <= 15; $i++) {
            CatalogoSistema::create(['grupo' => 'prueba.apoyos', 'clave' => "AP{$i}", 'etiqueta' => "Apoyo {$i}"]);
        }
        $this->fichaApoyos = TipoFicha::create([
            'nombre' => 'Apoyos',
            'activo' => true,
            'schema' => ['campos' => [[
                'id' => 'apoyos', 'tipo' => 'seleccion_multiple', 'etiqueta' => 'Apoyos que recibe', 'obligatorio' => false, 'orden' => 1,
                'origen' => 'catalogo', 'catalogo' => 'prueba.apoyos', 'permite_otro' => false, 'min' => null, 'max' => null,
            ]]],
        ]);
    }

    /** TF-PFE-10 — `adm_sistema` crea el campo en Filament con 5 opciones, «Otros», mínimo 1 y máximo 3. */
    #[Test]
    public function tf_pfe_10_definicion_en_filament(): void
    {
        $tipo = TipoFicha::create(['nombre' => 'Vacía', 'activo' => true, 'schema' => ['campos' => [
            ['id' => 'nota', 'tipo' => 'texto', 'etiqueta' => 'Nota', 'obligatorio' => false, 'orden' => 1],
        ]]]);
        $this->actingAs($this->admin);

        $componente = Livewire::test(EditTipoFicha::class, ['record' => $tipo->getRouteKey()]);
        $bloques = $componente->get('data.schema');
        $bloques[(string) Str::uuid()] = ['type' => 'seleccion_multiple', 'data' => $this->datosBloque(['min' => '1', 'max' => '3'])];
        $componente->set('data.schema', $bloques)->call('save')->assertHasNoErrors();

        $campo = collect($tipo->fresh()->schema['campos'])->firstWhere('tipo', 'seleccion_multiple');
        $this->assertSame('opciones', $campo['origen']);
        $this->assertSame(['a', 'b', 'c', 'd', 'e'], array_column($campo['opciones'], 'valor'));
        $this->assertSame('Opción A', $campo['opciones'][0]['etiqueta']);
        $this->assertTrue($campo['permite_otro']);
        $this->assertSame(1, $campo['min']);
        $this->assertSame(3, $campo['max']);
        $this->assertArrayNotHasKey('catalogo', $campo);

        // Al volver a abrirlo y guardar sin cambios, el campo sigue igual
        Livewire::test(EditTipoFicha::class, ['record' => $tipo->getRouteKey()])->call('save')->assertHasNoErrors();
        $this->assertSame($campo, collect($tipo->fresh()->schema['campos'])->firstWhere('tipo', 'seleccion_multiple'));
    }

    /**
     * @return array<string, array{0: array<string, string>}>
     */
    public static function limitesInvalidos(): array
    {
        return [
            'máximo mayor que el número de opciones' => [['max' => '6']],
            'mínimo mayor que el máximo' => [['min' => '3', 'max' => '2']],
        ];
    }

    /**
     * TF-PFE-10 — Máximo mayor que las opciones o mínimo mayor que el máximo se rechazan. [negativo]
     *
     * @param array<string, string> $limites
     */
    #[Test]
    #[DataProvider('limitesInvalidos')]
    public function tf_pfe_10_limites_incoherentes_se_rechazan(array $limites): void
    {
        $tipo = TipoFicha::create(['nombre' => 'Vacía', 'activo' => true, 'schema' => ['campos' => [
            ['id' => 'nota', 'tipo' => 'texto', 'etiqueta' => 'Nota', 'obligatorio' => false, 'orden' => 1],
        ]]]);
        $this->actingAs($this->admin);

        $componente = Livewire::test(EditTipoFicha::class, ['record' => $tipo->getRouteKey()]);
        $bloques = $componente->get('data.schema');
        $bloques[(string) Str::uuid()] = ['type' => 'seleccion_multiple', 'data' => $this->datosBloque($limites)];
        $componente->set('data.schema', $bloques)->call('save');

        $this->assertSame(['nota'], array_column($tipo->fresh()->schema['campos'], 'id'), 'No se guarda');

        // El modelo también lo rechaza sin pasar por Filament
        $this->expectException(ValidationException::class);
        TipoFicha::create(['nombre' => 'Mala', 'activo' => true, 'schema' => ['campos' => [
            $this->campoConvivientes(array_map('intval', $limites)),
        ]]]);
    }

    /** TF-PFE-11 — Un valor válido se guarda con valores, no etiquetas, y se muestra con las etiquetas. */
    #[Test]
    public function tf_pfe_11_guardar_valido(): void
    {
        $ficha = $this->registrar(['convivientes' => ['seleccion' => ['a', 'c'], 'otro' => null]]);

        $this->assertSame(['seleccion' => ['a', 'c'], 'otro' => null], $ficha->fresh()->datos['convivientes']);
        $this->assertSame('Opción A, Opción C', $this->textoEnFicha($ficha));
    }

    /** TF-PFE-11 — Desde la pantalla de valoración: el campo se pinta, se guarda y, vacío siendo obligatorio, se rechaza. */
    #[Test]
    public function tf_pfe_11_desde_la_pantalla_de_valoracion(): void
    {
        $this->actingAs($this->tsNorte);

        Livewire::withQueryParams(['tipo_ficha' => $this->fichaConvivencia->id])
            ->test(RegistrarValoracionPage::class, ['historia' => $this->historiaAna])
            ->assertSeeHtml('wire:name="fichas.seleccion-multiple"')
            ->set('datos.convivientes', ['seleccion' => [], 'otro' => null])
            ->call('guardarDefinitivo')
            ->assertHasErrors('datos.convivientes')
            ->set('datos.convivientes', ['seleccion' => ['b', 'd'], 'otro' => null])
            ->call('guardarDefinitivo')
            ->assertHasNoErrors();

        $ficha = Ficha::where('tipo_ficha_id', $this->fichaConvivencia->id)->sole();
        $this->assertSame('Opción B, Opción D', $this->textoEnFicha($ficha));
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function valoresInvalidos(): array
    {
        return [
            'fuera de la lista' => [['seleccion' => ['a', 'z'], 'otro' => null]],
            'duplicados' => [['seleccion' => ['a', 'a'], 'otro' => null]],
            'más del máximo' => [['seleccion' => ['a', 'b', 'c', 'd'], 'otro' => null]],
            'ninguno siendo obligatorio' => [['seleccion' => [], 'otro' => null]],
            'nulo siendo obligatorio' => [null],
            'otros sin texto' => [['seleccion' => ['a', '__otro__'], 'otro' => '  ']],
            'texto sin otros' => [['seleccion' => ['a'], 'otro' => 'Abuela']],
            'array plano' => [['a', 'c']],
            'cadena' => ['a'],
            'clave desconocida' => [['seleccion' => ['a'], 'otro' => null, 'extra' => 1]],
        ];
    }

    /** TF-PFE-12 — Valores mal formados o que incumplen las reglas se rechazan con mensaje en el campo. [negativo] */
    #[Test]
    #[DataProvider('valoresInvalidos')]
    public function tf_pfe_12_validaciones(mixed $valor): void
    {
        try {
            $this->registrar(['convivientes' => $valor]);
            $this->fail('Se esperaba ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('datos.convivientes', $e->errors());
        }

        $this->assertSame(0, Ficha::where('tipo_ficha_id', $this->fichaConvivencia->id)->count());
    }

    /** TF-PFE-13 — «Otros» con su texto, en la ficha, el timeline y el documento del plan (`completo`). */
    #[Test]
    public function tf_pfe_13_otros(): void
    {
        $ficha = $this->registrar(['convivientes' => ['seleccion' => ['b', '__otro__'], 'otro' => 'Abuela materna']]);
        $esperado = 'Opción B, Otros: Abuela materna';

        $this->assertSame($esperado, $this->textoEnFicha($ficha));

        $apunte = Apunte::where('apuntable_type', Ficha::class)->where('apuntable_id', $ficha->id)->sole();
        $this->actingAs($this->tsNorte);
        Livewire::test(TimelineHistoriaSocial::class, ['historiaId' => $this->historiaAna->id, 'historia' => $this->historiaAna])
            ->call('verApunte', $apunte->id)
            ->assertSee($esperado);

        $this->planPiso->update(['valoraciones_en_documento' => 'completo']);
        PlanFichaDiagnostico::create(['plan_id' => $this->pisoAna->id, 'ficha_id' => $ficha->id, 'orden' => 1]);
        $ruta = tempnam(sys_get_temp_dir(), 'plan');
        file_put_contents($ruta, app(PlanPdfService::class)->generar($this->pisoAna->fresh()));
        $texto = (string) preg_replace('/\s+/u', ' ', (string) shell_exec('pdftotext -enc UTF-8 '.escapeshellarg($ruta).' -'));
        unlink($ruta);
        $this->assertStringContainsString($esperado, $texto);
    }

    /** TF-PFE-14 — Hasta 12 opciones, casillas; más, selector con búsqueda; una clave fuera del catálogo se rechaza. [negativo] */
    #[Test]
    public function tf_pfe_14_catalogo_y_presentacion(): void
    {
        $this->actingAs($this->tsNorte);
        $convivencia = $this->fichaConvivencia->schema['campos'][0];
        $apoyos = $this->fichaApoyos->schema['campos'][0];

        Livewire::test(SeleccionMultiple::class, ['campo' => $convivencia, 'idCampo' => 'campo-convivientes'])
            ->assertSeeHtml('id="campo-convivientes-4"')
            ->assertDontSeeHtml('id="campo-convivientes-buscar"')
            ->set('seleccion', ['a', 'c'])
            ->assertSet('valor', ['seleccion' => ['a', 'c'], 'otro' => null])
            ->set('seleccion', ['a', '__otro__'])
            ->assertSeeHtml('id="campo-convivientes-otro-texto"')
            ->set('otro', 'Vecina')
            ->assertSet('valor', ['seleccion' => ['a', '__otro__'], 'otro' => 'Vecina']);

        Livewire::test(SeleccionMultiple::class, ['campo' => $apoyos, 'idCampo' => 'campo-apoyos'])
            ->assertSeeHtml('id="campo-apoyos-buscar"')
            ->assertDontSeeHtml('type="checkbox"')
            ->set('busqueda', 'apoyo 1')
            ->assertSee('Apoyo 12')
            ->call('anadir', 'AP12')
            ->call('anadir', 'NO-EXISTE')
            ->assertSet('valor', ['seleccion' => ['AP12'], 'otro' => null]);

        $ficha = $this->registrar(['apoyos' => ['seleccion' => ['AP3', 'AP15'], 'otro' => null]], $this->fichaApoyos);
        $this->assertSame('Apoyo 3, Apoyo 15', $this->textoEnFicha($ficha, 'apoyos'));

        try {
            $this->registrar(['apoyos' => ['seleccion' => ['AP3', 'AP99'], 'otro' => null]], $this->fichaApoyos);
            $this->fail('Se esperaba ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('datos.apoyos', $e->errors());
        }
    }

    /** TF-PFE-15 — Cambiar las opciones del tipo después no cambia lo que muestra una ficha guardada (RN-PFE-13). */
    #[Test]
    public function tf_pfe_15_snapshot(): void
    {
        $ficha = $this->registrar(['convivientes' => ['seleccion' => ['a', 'c'], 'otro' => null]]);

        $schema = $this->fichaConvivencia->schema;
        $schema['campos'][0]['opciones'][0]['etiqueta'] = 'Renombrada';
        unset($schema['campos'][0]['opciones'][2]);
        $schema['campos'][0]['opciones'] = array_values($schema['campos'][0]['opciones']);
        $this->fichaConvivencia->update(['schema' => $schema]);

        $this->assertSame('Opción A, Opción C', $this->textoEnFicha($ficha->fresh()));
    }

    /** TF-PFE-16 — En una ficha de persona y en los parámetros de una solicitud: guardar, validar, mostrar. [negativo] */
    #[Test]
    public function tf_pfe_16_ficha_de_persona_y_solicitud(): void
    {
        $persona = TipoFicha::create([
            'nombre' => 'Datos de la persona (prueba)', 'uso' => 'persona', 'activo' => true,
            'schema' => ['campos' => [$this->campoConvivientes(['obligatorio' => false])]],
        ]);
        $this->actingAs($this->tsNorte);
        $servicioPersona = app(FichaPersonaService::class);

        $fichaPersona = $servicioPersona->registrar($this->ana, $persona, $this->tsNorte, ['convivientes' => ['seleccion' => ['e'], 'otro' => null]]);
        $this->assertSame('Opción E', $this->textoEnFicha($fichaPersona));
        $this->assertRechazado(fn () => $servicioPersona->registrar($this->ana, $persona, $this->tsNorte, ['convivientes' => ['a', 'b']]), 'datos.convivientes');

        $schema = $this->formularioSad->schema;
        $schema['campos'][] = $this->campoConvivientes(['orden' => 3]);
        $this->formularioSad->update(['schema' => $schema]);
        $solicitud = $this->solicitudSad();

        $this->servicio()->guardarDatos($solicitud, ['horas' => 10, 'convivientes' => ['seleccion' => ['a', 'b'], 'otro' => null]], $this->tsNorte);
        $fichaSolicitud = $solicitud->fresh()->ficha;
        $this->assertSame('Opción A, Opción B', $this->textoEnFicha($fichaSolicitud));
        $this->assertRechazado(
            fn () => $this->servicio()->guardarDatos($solicitud, ['horas' => 10, 'convivientes' => ['seleccion' => ['zz'], 'otro' => null]], $this->tsNorte),
            'datos.convivientes',
        );
    }

    /**
     * Campo de convivientes: 5 opciones de lista propia, «Otros», obligatorio, máximo 3.
     *
     * @param array<string, mixed> $cambios
     *
     * @return array<string, mixed>
     */
    private function campoConvivientes(array $cambios = []): array
    {
        return $cambios + [
            'id' => 'convivientes', 'tipo' => 'seleccion_multiple', 'etiqueta' => 'Con quién convive', 'obligatorio' => true, 'orden' => 1,
            'origen' => 'opciones', 'permite_otro' => true, 'min' => 1, 'max' => 3,
            'opciones' => array_map(fn (string $v) => ['valor' => $v, 'etiqueta' => 'Opción '.strtoupper($v)], ['a', 'b', 'c', 'd', 'e']),
        ];
    }

    /**
     * Datos de un bloque del Builder de Filament con 5 opciones y «Otros».
     *
     * @param array<string, string> $limites
     *
     * @return array<string, mixed>
     */
    private function datosBloque(array $limites): array
    {
        $opciones = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $v) {
            $opciones[(string) Str::uuid()] = ['valor' => $v, 'etiqueta' => 'Opción '.strtoupper($v)];
        }

        return [
            'etiqueta' => 'Con quién convive', 'descripcion' => null, 'obligatorio' => true, 'origen' => 'opciones',
            'opciones' => $opciones, 'permite_otro' => true, 'min' => $limites['min'] ?? null, 'max' => $limites['max'] ?? null,
        ];
    }

    /** @param array<string, mixed> $datos */
    private function registrar(array $datos, ?TipoFicha $tipo = null): Ficha
    {
        return app(ValoracionService::class)->registrar(
            ContextoActuacion::desdeHistoria($this->historiaAna, $this->tsNorte),
            $tipo ?? $this->fichaConvivencia,
            $datos,
        );
    }

    /** Texto que muestran la pantalla de la ficha y la tarjeta de la persona (`camposConValor`, con el snapshot). */
    private function textoEnFicha(Ficha $ficha, string $campoId = 'convivientes'): string
    {
        $campo = collect($ficha->camposConValor())->firstWhere('id', $campoId);
        $this->assertNotNull($campo);

        return $campo['texto'];
    }

    private function assertRechazado(callable $llamada, string $clave): void
    {
        try {
            $llamada();
            $this->fail('Se esperaba ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($clave, $e->errors());
        }
    }
}
