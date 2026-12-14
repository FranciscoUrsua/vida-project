<?php

namespace Modules\Intervencion\Tests\Feature\Livewire;

use Modules\Escalas\Models\PaseEscala;
use Modules\Escalas\Support\ResultadoEscala;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-PFE-40 — Las vistas de instrumentos pintan lo que les da `ResultadoEscala`, sin calcular ni
 * modificar nada (correcciones 11-14, tarea 10).
 */
class InstrumentosVistasTest extends TestCase
{
    /** TF-PFE-40 — La valoración larga se resume y la corta no; el parcial no calcula ni muta el resultado. [negativo] */
    #[Test]
    public function tf_pfe_40_valoracion_resumida_y_vistas_sin_logica(): void
    {
        $larga = str_repeat('Valoración extensa del pase. ', 10);
        $corta = 'Valoración breve.';
        $this->assertGreaterThan(ResultadoEscala::LIMITE_RESUMEN, mb_strlen($larga));

        $deLarga = ResultadoEscala::dePase($this->pase($larga));
        $deCorta = ResultadoEscala::dePase($this->pase($corta));
        $this->assertNotNull($deLarga['valoracion_resumen']);
        $this->assertNull($deCorta['valoracion_resumen']);
        $this->assertSame($larga, $deLarga['valoracion'], 'El resultado conserva la valoración entera.');

        $resumida = view('intervencion::partials.resultado-escala', ['resultado' => $deLarga, 'resumirValoracion' => true])->render();
        $this->assertStringContainsString('Ver más', $resumida);
        $this->assertSame(1, substr_count($resumida, 'Valoración profesional'), 'La valoración sale una vez, resumida.');

        $entera = view('intervencion::partials.resultado-escala', ['resultado' => $deLarga])->render();
        $this->assertStringNotContainsString('Ver más', $entera, 'Sin resumirValoracion, entera, como en el pase y el modal.');

        $breve = view('intervencion::partials.resultado-escala', ['resultado' => $deCorta, 'resumirValoracion' => true])->render();
        $this->assertStringNotContainsString('Ver más', $breve);
        $this->assertStringContainsString($corta, $breve);

        $vistas = ['partials/resultado-escala.blade.php', 'livewire/plan/instrumentos.blade.php', 'livewire/herramientas/entrevista.blade.php'];
        foreach ($vistas as $vista) {
            $fuente = (string) file_get_contents(base_path('Modules/Intervencion/resources/views/'.$vista));
            $this->assertStringNotContainsString('@php', $fuente, $vista.' no calcula en un @php.');
            $this->assertStringNotContainsString("['valoracion'] = null", $fuente, $vista.' no vacía la valoración.');
            $this->assertStringNotContainsString('ResultadoEscala::', $fuente, $vista.' recibe el resultado hecho.');
        }
    }

    /** TF-PFE-40 — El texto de cada sección, con y sin máximo y porcentaje. */
    #[Test]
    public function tf_pfe_40_texto_de_la_seccion(): void
    {
        $this->assertSame('Movilidad · 11/20 · 55 %', ResultadoEscala::textoSeccion('Movilidad', 11, 20, 55));
        $this->assertSame('Movilidad · 11/20', ResultadoEscala::textoSeccion('Movilidad', 11, 20, null));
        $this->assertSame('Movilidad · 11', ResultadoEscala::textoSeccion('Movilidad', 11, null, null));

        $resultado = ResultadoEscala::dePase($this->pase(null, ['s1' => 7]));
        $this->assertSame('s1 · 7', $resultado['secciones'][0]['texto'], 'Un pase sin interpretación por sección: solo la puntuación.');
    }

    /** @param array<string, int> $puntuaciones */
    private function pase(?string $valoracion, array $puntuaciones = []): PaseEscala
    {
        $pase = new PaseEscala(['score_total' => 7, 'scores_seccion' => $puntuaciones, 'valoracion_profesional' => $valoracion]);
        $pase->setRelation('tipoEscala', null);

        return $pase;
    }
}
