<?php

namespace Modules\Centro\Tests\Feature\Cierre;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Agenda\Enums\EstadoCuadrante;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\LineaCuadrante;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\TipoSlot;
use Modules\Agenda\Services\SlotMaterializadorService;
use Modules\Centro\Models\CierreCalendario;
use Modules\Centro\Services\TipoCentro\CierreCalendarioService;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cierre de la 1.0, fase 1, paso 3: anular un cierre con el cuadrante publicado repone los huecos de
 * esos días, sin duplicar ni tocar lo existente (TF-CIE-08).
 */
class AnularCierreHuecosTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    private const MANANA = '2026-11-03';

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();

        $this->configurarRejillaCitas($this->cssNorte, TipoSlot::create([
            'nombre' => 'Entrevista', 'duracion_minutos' => 30, 'porcentaje_urgencias' => 0, 'activo' => true,
        ]), 30, 0);
        HorarioCentro::create([
            'centro_id' => $this->cssNorte->id, 'nombre' => 'Horario del tipo', 'hereda_horario_tipo' => true,
            'buffer_inicio_minutos' => 0, 'buffer_fin_minutos' => 0, 'vigente_desde' => '2026-01-01', 'activo' => true,
        ]);
    }

    /** TF-CIE-08 — Con el cuadrante publicado, anular el cierre de mañana deja huecos ese día; anularlo dos veces no duplica. [negativo] */
    #[Test]
    public function tf_cie_08_anular_cierre_repone_huecos(): void
    {
        $cierre = app(CierreCalendarioService::class)->crear($this->cssNorte, [
            'fecha_desde' => self::MANANA, 'fecha_hasta' => self::MANANA, 'tipo' => 'cierre', 'motivo' => 'Formación del equipo',
        ], $this->directoraNorte)['cierre'];

        // Cuadrante publicado con el día cerrado: ese día no tiene huecos
        $cuadrante = CuadranteMes::create([
            'centro_id' => $this->cssNorte->id, 'anyo' => 2026, 'mes' => 11, 'estado' => EstadoCuadrante::Publicado->value,
            'generado_con_ia' => false, 'generado_automaticamente' => false, 'publicado_en' => now(),
        ]);
        foreach (['2026-11-03', '2026-11-04'] as $dia) {
            LineaCuadrante::create([
                'cuadrante_mes_id' => $cuadrante->id, 'usuario_id' => $this->directoraNorte->id, 'centro_id' => $this->cssNorte->id,
                'fecha' => $dia, 'franjas' => [['tipo' => 'atencion', 'inicio' => '09:00', 'fin' => '11:00']], 'anulada' => false,
            ]);
        }
        app(SlotMaterializadorService::class)->materializar($cuadrante);
        $this->assertSame(0, $this->huecos(self::MANANA));
        $this->assertSame(4, $this->huecos('2026-11-04'));

        app(CierreCalendarioService::class)->anular($cierre, $this->directoraNorte);

        $this->assertSame(4, $this->huecos(self::MANANA));
        $this->assertSame(4, $this->huecos('2026-11-04'), 'Los días que no eran del cierre no cambian.');

        // [negativo] Reponer otra vez (otro cierre del mismo día anulado después) no duplica
        $otro = CierreCalendario::create([
            'titular_type' => $this->cssNorte->getMorphClass(), 'titular_id' => $this->cssNorte->id, 'fecha_desde' => self::MANANA,
            'fecha_hasta' => self::MANANA, 'tipo' => 'cierre', 'motivo' => 'Segundo cierre', 'creado_por_id' => $this->directoraNorte->id,
        ]);
        app(CierreCalendarioService::class)->anular($otro, $this->directoraNorte);
        $this->assertSame(4, $this->huecos(self::MANANA));
    }

    private function huecos(string $dia): int
    {
        return Slot::where('centro_id', $this->cssNorte->id)->whereDate('fecha', $dia)->count();
    }
}
