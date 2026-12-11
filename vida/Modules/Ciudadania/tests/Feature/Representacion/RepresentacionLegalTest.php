<?php

namespace Modules\Ciudadania\Tests\Feature\Representacion;

use App\Models\Ciudadano;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Ciudadania\Enums\AmbitoRepresentacion;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\TutelaEntidadPublica;
use Modules\Ciudadania\Services\CabeceraPersona;
use Modules\Ciudadania\Services\RepresentacionLegal;
use Modules\Ciudadania\Services\TutelaEntidadPublicaService;
use Modules\Ciudadania\Tests\Concerns\RepresentacionTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Representación legal (TF-CON-01 a 04): titulares de la patria potestad, alcance de las medidas
 * de apoyo, guarda de hecho y representante voluntario, y tutela de entidad pública.
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class RepresentacionLegalTest extends TestCase
{
    use RefreshDatabase;
    use RepresentacionTestSetup;

    private RepresentacionLegal $representacion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarRepresentacion();
        $this->representacion = app(RepresentacionLegal::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** TF-CON-01 — Titulares de la patria potestad; la limitada no cuenta ni sale en la cabecera. [negativo] */
    #[Test]
    public function tf_con_01_titulares_de_la_patria_potestad(): void
    {
        $this->assertEqualsCanonicalizing([$this->ana->id, $this->pedro->id], $this->idsTitulares($this->lucas));

        $this->relacionDe($this->lucas, $this->pedro)->update(['patria_potestad_limitada' => true, 'motivo_limitacion' => 'Privación por sentencia']);

        $this->assertSame([$this->ana->id], $this->idsTitulares($this->lucas));

        $usuario = $this->usuario('ts.vallecas', 'intervencion', $this->uoCiamVallecas);
        $representantes = app(CabeceraPersona::class)->para($this->lucas, $usuario)->representantes;
        $this->assertCount(1, $representantes);
        $this->assertStringNotContainsString('Pedro', serialize($representantes));
    }

    /** TF-CON-02 — Alcance de la curatela; sin alcance, no se sabe (null). */
    #[Test]
    public function tf_con_02_alcance_de_la_curatela(): void
    {
        $hoy = Carbon::today();

        $this->assertSame([$this->tomas->id], $this->representacion->representantesPara($this->elena, AmbitoRepresentacion::Imagen, $hoy)->pluck('ciudadano_relacionado_id')->all());
        $this->assertTrue($this->representacion->representantesPara($this->elena, AmbitoRepresentacion::AtencionPsicologica, $hoy)->isEmpty());
        $this->assertTrue($this->representacion->tieneMedidaRepresentativa($this->elena, AmbitoRepresentacion::Imagen, $hoy));
        $this->assertFalse($this->representacion->tieneMedidaRepresentativa($this->ana, AmbitoRepresentacion::Imagen, $hoy));

        $sinAlcance = $this->personaConHistoria('Rosa', '1960-01-01');
        $this->relacionar($sinAlcance, $this->persona('Curador', '1955-01-01'), 'curador_representativo');

        $this->assertNull($this->representacion->tieneMedidaRepresentativa($sinAlcance, AmbitoRepresentacion::Imagen, $hoy));
        $this->assertTrue($this->representacion->representantesPara($sinAlcance, AmbitoRepresentacion::Imagen, $hoy)->isEmpty());
    }

    /** TF-CON-03 — Guardador de hecho sin alcance y representante voluntario no representan. [negativo] */
    #[Test]
    public function tf_con_03_guarda_de_hecho_y_representante_voluntario(): void
    {
        $persona = $this->personaConHistoria('Julia', '1950-02-02');
        $this->relacionar($persona, $this->persona('Guardador', '1975-01-01'), 'guardador_hecho');
        $this->relacionar($persona, $this->persona('Voluntario', '1975-01-01'), 'representante');

        foreach (AmbitoRepresentacion::cases() as $ambito) {
            $this->assertTrue($this->representacion->representantesPara($persona, $ambito, Carbon::today())->isEmpty(), $ambito->value);
            $this->assertFalse($this->representacion->tieneMedidaRepresentativa($persona, $ambito, Carbon::today()), $ambito->value);
        }

        // Con alcance, la guarda de hecho sí representa en ese ámbito
        CiudadanoRelacion::where('ciudadano_id', $persona->id)->where('tipo_relacion', 'guardador_hecho')->firstOrFail()
            ->update(['alcance_representacion' => ['actividades']]);
        $this->assertCount(1, $this->representacion->representantesPara($persona, AmbitoRepresentacion::Actividades, Carbon::today()));
    }

    /** TF-CON-04 — Tutela de entidad pública: vigente, una sola y sin efecto desde su fecha de fin. */
    #[Test]
    public function tf_con_04_tutela_de_entidad_publica(): void
    {
        $tutela = $this->representacion->tutelaEntidadPublica($this->iker, Carbon::today());
        $this->assertNotNull($tutela);
        $this->assertSame('Comisión de Tutela del Menor', $tutela->organo);

        try {
            DB::transaction(fn () => TutelaEntidadPublica::create(['ciudadano_id' => $this->iker->id, 'organo' => 'Otra', 'fecha_inicio' => '2026-01-01']));
            $this->fail('El índice tenía que impedir una segunda tutela vigente.');
        } catch (QueryException) {
            $this->assertSame(1, TutelaEntidadPublica::where('ciudadano_id', $this->iker->id)->count());
        }

        try {
            app(TutelaEntidadPublicaService::class)->registrar($this->iker, 'Otra', Carbon::parse('2026-01-01'), null, null);
            $this->fail('El servicio tenía que rechazar una segunda tutela vigente.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('ya tiene una tutela', $e->getMessage());
        }

        app(TutelaEntidadPublicaService::class)->cerrar($tutela, Carbon::parse('2026-12-20'));

        $this->assertNotNull($this->representacion->tutelaEntidadPublica($this->iker, Carbon::parse('2026-12-19')));
        $this->assertNull($this->representacion->tutelaEntidadPublica($this->iker, Carbon::parse('2026-12-20')));
    }

    /** @return list<int> */
    private function idsTitulares(Ciudadano $persona): array
    {
        return $this->representacion->titularesPatriaPotestad($persona, Carbon::today())->pluck('ciudadano_relacionado_id')->all();
    }

    private function relacionDe(Ciudadano $titular, Ciudadano $relacionado): CiudadanoRelacion
    {
        return CiudadanoRelacion::where('ciudadano_id', $titular->id)->where('ciudadano_relacionado_id', $relacionado->id)->firstOrFail();
    }
}
