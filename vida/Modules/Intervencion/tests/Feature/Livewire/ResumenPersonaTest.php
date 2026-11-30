<?php

namespace Modules\Intervencion\Tests\Feature\Livewire;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Modules\Centro\Enums\ModoAsignacionCentro;
use Modules\Centro\Models\AsignacionCentro;
use Modules\Ciudadania\Models\CiudadanoIdentificador;
use Modules\Ciudadania\Support\ResumenPersona;
use Modules\Intervencion\Http\Livewire\CiudadanoPage;
use Modules\Intervencion\Http\Livewire\PlanPage;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Resumen de solo lectura de la persona en la cabecera de la Historia Social y del plan
 * (páginas grandes, fase 4; TF-PG-29 a 33). TF-PG-34 es `ConsultasExpedienteTest`.
 *
 * @see docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase4-resumen-persona.md
 */
class ResumenPersonaTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    private const PARCIAL = 'Modules/Ciudadania/resources/views/partials/resumen-persona.blade.php';

    /**
     * Circuito con los datos de contacto de Ana completos.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();
        $this->ana->update(['nombre' => 'Ana', 'apellido1' => 'Resumen', 'apellido2' => 'Prueba', 'fecha_nacimiento' => '1980-05-10', 'direccion_texto' => 'Calle Resumen 7', 'telefono' => '600777888', 'email' => 'ana.resumen@example.org']);
        CiudadanoIdentificador::create(['ciudadano_id' => $this->ana->id, 'tipo' => 'nif', 'valor' => '11223344B', 'fecha_inicio' => '2020-01-01', 'verificado' => true]);
    }

    /** TF-PG-29 — La Historia Social y el plan pintan el mismo resumen, con la identidad de la persona. */
    #[Test]
    public function tf_pg_29_historia_y_plan_pintan_el_mismo_resumen(): void
    {
        $esperado = ['Ana Resumen Prueba', '10/05/1980 · 46 años', 'Calle Resumen 7', 'NIF 11223344B · 600777888 · ana.resumen@example.org'];
        $this->actingAs($this->tsNorte);

        Livewire::test(CiudadanoPage::class, ['historia' => $this->historiaAna])->assertSeeInOrder($esperado);
        Livewire::test(PlanPage::class, ['plan' => $this->pisoAna])->assertSeeInOrder($esperado);

        foreach (['Modules/Intervencion/resources/views/livewire/ciudadano-page.blade.php', 'Modules/Intervencion/resources/views/livewire/plan-page.blade.php'] as $vista) {
            $this->assertStringContainsString("@include('ciudadania::partials.resumen-persona'", File::get(base_path($vista)), $vista);
        }
    }

    /** TF-PG-30 — La Historia Social sigue mostrando el centro de la persona (TF-LHF-44). */
    #[Test]
    public function tf_pg_30_la_historia_sigue_mostrando_el_centro(): void
    {
        AsignacionCentro::create(['ciudadano_id' => $this->ana->id, 'tipo_centro_id' => $this->cssNorte->tipo_centro_id, 'centro_id' => $this->cssNorte->id, 'modo' => ModoAsignacionCentro::Manual, 'fecha_inicio' => '2026-01-01']);

        $this->actingAs($this->tsNorte);
        Livewire::test(CiudadanoPage::class, ['historia' => $this->historiaAna])->assertSeeInOrder(['Centro:', $this->cssNorte->nombre]);
    }

    /** TF-PG-31 — El nombre corto del plan sale de la UO de la historia (PG-2); el cálculo por la UO del profesional ya no existe. */
    #[Test]
    public function tf_pg_31_el_nombre_corto_del_plan_sale_de_la_uo_de_la_historia(): void
    {
        $this->historiaAna->unidadOrganizativa->update(['plan_nombre_corto' => 'PISO Norte']);
        // Profesional de otra UO, con otra etiqueta en la suya: ve la de la historia
        $this->ciamVallecas->unidadOrganizativa->update(['plan_nombre_corto' => 'Plan CIAM']);
        $this->psicologaVallecas->profesional?->update(['unidad_organizativa_id' => $this->ciamVallecas->unidad_organizativa_id]);

        foreach ([$this->tsNorte, $this->psicologaVallecas] as $usuario) {
            $this->actingAs($usuario);
            $this->assertSame('PISO Norte', Livewire::test(CiudadanoPage::class, ['historia' => $this->historiaAna])->get('planNombreCorto'), $usuario->email);
        }

        // En el plan no hay etiqueta propia: no queda ningún cálculo con la UO del profesional
        $this->assertFalse(method_exists(PlanPage::class, 'planNombreCorto'));
        $this->assertFalse(method_exists(CiudadanoPage::class, 'planNombreCompleto'));
    }

    /** TF-PG-32 — El resumen no edita: ni `wire:model`, ni acciones, ni botones de guardar. [negativo] */
    #[Test]
    public function tf_pg_32_el_resumen_no_edita(): void
    {
        $parcial = File::get(base_path(self::PARCIAL));

        foreach (['wire:model', 'wire:click', '<form', '<button', '<input', 'Guardar'] as $prohibido) {
            $this->assertStringNotContainsString($prohibido, $parcial);
        }
    }

    /** TF-PG-33 — Calcular el resumen no registra otra lectura; abrir la Historia, una sola (PG-3). [negativo de auditoría] */
    #[Test]
    public function tf_pg_33_el_resumen_no_registra_otra_lectura(): void
    {
        $this->actingAs($this->tsNorte);
        $antes = $this->lecturas();

        ResumenPersona::de($this->ana->fresh());
        $this->assertSame($antes, $this->lecturas(), 'El resumen no anota lecturas');

        Livewire::test(CiudadanoPage::class, ['historia' => $this->historiaAna]);
        $this->assertSame($antes + 1, $this->lecturas(), 'Abrir la Historia anota una sola lectura');
    }

    /**
     * Lecturas registradas del expediente de Ana.
     *
     * @return int
     */
    private function lecturas(): int
    {
        return DB::table('audits')->where('ciudadano_id', $this->ana->id)->where('accion', 'ver')->count();
    }
}
