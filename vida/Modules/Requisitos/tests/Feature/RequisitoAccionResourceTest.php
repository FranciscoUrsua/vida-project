<?php

namespace Modules\Requisitos\Tests\Feature;

use App\Filament\Resources\RequisitoAccionResource;
use App\Filament\Resources\RequisitoAccionResource\Pages\CreateRequisitoAccion;
use App\Filament\Resources\RequisitoAccionResource\Pages\EditRequisitoAccion;
use App\Filament\Resources\RequisitoAccionResource\Pages\ListRequisitosAccion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Requisitos\Tests\Concerns\RequisitosTestSetup;
use Modules\Requisitos\Tests\Concerns\TipoRequisitoDePrueba;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Configuración de requisitos en Filament: solo adm_sistema, y las reglas del modelo (ámbito
 * admitido por la acción) también desde el formulario. El TF-CON-15, con los tipos de
 * consentimiento, llega con el paso 5.
 */
class RequisitoAccionResourceTest extends TestCase
{
    use RefreshDatabase;
    use RequisitosTestSetup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarRequisitos();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    #[Test]
    public function solo_adm_sistema_configura_requisitos(): void
    {
        $this->actingAs($this->admin)->get(RequisitoAccionResource::getUrl('index'))->assertOk();

        foreach ([$this->psicologaVallecas, $this->directoraVallecas, $this->coordIgualdad] as $usuario) {
            $this->actingAs($usuario);
            $this->assertFalse(RequisitoAccionResource::canViewAny());
            $this->assertFalse(RequisitoAccionResource::canCreate());
            $this->assertNotSame(200, $this->get(RequisitoAccionResource::getUrl('index'))->status());
        }
    }

    #[Test]
    public function alta_y_desactivacion_desde_filament(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateRequisitoAccion::class)
            ->fillForm([
                'accion' => AccionRequisito::CrearPlan->value,
                'tipo_requisito' => TipoRequisitoDePrueba::CLAVE,
                'nivel' => NivelRequisito::Salvable->value,
                'ambito_tipo' => AmbitoRequisito::TipoPlan->value,
                'ambito_id' => $this->planPia->id,
                'condicion' => ['tipo' => 'edad_menor_que', 'n' => 14],
                'parametros' => ['resultado' => 'cumple'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $requisito = RequisitoAccion::sole();
        $this->assertSame(AmbitoRequisito::TipoPlan, $requisito->ambito_tipo);
        $this->assertSame(['n' => 14, 'tipo' => 'edad_menor_que'], collect($requisito->condicion)->sortKeys()->all());

        Livewire::test(ListRequisitosAccion::class)->callTableAction('activar', $requisito)->assertNotified('Requisito desactivado');
        $this->assertFalse($requisito->fresh()->activo);

        Livewire::test(EditRequisitoAccion::class, ['record' => $requisito->getRouteKey()])->assertOk();
    }

    /** Una acción solo admite sus ámbitos: dar cita no se limita a un tipo de plan. [negativo] */
    #[Test]
    public function ambito_no_admitido_por_la_accion(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateRequisitoAccion::class)
            ->fillForm([
                'accion' => AccionRequisito::DarCita->value,
                'tipo_requisito' => TipoRequisitoDePrueba::CLAVE,
                'nivel' => NivelRequisito::Bloqueante->value,
                'parametros' => ['resultado' => 'cumple'],
            ])
            ->set('data.ambito_tipo', AmbitoRequisito::TipoPlan->value)
            ->set('data.ambito_id', $this->planPia->id)
            ->call('create');

        $this->assertSame(0, RequisitoAccion::count());
        $this->assertThrows(fn () => $this->requisito(AccionRequisito::DarCita, AmbitoRequisito::TipoPlan, $this->planPia->id, 'cumple'), \DomainException::class);
    }
}
