<?php

namespace Modules\Encuestas\Tests\Concerns;

use App\Models\User;
use Illuminate\Support\Carbon;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\TipoActividad;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Prestaciones\Models\Prestacion;

/**
 * Datos de los tests de encuestas (apartado «Datos» de los tests), sobre el escenario de Tipo de
 * Centro: el tipo `ciam` con la opción activa y `css_general` sin ella. `$psicologa` del escenario
 * está adscrita también a Usera, por eso hay una `$psicologaVallecas` solo de Vallecas.
 */
trait EncuestasTestSetup
{
    use TipoCentroTestSetup;

    protected User $directoraVallecas;

    protected User $psicologaVallecas;

    protected User $auxVallecas;

    protected User $tramitadorVallecas;

    protected User $directoraUsera;

    protected User $tsNorte;

    protected Prestacion $prestacionAsesoria;

    protected Prestacion $prestacionCss;

    protected Actividad $tallerAutoestima;

    protected Actividad $tallerUsera;

    protected function montarEncuestas(): void
    {
        $this->montarTipoCentro();
        $this->tipoCiam->update(['usa_encuestas_satisfaccion' => true]);

        $this->directoraVallecas = $this->directora('directora.vallecas', $this->ciamVallecas);
        $this->psicologaVallecas = $this->usuario('psicologa.vallecas', 'intervencion', $this->uoCiamVallecas);
        $this->auxVallecas = $this->usuario('aux.vallecas', 'consulta_basica', $this->uoCiamVallecas);
        $this->tramitadorVallecas = $this->usuario('tramitador.vallecas', 'tramitacion', $this->uoCiamVallecas);
        $this->directoraUsera = $this->directora('directora.usera', $this->ciamUsera);
        $this->tsNorte = $this->usuario('ts.norte', 'intervencion', $this->uoCssNorte);

        $this->prestacionAsesoria = $this->p3;
        $this->prestacionCss = $this->p1;
        $this->tallerAutoestima = $this->taller('Taller de autoestima', $this->ciamVallecas);
        $this->tallerUsera = $this->taller('Taller de Usera', $this->ciamUsera);

        // Después del escenario, que fija su propia fecha
        Carbon::setTestNow('2026-12-15 10:42');
    }

    /**
     * Las 8 preguntas de la versión 1 marcadas: hay que marcarlas todas (DS-2026-12-11-01).
     *
     * @param array<string, int|string> $cambios
     *
     * @return array<string, int|string>
     */
    protected function respuestasCompletas(array $cambios = []): array
    {
        return [...[
            'global' => 8, 'trato' => 10, 'claridad' => 7, 'escucha' => 9,
            'utilidad' => 6, 'instalaciones' => 5, 'espera' => 4, 'recomienda' => 'si',
        ], ...$cambios];
    }

    protected function taller(string $nombre, Centro $centro): Actividad
    {
        return Actividad::create([
            'centro_id' => $centro->id,
            'tipo_actividad_id' => TipoActividad::firstOrCreate(['nombre' => 'Taller'], ['activo' => true])->id,
            'nombre' => $nombre,
            'modo_acceso' => 'libre',
            'requiere_inscripcion_centro' => false,
            'activa' => true,
            'fecha_alta' => '2026-01-01',
        ]);
    }
}
