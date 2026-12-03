<?php

namespace Modules\Documentos\Tests\Feature\Bloqueantes;

use App\Models\Ciudadano;
use App\Models\User;
use App\Services\AmbitoUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Documentos\Http\Livewire\DocumentosCiudadano;
use Modules\Documentos\Models\Documento;
use Modules\Documentos\Models\DocumentoVinculo;
use Modules\Intervencion\Tests\Concerns\EncargoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Un documento compartido manda por la persona más restrictiva (B13 de los bloqueantes de la
 * 1.0): si el usuario no puede ver a alguna protegida vinculada, no lo abre ni le aparece en la
 * carpeta de la otra persona.
 *
 * @see docs/instrucciones-cli/2026-12-bloqueantes-1-0.md (fase 3, TF-BLQ-31 y 32)
 */
class DocumentoCompartidoTest extends TestCase
{
    use EncargoTestSetup;
    use RefreshDatabase;

    private const TITULO = 'Informe compartido de prueba';

    private Ciudadano $protegidaSur;

    private Documento $documento;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEncargo();

        // Ana (CSS Norte, sin protección) y una protegida del CSS Sur, en el mismo documento
        [$this->protegidaSur] = $this->personaEnCentro($this->cssSur, protegida: true);
        $this->documento = $this->documentoEnCarpeta($this->ana, self::TITULO);
        DocumentoVinculo::create([
            'documento_id' => $this->documento->id,
            'vinculable_type' => $this->protegidaSur->getMorphClass(),
            'vinculable_id' => $this->protegidaSur->id,
            'activo' => true,
            'fecha_alta' => now(),
            'creado_por' => $this->tsNorte->id,
        ]);
        app(AmbitoUsuario::class)->olvidar();
    }

    /** TF-BLQ-31 — Quien no puede ver a la protegida no abre el documento ni lo ve en la carpeta de Ana. [negativo] */
    #[Test]
    public function tf_blq_31_documento_compartido_restrictivo(): void
    {
        $this->assertTrue($this->tsNorte->can('view', $this->ana), 'Precondición: ve a Ana');
        $this->assertFalse($this->tsNorte->can('view', $this->protegidaSur), 'Precondición: no ve a la protegida del Sur');

        $this->assertFalse(Gate::forUser($this->tsNorte)->allows('view', $this->documento));
        $this->assertFalse(Gate::forUser($this->tsNorte)->allows('download', $this->documento));
        $this->carpetaDeAna($this->tsNorte)->assertDontSee(self::TITULO);
    }

    /** TF-BLQ-32 — Quien puede ver a las dos abre el documento y lo ve en la carpeta. */
    #[Test]
    public function tf_blq_32_documento_compartido_con_acceso(): void
    {
        $tsSur = $this->profesionalCon('ts.sur', 'intervencion', $this->cssSur, 'Trabajador/a social');
        $this->assertTrue($tsSur->can('view', $this->ana));
        $this->assertTrue($tsSur->can('view', $this->protegidaSur));

        $this->assertTrue(Gate::forUser($tsSur)->allows('view', $this->documento));
        $this->carpetaDeAna($tsSur)->assertSee(self::TITULO);
    }

    /** @return Testable<Component> */
    private function carpetaDeAna(User $usuario): Testable
    {
        app(AmbitoUsuario::class)->olvidar();

        return Livewire::actingAs($usuario)->test(DocumentosCiudadano::class, ['ciudadanoId' => $this->ana->id]);
    }
}
