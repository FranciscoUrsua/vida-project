<?php

namespace Modules\Ciudadania\Tests\Concerns;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Services\AmbitoUsuario;
use Illuminate\Support\Carbon;
use Modules\Centro\Models\Centro;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Ciudadania\Database\Seeders\TipoRelacionSeeder;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\TutelaEntidadPublica;

/**
 * Personas de los tests de representación legal y de consentimientos
 * (docs/instrucciones-cli/2026-12-consentimientos-tests.md, «Datos»), sobre el escenario de tipo de
 * centro y con la fecha fijada el 15 dic 2026 a las 10:00.
 *
 * Todas tienen historia en el CIAM Puente de Vallecas salvo `$pedro`, `$javier` y `$tomas`.
 */
trait RepresentacionTestSetup
{
    use TipoCentroTestSetup;

    protected Ciudadano $ana;

    protected Ciudadano $pedro;

    protected Ciudadano $lucas;

    /** 15 años; cumple 16 el 2026-12-20. */
    protected Ciudadano $sara;

    protected Ciudadano $marta;

    protected Ciudadano $javier;

    protected Ciudadano $hugo;

    /** Adulta con curador representativo (`$tomas`), alcance `imagen` y `datos`. */
    protected Ciudadano $elena;

    protected Ciudadano $tomas;

    protected Ciudadano $sinFecha;

    protected Ciudadano $nina;

    /** 9 años, tutelado por la Comisión de Tutela del Menor. */
    protected Ciudadano $iker;

    protected function montarRepresentacion(): void
    {
        $this->montarTipoCentro();
        $this->seed(TipoRelacionSeeder::class);
        Carbon::setTestNow('2026-12-15 10:00:00');

        $this->ana = $this->personaConHistoria('Ana', '1986-03-10');
        $this->pedro = $this->persona('Pedro', '1984-07-02');
        $this->lucas = $this->personaConHistoria('Lucas', '2016-05-04');
        $this->sara = $this->personaConHistoria('Sara', '2010-12-20');
        $this->relacionar($this->lucas, $this->ana, 'padre');
        $this->relacionar($this->lucas, $this->pedro, 'padre');
        $this->relacionar($this->sara, $this->ana, 'padre');
        $this->relacionar($this->sara, $this->pedro, 'padre');

        $this->marta = $this->personaConHistoria('Marta', '1990-01-15');
        $this->javier = $this->persona('Javier', '1988-09-09');
        $this->hugo = $this->personaConHistoria('Hugo', '2018-02-11');
        $this->relacionar($this->hugo, $this->marta, 'padre');
        $this->relacionar($this->hugo, $this->javier, 'padre');

        $this->elena = $this->personaConHistoria('Elena', '1976-04-30');
        $this->tomas = $this->persona('Tomás', '1970-10-10');
        $this->relacionar($this->elena, $this->tomas, 'curador_representativo', ['alcance_representacion' => ['imagen', 'datos']]);

        $this->sinFecha = $this->personaConHistoria('Sinfecha', null);
        $this->nina = $this->personaConHistoria('Nina', '2014-08-08');

        $this->iker = $this->personaConHistoria('Iker', '2017-06-06');
        TutelaEntidadPublica::create(['ciudadano_id' => $this->iker->id, 'organo' => 'Comisión de Tutela del Menor', 'fecha_inicio' => '2025-01-10']);

        app(AmbitoUsuario::class)->olvidar();
    }

    protected function persona(string $nombre, ?string $nacimiento): Ciudadano
    {
        return Ciudadano::factory()->create([
            'nombre' => $nombre,
            'apellido1' => 'Prueba',
            'fecha_nacimiento' => $nacimiento,
            'colectivo_extra_protegido' => false,
        ]);
    }

    protected function personaConHistoria(string $nombre, ?string $nacimiento, ?Centro $centro = null): Ciudadano
    {
        $persona = $this->persona($nombre, $nacimiento);
        HistoriaSocial::create([
            'ciudadano_id' => $persona->id,
            'unidad_organizativa_id' => ($centro ?? $this->ciamVallecas)->unidad_organizativa_id,
            'estado' => 'abierta',
        ]);

        return $persona;
    }

    /**
     * Relación vigente desde 2024 con la fila del titular (el representado); el modelo crea la recíproca.
     *
     * @param array{alcance_representacion?: list<string>} $extra
     */
    protected function relacionar(Ciudadano $titular, Ciudadano $relacionado, string $tipo, array $extra = []): CiudadanoRelacion
    {
        return CiudadanoRelacion::create([
            'ciudadano_id' => $titular->id,
            'ciudadano_relacionado_id' => $relacionado->id,
            'tipo_relacion' => $tipo,
            'fecha_inicio' => '2024-01-01',
        ] + $extra);
    }
}
