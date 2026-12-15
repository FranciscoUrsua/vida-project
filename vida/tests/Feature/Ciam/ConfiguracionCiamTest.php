<?php

namespace Tests\Feature\Ciam;

use App\Models\UnidadOrganizativa;
use App\Services\Municipios\Carga\CargadorPaquete;
use App\Services\Municipios\PaqueteMunicipal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Database\Factories\TipoCentroFactory;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\TipoCentro;
use Modules\Escalas\Models\TipoEscala;
use Modules\Intervencion\Enums\ContenidoEscalasDocumento;
use Modules\Intervencion\Enums\ContenidoValoracionesDocumento;
use Modules\Intervencion\Enums\PeriodicidadSeguimiento;
use Modules\Intervencion\Models\ObjetivoCatalogo;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Prestaciones\Enums\ViaAcceso;
use Modules\Prestaciones\Models\Prestacion;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

/**
 * Configuración del CIAM (docs/instrucciones-cli/2026-12-configuracion-ciam-demo.md, pasos 1 a 4),
 * ahora el servicio `ciam` del paquete de Madrid (separación del municipio, tarea 2.9): lo que crea
 * y que una segunda carga no crea ni pisa nada. Que también se carga en producción, TF-MUN-25.
 */
class ConfiguracionCiamTest extends TestCase
{
    use RefreshDatabase;

    private TipoCentro $tipoCiam;

    private Centro $ciam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tipoCiam = TipoCentro::where('codigo', 'ciam')->first()
            ?? TipoCentroFactory::new()->create(['codigo' => 'ciam', 'nombre' => 'Centro Integral de Atención a la Mujer (CIAM)', 'siglas' => 'CIAM']);
        $uo = UnidadOrganizativa::create(['nombre' => 'UO CIAM Puente de Vallecas', 'tipo' => 'centro', 'parent_id' => null, 'activa' => true]);
        $this->ciam = Centro::create([
            'tipo_centro_id' => $this->tipoCiam->id,
            'nombre' => 'CIAM Puente de Vallecas',
            'tipo_gestion' => 'municipal_directo',
            'unidad_organizativa_id' => $uo->id,
            'activo' => true,
            'fecha_alta' => '2020-01-01',
        ]);
    }

    /** Paso 1: las once prestaciones, ofrecidas por el tipo CIAM; ATEMPRO por expediente externo y la tramita la UO del CIAM. */
    #[Test]
    public function prestaciones_del_ciam(): void
    {
        $this->cargarServicios();

        $codigos = self::codigos('prestaciones.yaml', 'prestaciones', 'codigo');
        $this->assertCount(11, $codigos);
        $ofrecidas = $this->tipoCiam->prestaciones()->pluck('codigo')->all();
        foreach ($codigos as $codigo) {
            $this->assertContains($codigo, $ofrecidas);
        }

        $atempro = Prestacion::where('codigo', 'atempro')->firstOrFail();
        $this->assertSame(ViaAcceso::ExpedienteExterno, $atempro->via_acceso);
        $this->assertSame('uo', $atempro->unidad_tramitadora_tipo);
        $this->assertSame($this->ciam->unidad_organizativa_id, $atempro->unidad_tramitadora_id);

        $this->assertSame(ViaAcceso::Directa, Prestacion::where('codigo', 'derivacion_savg_24h')->value('via_acceso'));
    }

    /** Paso 2: E-EIIM activa (6 ejes, 28 ítems, solo por eje en porcentaje) y CMGB inactiva (9 módulos, el E en puntos). */
    #[Test]
    public function escalas(): void
    {
        $this->cargarServicios();

        $eeiim = TipoEscala::where('codigo', 'e_eiim')->firstOrFail();
        $this->assertTrue($eeiim->activa);
        $secciones = $eeiim->schema['secciones'];
        $this->assertCount(6, $secciones);
        $this->assertSame(28, array_sum(array_map(fn ($s) => count($s['items']), $secciones)));
        $this->assertSame('Manejo de manera adecuada mi economía', $secciones[5]['items'][3]['texto']);
        $this->assertSame([], $eeiim->rangos_interpretacion['rangos']);
        $this->assertSame('porcentaje', $eeiim->rangos_interpretacion['por_seccion']['eje_c']['modo']);
        // Eje C, máximo 30: 12 es el 40 % (bajo), 13 el 43 % (medio)
        $this->assertSame('bajo', $eeiim->interpretarSecciones(['eje_c' => 12])['eje_c']['codigo'] ?? null);
        $this->assertSame('medio', $eeiim->interpretarSecciones(['eje_c' => 13])['eje_c']['codigo'] ?? null);

        $cmgb = TipoEscala::where('codigo', 'cmgb_interseccional')->firstOrFail();
        $this->assertFalse($cmgb->activa);
        $this->assertCount(9, $cmgb->schema['secciones']);
        $this->assertSame(66, array_sum(array_map(fn ($s) => count($s['items']), $cmgb->schema['secciones'])));
        $this->assertSame('absoluto', $cmgb->rangos_interpretacion['por_seccion']['modulo_e']['modo']);
        $this->assertSame('porcentaje', $cmgb->rangos_interpretacion['por_seccion']['modulo_g']['modo']);
    }

    /** Paso 3: fichas de valoración ofrecidas por el CIAM, de unos 25 campos como mucho, y la de vivienda reutilizada. */
    #[Test]
    public function fichas(): void
    {
        $vivienda = TipoFicha::create(['nombre' => 'Situación de vivienda', 'uso' => 'valoracion', 'activo' => true,
            'schema' => ['campos' => [['id' => 'regimen', 'tipo' => 'texto', 'etiqueta' => 'Régimen', 'obligatorio' => false, 'orden' => 1]]]]);

        $this->cargarServicios();

        $codigos = self::codigos('fichas.yaml', 'fichas', 'codigo');
        $fichas = TipoFicha::whereIn('codigo', $codigos)->get()->keyBy('codigo');
        $this->assertCount(count($codigos), $fichas);
        $ofrecidas = $this->tipoCiam->tiposFicha()->allRelatedIds();
        $this->assertContains($vivienda->id, $ofrecidas);
        foreach ($fichas as $codigo => $ficha) {
            $this->assertContains($ficha->id, $ofrecidas, $codigo);
            $this->assertSame('valoracion', $ficha->uso);
            $this->assertLessThanOrEqual(28, count($ficha->schema['campos']), $codigo);
            $this->assertLessThanOrEqual(1, self::campos($ficha->schema['campos'])->where('obligatorio', true)->count(), $codigo);
        }

        $interseccionalidad = $fichas['interseccionalidad']->schema['campos'];
        $this->assertCount(6, $interseccionalidad);
        foreach ($interseccionalidad as $campo) {
            $this->assertContains('Prefiere no contestar', $campo['opciones']);
        }
        $this->assertSame('seleccion_multiple', self::campos($fichas['vg_historia_relacion_violencia']->schema['campos'])->firstWhere('id', 'tipologia')['tipo']);
    }

    /** Minimización (paso 3.2): sin datos identificativos del agresor, sin denuncias contra la usuaria, salud social en un campo. [negativo] */
    #[Test]
    public function fichas_minimizadas(): void
    {
        $this->cargarServicios();

        $todos = TipoFicha::whereIn('codigo', self::codigos('fichas.yaml', 'fichas', 'codigo'))->get()
            ->flatMap(fn (TipoFicha $f) => self::campos($f->schema['campos'])->map(fn ($c) => mb_strtolower($c['id'].' '.$c['etiqueta'])));
        foreach (['denunciada', 'condenada', 'nombre del agresor', 'documento del agresor', 'parte de lesiones', 'ámbitos problemáticos'] as $prohibido) {
            $this->assertEmpty($todos->filter(fn ($t) => str_contains($t, $prohibido)), $prohibido);
        }

        $social = TipoFicha::whereIn('codigo', self::codigos('fichas.yaml', 'fichas', 'codigo', ['grupo' => 'social']))->get()
            ->flatMap(fn (TipoFicha $f) => self::campos($f->schema['campos'])->pluck('id'));
        $this->assertSame(['salud_relevante', 'salud_relevante_detalle'], $social->filter(fn ($id) => str_contains($id, 'salud'))->values()->all());
        $this->assertEmpty($social->filter(fn ($id) => str_contains($id, 'toxic') || str_contains($id, 'farmacolog')));
        $this->assertSame(['Sin denuncia', 'Denuncia interpuesta', 'Procedimiento en curso', 'Orden de protección vigente', 'Sentencia firme'],
            self::campos(TipoFicha::where('codigo', 'vg_juridica_penal')->firstOrFail()->schema['campos'])->firstWhere('id', 'estado_procedimiento')['opciones']);
    }

    /** Paso 4: el `pia` se renombra y configura; los ocho tipos, ofrecidos por el CIAM, con sus objetivos e instrumentos. */
    #[Test]
    public function tipos_de_plan(): void
    {
        $pia = TipoPlan::create(['slug' => 'pia', 'nombre' => 'PIA', 'ambito' => 'especializado', 'admite_entrada_directa' => true, 'activo' => true]);

        $this->cargarServicios();

        $pia->refresh();
        $this->assertSame('PIA · Área social', $pia->nombre);
        $this->assertSame('Plan individual de atención — Área social', $pia->titulo_documento);
        $this->assertSame('Valoración y diagnóstico', $pia->rotulo_diagnostico);
        $this->assertSame(PeriodicidadSeguimiento::Semestral, $pia->periodicidad_defecto);

        $tipos = TipoPlan::whereIn('slug', self::codigos('tipos_plan.yaml', 'tipos_plan', 'slug'))->get()->keyBy('slug');
        $this->assertCount(8, $tipos);
        $ofrecidos = $this->tipoCiam->tiposPlan()->allRelatedIds();
        foreach ($tipos as $slug => $tipo) {
            $this->assertContains($tipo->id, $ofrecidos, $slug);
            $this->assertSame('especializado', $tipo->ambito);
            $this->assertTrue($tipo->admite_entrada_directa, $slug);
            $this->assertSame(ContenidoValoracionesDocumento::Referencia, $tipo->valoraciones_en_documento);
            $this->assertSame(0, $tipo->objetivosCatalogo()->where('nivel', 'especifico')->count());
        }
        $this->assertSame(PeriodicidadSeguimiento::Trimestral, $tipos['pia_malestares']->periodicidad_defecto);
        $this->assertSame(ContenidoEscalasDocumento::Resultado, $tipos['pia_psicologica']->escalas_en_documento);

        $this->assertSame(8, $pia->objetivosCatalogo()->count());
        $psicologica = $tipos['pia_psicologica']->objetivosCatalogo()->orderBy('orden')->with('indicador')->get();
        $this->assertCount(27, $psicologica);
        // Sin el número del bloque del documento fuente: el documento del plan numera solo (datos demo CIAM, 3.3)
        $this->assertSame('Restablecer la seguridad psicológica — Reducir la sensación de amenaza constante', $psicologica->first()->texto);
        $this->assertSame(0, ObjetivoCatalogo::whereIn('tipo_plan_id', $tipos->pluck('id'))->where('texto', '~', '^[0-9]+\\. ')->count());
        $this->assertSame('Reducir la sensación de amenaza constante', $psicologica->first()->indicador->descripcion);
        $this->assertSame('conseguido_proceso_no', $psicologica->first()->indicador->tipo_valoracion);
        // Sin los objetivos de maternidad en el PIA de familiares (10 propios + 8 bloques × 3)
        $familiares = $tipos['pia_familiares']->objetivosCatalogo()->pluck('texto');
        $this->assertCount(34, $familiares);
        $this->assertEmpty($familiares->filter(fn ($t) => str_contains($t, 'maternidad') || str_contains($t, 'materna')));
        $this->assertSame(5, $tipos['plan_seguridad']->objetivosCatalogo()->count());

        $this->assertSame(['vg_psi_estado_emocional', 'vg_psi_historia_personal', 'vg_psi_maternidad', 'interseccionalidad'],
            $tipos['pia_psicologica']->fichasRecomendadas()->pluck('codigo')->all());
        $this->assertSame(['e_eiim'], $tipos['pia_psicologica']->escalasRecomendadas()->pluck('codigo')->all());
        // La CMGB está inactiva: aún no se recomienda
        $this->assertSame(['e_eiim'], $tipos['pia_malestares']->escalasRecomendadas()->pluck('codigo')->all());
    }

    /** El `pia` renombrado después en Filament ya no se toca, y sin él se crea. [negativo] */
    #[Test]
    public function pia_editado_no_se_toca(): void
    {
        $this->cargarServicios();
        $pia = TipoPlan::where('slug', 'pia')->firstOrFail();
        $this->assertSame('PIA · Área social', $pia->nombre);

        $pia->update(['nombre' => 'PIA social', 'periodicidad_defecto' => PeriodicidadSeguimiento::Anual]);
        $this->cargarServicios();

        $pia->refresh();
        $this->assertSame('PIA social', $pia->nombre);
        $this->assertSame(PeriodicidadSeguimiento::Anual, $pia->periodicidad_defecto);
        $this->assertSame(8, $pia->objetivosCatalogo()->count());
    }

    /** Una segunda vez no crea nada ni pisa lo editado en Filament. [negativo] */
    #[Test]
    public function idempotente_y_no_pisa_lo_editado(): void
    {
        $this->cargarServicios();
        Prestacion::where('codigo', 'intervencion_grupal')->update(['nombre' => 'Talleres y grupos']);
        TipoEscala::where('codigo', 'cmgb_interseccional')->update(['activa' => true]);
        $antes = Prestacion::withTrashed()->count();

        $this->cargarServicios();

        $this->assertSame($antes, Prestacion::withTrashed()->count());
        $this->assertSame('Talleres y grupos', Prestacion::where('codigo', 'intervencion_grupal')->value('nombre'));
        $this->assertSame(2, TipoEscala::whereIn('codigo', ['e_eiim', 'cmgb_interseccional'])->count());
        $this->assertTrue(TipoEscala::where('codigo', 'cmgb_interseccional')->value('activa'));
        $this->assertSame(count(self::codigos('fichas.yaml', 'fichas', 'codigo')), TipoFicha::whereIn('codigo', self::codigos('fichas.yaml', 'fichas', 'codigo'))->count());
    }

    /** Sin el tipo de centro CIAM no configura nada. [negativo] */
    #[Test]
    public function sin_tipo_ciam_no_hace_nada(): void
    {
        // El código no se cambia por el modelo (RN-02): se simula un entorno sin el tipo CIAM
        DB::table('tipos_centro')->where('id', $this->tipoCiam->id)->update(['codigo' => 'otro']);

        $this->cargarServicios();

        $this->assertSame(0, Prestacion::whereIn('codigo', self::codigos('prestaciones.yaml', 'prestaciones', 'codigo'))->count());
    }

    /**
     * @return Collection<int, mixed>
     */
    private static function campos(mixed $campos): Collection
    {
        return collect(is_array($campos) ? array_values($campos) : []);
    }

    private function cargarServicios(): void
    {
        app(CargadorPaquete::class)->cargar(PaqueteMunicipal::porSlug('madrid'), ['servicios']);
    }

    /**
     * Códigos del servicio `ciam` del paquete, en su orden.
     *
     * @param array<string, string> $donde
     *
     * @return list<string>
     */
    private static function codigos(string $fichero, string $lista, string $clave, array $donde = []): array
    {
        /** @var list<array<string, mixed>> $datos */
        $datos = Yaml::parseFile(database_path('municipios/madrid/servicios/ciam/'.$fichero))[$lista];
        $filas = collect($datos);
        foreach ($donde as $campo => $valor) {
            $filas = $filas->where($campo, $valor);
        }

        return $filas->pluck($clave)->values()->all();
    }
}
