<?php

namespace Modules\Consentimientos\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Centro\Models\AsignacionCentro;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\InscripcionCentro;
use Modules\Consentimientos\Livewire\ConsentimientosPersona;
use Modules\Consentimientos\Livewire\RequisitosPersonaCard;
use Modules\Consentimientos\Services\VerificadorConsentimiento;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Models\RequisitoAccion;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-CON-58 — Los requisitos de la ficha de una persona con varios centros no cuestan una consulta
 * de requisitos por acción y centro, y la tarjeta llega en diferido (correcciones 11-14, tarea 9.2).
 */
class RequisitosPersonaConsultasTest extends TestCase
{
    use ConsentimientosTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarConsentimientos();
    }

    /** TF-CON-58 — Tres centros: una consulta de requisitos y una por tipo de consentimiento distinto; la tarjeta, diferida. [negativo] */
    #[Test]
    public function tf_con_58_consultas_acotadas_con_tres_centros(): void
    {
        // Dos centros por asignación (una vigente por tipo de centro) y el tercero por inscripción
        $this->asignar($this->ciamVallecas);
        $this->asignar($this->cssNorte);
        InscripcionCentro::create(['centro_id' => $this->ciamUsera->id, 'ciudadano_id' => $this->lucas->id, 'fecha_alta' => '2026-01-01', 'activa' => true]);

        // Un consentimiento solo se exige en su centro: el de datos en Vallecas y el de imagen en el CSS
        foreach ([[$this->ciamVallecas, $this->tipoDatos], [$this->cssNorte, $this->tipoImagenCss]] as [$centro, $tipo]) {
            foreach ([AccionRequisito::DarCita, AccionRequisito::RegistrarAtencion] as $accion) {
                RequisitoAccion::create([
                    'accion' => $accion, 'ambito_tipo' => AmbitoRequisito::Centro, 'ambito_id' => $centro->id,
                    'tipo_requisito' => VerificadorConsentimiento::CLAVE, 'parametros' => ['tipo_id' => $tipo->id],
                    'nivel' => NivelRequisito::Aviso, 'activo' => true,
                ]);
            }
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $tarjeta = Livewire::withoutLazyLoading()->actingAs($this->psicologaVallecas)->test(RequisitosPersonaCard::class, ['ciudadanoId' => $this->lucas->id]);
        DB::disableQueryLog();

        $this->assertCount(4, $tarjeta->get('requisitos'));
        $consultas = array_column(DB::getQueryLog(), 'query');
        $this->assertCount(1, array_filter($consultas, fn (string $q) => str_contains($q, 'from "requisitos_accion"')), 'Una consulta de requisitos por acción y centro.');
        $this->assertLessThanOrEqual(2, count(array_filter($consultas, fn (string $q) => str_contains($q, 'from "tipos_consentimiento"'))), 'Una consulta del tipo por requisito.');

        // En la ficha, la tarjeta de requisitos no se calcula al cargar
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::actingAs($this->psicologaVallecas)->test(ConsentimientosPersona::class, ['ciudadanoId' => $this->lucas->id])
            ->assertDontSee('Requisitos en sus centros');
        DB::disableQueryLog();
        $this->assertSame([], array_filter(array_column(DB::getQueryLog(), 'query'), fn (string $q) => str_contains($q, 'from "requisitos_accion"')));
    }

    private function asignar(Centro $centro): void
    {
        AsignacionCentro::create([
            'ciudadano_id' => $this->lucas->id, 'tipo_centro_id' => $centro->tipo_centro_id, 'centro_id' => $centro->id,
            'modo' => 'manual', 'motivo' => 'Prueba', 'fecha_inicio' => '2026-01-01',
        ]);
    }
}
