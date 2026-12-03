<?php

namespace Modules\Documentos\Tests\Feature\Bloqueantes;

use App\Filament\Resources\DocumentoResource;
use App\Filament\Resources\InformeResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Documentos e informes del backoffice cerrados a la supervisión sola (B4 de los bloqueantes de
 * la 1.0, como la ficha desde R2): la supervisión con `intervencion` y `adm_sistema` siguen entrando.
 *
 * @see docs/instrucciones-cli/2026-12-bloqueantes-1-0.md (fase 2, TF-BLQ-14)
 */
class DocumentosBackofficeTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
    }

    /** TF-BLQ-14 — La supervisión sola no lista documentos ni informes en el backoffice; con `intervencion`, sí. [negativo] */
    #[Test]
    public function tf_blq_14_documentos_del_backoffice_cerrados_a_la_supervision_sola(): void
    {
        $this->assertSinAcceso($this->supNorte);

        $directora = $this->directoraNorte;
        $directora->assignRole('intervencion');

        foreach (['supervisión con intervención' => $directora, 'adm_sistema' => $this->admin] as $caso => $usuario) {
            // AuthenticateSession cierra la sesión si cambia el usuario dentro del mismo test
            $this->flushSession();
            $this->actingAs($usuario);
            $this->assertTrue(DocumentoResource::canViewAny(), "{$caso}: documentos");
            $this->assertTrue(InformeResource::canViewAny(), "{$caso}: informes");
            $this->get(route('filament.admin.resources.documentos.index'))->assertOk();
            $this->get(route('filament.admin.resources.informes.index'))->assertOk();
        }
    }

    private function assertSinAcceso(User $usuario): void
    {
        $this->actingAs($usuario);
        $this->assertFalse(DocumentoResource::canViewAny(), 'Documentos');
        $this->assertFalse(InformeResource::canViewAny(), 'Informes');
        $this->get(route('filament.admin.resources.documentos.index'))->assertForbidden();
        $this->get(route('filament.admin.resources.informes.index'))->assertForbidden();
    }
}
