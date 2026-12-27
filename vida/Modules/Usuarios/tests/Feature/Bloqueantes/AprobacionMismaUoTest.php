<?php

namespace Modules\Usuarios\Tests\Feature\Bloqueantes;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Usuarios\Services\AsignacionRolesService;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * TF-BLQ-20 — La aprobación en la misma UO del régimen anterior (B9) ya no vale: aprueba una UO
 * orgánicamente superior (§2.8, DS-2026-12-27-01). La excepción multicentro, en `AprobacionMulticentroTest`.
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

    /** TF-BLQ-20 — [negativo] Ni la dirección del mismo centro ni la de otro, aunque administren usuarios. */
    #[Test]
    public function tf_blq_20_en_la_misma_uo_no_se_aprueba(): void
    {
        $coordinador = $this->usuario('coord.css.norte', 'intervencion', $this->uoCssNorte);
        $asignador = $this->usuario('adm.css.norte', 'adm_usuarios', $this->uoCssNorte);
        $this->directoraNorte->syncRoles(['supervision', 'adm_usuarios']);
        $this->directoraSur->syncRoles(['supervision', 'adm_usuarios']);
        $solicitud = app(AsignacionRolesService::class)->asignar($coordinador, Role::where('name', 'supervision')->firstOrFail(), $asignador);

        $this->assertSame('pendiente_aprobacion', $solicitud->estado);
        $this->assertFalse(Gate::forUser($this->directoraNorte)->allows('resolver', $solicitud), 'La dirección del mismo centro');
        $this->assertFalse(Gate::forUser($this->directoraSur)->allows('resolver', $solicitud), 'La de otro centro');
        $this->assertTrue(Gate::forUser($this->admin)->allows('resolver', $solicitud), 'Sin superior competente, el respaldo');
    }
}
