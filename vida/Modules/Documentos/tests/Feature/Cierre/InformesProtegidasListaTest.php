<?php

namespace Modules\Documentos\Tests\Feature\Cierre;

use App\Filament\Resources\InformeResource;
use App\Filament\Resources\InformeResource\Pages\ListInformes;
use App\Models\AccesoProtegido;
use App\Models\Ciudadano;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Documentos\Enums\EstadoInforme;
use Modules\Documentos\Enums\TipoInforme;
use Modules\Documentos\Models\Informe;
use Modules\Documentos\Models\PlantillaInforme;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-AUT-18 — La lista de informes del backoffice no enseña los de una persona protegida que el
 * usuario no ve (calidad del 9 y 10 dic, tarea 1.3; BACKLOG §1.1).
 */
class InformesProtegidasListaTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    private Informe $deProtegida;

    private Informe $deNoProtegida;

    private User $supervisionSur;

    private User $supervisionNorte;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();

        // Plantilla en CSS Sur: el filtro de la tabla por la UO de la plantilla deja pasar a la supervisión de allí
        $plantilla = PlantillaInforme::create([
            'nombre' => 'Informe social',
            'tipo_informe' => TipoInforme::InformeSocial->value,
            'unidad_organizativa_id' => $this->cssSur->unidad_organizativa_id,
            'secciones' => [['id' => 'valoracion', 'titulo' => 'Valoración', 'tipo' => 'texto_libre', 'obligatorio' => true]],
            'activa' => true,
            'creada_por' => $this->admin->id,
        ]);
        $this->deProtegida = $this->informe($plantilla, $this->marta);
        $this->deNoProtegida = $this->informe($plantilla, $this->ana);

        // Marta (protegida) tiene la historia en CSS Norte: la supervisión con `intervencion` de allí la ve, la de CSS Sur no
        $this->supervisionSur = $this->directoraSur;
        $this->supervisionSur->assignRole('intervencion');
        $this->supervisionNorte = $this->directoraNorte;
        $this->supervisionNorte->assignRole('intervencion');
    }

    /** TF-AUT-18 — `adm_sistema` y la supervisión con `intervencion` que no ven a la protegida no ven su informe: ni en la tabla ni por URL. [negativo] */
    #[Test]
    public function tf_aut_18_informes_de_protegidas_fuera_de_la_lista(): void
    {
        foreach (['adm_sistema' => $this->admin, 'supervisión con intervención de CSS Sur' => $this->supervisionSur] as $caso => $usuario) {
            $this->flushSession();
            $this->assertFalse($usuario->can('view', $this->marta), "{$caso}: el escenario supone que no la ve");

            Livewire::actingAs($usuario)->test(ListInformes::class)
                ->assertCanSeeTableRecords([$this->deNoProtegida])
                ->assertCanNotSeeTableRecords([$this->deProtegida]);
            $this->assertSame([$this->deNoProtegida->id], $this->listados($usuario), $caso);

            $estado = $this->get(InformeResource::getUrl('view', ['record' => $this->deProtegida]))->status();
            $this->assertContains($estado, [403, 404], "{$caso}: la página de detalle por URL directa");
        }
    }

    /** TF-AUT-18 — Quien ve a la protegida, por su ámbito (RN-17) o con un acceso aprobado vigente, sí ve su informe. */
    #[Test]
    public function tf_aut_18_informes_de_protegidas_con_acceso(): void
    {
        $this->assertEqualsCanonicalizing([$this->deProtegida->id, $this->deNoProtegida->id], $this->listados($this->supervisionNorte));

        AccesoProtegido::create([
            'usuario_id' => $this->admin->id,
            'ciudadano_id' => $this->marta->id,
            'solicitante_id' => $this->admin->id,
            'justificacion' => 'Revisión',
            'estado' => AccesoProtegido::ESTADO_APROBADO,
            'aprobado_por' => $this->supervisionNorte->id,
            'fecha_resolucion' => now(),
            'acceso_valido_hasta' => now()->addDay(),
        ]);

        $this->flushSession();
        Livewire::actingAs($this->admin)->test(ListInformes::class)
            ->assertCanSeeTableRecords([$this->deProtegida, $this->deNoProtegida]);
    }

    /**
     * @return list<int>
     */
    private function listados(User $usuario): array
    {
        $this->actingAs($usuario);

        return InformeResource::getEloquentQuery()->orderBy('id')->pluck('id')->all();
    }

    private function informe(PlantillaInforme $plantilla, Ciudadano $persona): Informe
    {
        return Informe::create([
            'plantilla_id' => $plantilla->id,
            'ciudadano_id' => $persona->id,
            'autor_id' => $this->tsNorte->id,
            'estado' => EstadoInforme::Borrador->value,
            'contenido' => ['valoracion' => 'Valoración de prueba.'],
        ]);
    }
}
