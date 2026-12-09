<?php

namespace Modules\Documentos\Tests\Feature\Cierre;

use App\Filament\Resources\DocumentoResource;
use App\Filament\Resources\DocumentoResource\Pages\ListDocumentos;
use App\Models\AccesoProtegido;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Documentos\Models\Documento;
use Modules\Documentos\Policies\DocumentoPolicy;
use Modules\Documentos\Tests\Concerns\DocumentosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cierre de la 1.0, P4: la lista de documentos del backoffice aplica la regla de la persona más
 * restrictiva (B13) en la consulta: un documento compartido con una persona protegida que el
 * usuario no puede ver no aparece (TF-CIE-18 y 19).
 */
class DocumentosProtegidasListaTest extends TestCase
{
    use DocumentosTestSetup;
    use RefreshDatabase;

    private Ciudadano $protegida;

    private Documento $compartido;

    private Documento $sinProtegidas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararDocumentos();

        // Protegida con su historia en la otra UO: la ve quien gestiona protegidas allí (RN-17)
        $this->protegida = Ciudadano::factory()->create(['colectivo_extra_protegido' => true]);
        HistoriaSocial::create([
            'ciudadano_id' => $this->protegida->id,
            'unidad_organizativa_id' => $this->otraUo->id,
            'ciudadano_protegido' => true,
            'estado' => 'abierta',
        ]);

        $this->compartido = $this->alta([$this->ana, $this->protegida]);
        $this->sinProtegidas = $this->alta([$this->ana]);
    }

    /** TF-CIE-18 — Quien no puede ver a la persona protegida no ve en la tabla el documento compartido con ella. [negativo] */
    #[Test]
    public function tf_cie_18_documentos_de_protegidas_fuera_de_la_lista(): void
    {
        Livewire::actingAs($this->admin)->test(ListDocumentos::class)
            ->assertCanSeeTableRecords([$this->sinProtegidas])
            ->assertCanNotSeeTableRecords([$this->compartido]);

        $this->assertSame([$this->sinProtegidas->id], $this->listados($this->profesional));
        $this->assertCoincideConLaPolicy($this->admin);
        $this->assertCoincideConLaPolicy($this->profesional);
    }

    /** TF-CIE-19 — Quien puede ver a todas las personas vinculadas sí lo ve: por su ámbito (RN-17) o con un acceso aprobado vigente. */
    #[Test]
    public function tf_cie_19_documentos_con_acceso(): void
    {
        $this->assertEqualsCanonicalizing([$this->compartido->id, $this->sinProtegidas->id], $this->listados($this->profesionalOtraUo));
        $this->assertCoincideConLaPolicy($this->profesionalOtraUo);

        AccesoProtegido::create([
            'usuario_id' => $this->admin->id,
            'ciudadano_id' => $this->protegida->id,
            'solicitante_id' => $this->admin->id,
            'justificacion' => 'Revisión',
            'estado' => 'aprobado',
            'aprobado_por' => $this->profesionalOtraUo->id,
            'fecha_resolucion' => now(),
            'acceso_valido_hasta' => now()->addDay(),
        ]);

        Livewire::actingAs($this->admin)->test(ListDocumentos::class)
            ->assertCanSeeTableRecords([$this->compartido, $this->sinProtegidas]);
        $this->assertCoincideConLaPolicy($this->admin);
    }

    /**
     * @return list<int>
     */
    private function listados(User $usuario): array
    {
        $this->actingAs($usuario);

        return DocumentoResource::getEloquentQuery()->orderBy('id')->pluck('id')->all();
    }

    private function assertCoincideConLaPolicy(User $usuario): void
    {
        $listados = $this->listados($usuario);
        foreach ([$this->compartido, $this->sinProtegidas] as $documento) {
            $this->assertSame(
                app(DocumentoPolicy::class)->vePersonasProtegidas($usuario, $documento),
                in_array($documento->id, $listados, true),
                "Documento {$documento->id}: la lista y DocumentoPolicy no coinciden",
            );
        }
    }
}
