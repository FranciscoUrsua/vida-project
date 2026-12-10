<?php

namespace Modules\Encuestas\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Encuestas\Database\Seeders\EncuestaVersionInicialSeeder;
use Modules\Encuestas\Enums\EstadoVersion;
use Modules\Encuestas\Enums\TipoPregunta;
use Modules\Encuestas\Models\EncuestaPregunta;
use Modules\Encuestas\Models\EncuestaVersion;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Encuestas de satisfacción, grupo B (versiones).
 *
 * @see docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md grupo B (TF-ENC, aquí TF-ESA: DS-2026-12-10-01)
 */
class VersionesTest extends TestCase
{
    use RefreshDatabase;

    /** TF-ESA-04 — La versión 1 está publicada con las 8 preguntas de §3.2; el seeder no duplica nada. */
    #[Test]
    public function tf_esa_04_seeder_de_la_version_1(): void
    {
        $this->seed(EncuestaVersionInicialSeeder::class);
        $this->seed(EncuestaVersionInicialSeeder::class);

        $version = EncuestaVersion::sole();
        $this->assertSame(1, $version->numero);
        $this->assertSame(EstadoVersion::Publicada, $version->estado);
        $this->assertNotNull($version->publicada_en);
        $this->assertTrue(EncuestaVersion::vigente()->sole()->is($version));

        $esperadas = [
            ['global', TipoPregunta::Escala010, 'En general, ¿cómo de satisfecho o satisfecha está con la atención que ha recibido en este centro?'],
            ['trato', TipoPregunta::Escala010, '¿Cómo valora el trato que le han dado los profesionales?'],
            ['claridad', TipoPregunta::Escala010, '¿Le han explicado las cosas de forma clara y fácil de entender?'],
            ['escucha', TipoPregunta::Escala010, '¿Siente que le han escuchado y han tenido en cuenta su opinión?'],
            ['utilidad', TipoPregunta::Escala010, '¿La atención recibida le ha ayudado a mejorar su situación?'],
            ['instalaciones', TipoPregunta::Escala010, '¿Cómo valora las instalaciones del centro (comodidad, limpieza, accesibilidad)?'],
            ['espera', TipoPregunta::Escala010, '¿Cómo valora el tiempo que ha tenido que esperar para ser atendido o atendida?'],
            ['recomienda', TipoPregunta::OpcionUnica, '¿Recomendaría este centro a otra persona que lo necesite?'],
        ];
        $preguntas = $version->preguntas()->get();
        $this->assertCount(8, $preguntas);
        $this->assertSame(8, EncuestaPregunta::count());
        foreach ($esperadas as $i => [$codigo, $tipo, $texto]) {
            $this->assertSame($codigo, $preguntas[$i]->codigo);
            $this->assertSame($tipo, $preguntas[$i]->tipo);
            $this->assertSame($texto, $preguntas[$i]->texto);
            if ($tipo === TipoPregunta::Escala010) {
                $this->assertNull($preguntas[$i]->opciones);
            }
        }

        $this->assertSame([
            ['valor' => 'si', 'etiqueta' => 'Sí'],
            ['valor' => 'no', 'etiqueta' => 'No'],
            ['valor' => 'no_lo_se', 'etiqueta' => 'No lo sé'],
        ], $preguntas[7]->opciones);
    }
}
