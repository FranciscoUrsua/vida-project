<?php

namespace Modules\Usuarios\Tests\Feature\Bloqueantes;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Usuarios\Models\UsuarioRol;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * TF-BLQ-20 — La supervisión de la misma UO aprueba roles (B9 de los bloqueantes de la 1.0): la
 * dirección de un centro aprueba el rol del coordinador de su centro. Sin cambios de código: el
 * ámbito (`uoSubtreeIds()`) ya incluye la propia UO; el test lo deja fijado.
 */
class AprobacionMismaUoTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
    }

    /** TF-BLQ-20 — La dirección aprueba al coordinador de su centro; la de otro centro, no. [negativo] */
    #[Test]
    public function tf_blq_20_aprobacion_en_la_misma_uo(): void
    {
        $coordinador = $this->usuario('coord.css.norte', 'intervencion', $this->uoCssNorte);
        $solicitud = UsuarioRol::create([
            'usuario_id' => $coordinador->id,
            'rol_id' => Role::findByName('supervision')->id,
            'fecha_inicio' => today(),
            'asignado_por' => $this->admin->id,
            'estado' => 'pendiente_aprobacion',
        ]);

        $this->assertTrue(Gate::forUser($this->directoraNorte)->allows('resolver', $solicitud), 'La dirección del mismo centro aprueba');
        $this->assertFalse(Gate::forUser($this->directoraSur)->allows('resolver', $solicitud), 'La de otro centro, no');
    }
}
