<?php

namespace Modules\Comunitaria\Tests\Feature;

use App\Support\Menu\RegistroMenu;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Comunitaria\Http\Livewire\FichaPage;
use Modules\Comunitaria\Http\Livewire\ReunionPage;
use Modules\Comunitaria\Models\ReunionComunitaria;
use Modules\Comunitaria\Services\ReunionComunitariaService;
use Modules\Comunitaria\Services\VinculoService;
use Modules\Comunitaria\Tests\Concerns\ComunitariaTestSetup;
use Modules\Intervencion\Http\Livewire\AgendaPage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Grupo A y F — Acceso sin módulo y permisos en el servidor (TF-COM-03, 44 y 46).
 *
 * @see docs/instrucciones-cli/2026-12-intervencion-comunitaria-tests.md
 */
class PermisosTest extends TestCase
{
    use ComunitariaTestSetup;
    use RefreshDatabase;

    /**
     * Escenario de intervención comunitaria.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarComunitaria();
    }

    /** TF-COM-03 — Sin módulo en su centro: sin menú, rutas en 403 y el calendario sin el filtro. [negativo] */
    #[Test]
    public function tf_com_03_sin_modulo_403(): void
    {
        $this->assertArrayNotHasKey('comunitaria', RegistroMenu::para($this->tsNorte));
        $this->assertArrayHasKey('comunitaria', RegistroMenu::para($this->psicologaVallecas));

        $this->actingAs($this->tsNorte);
        foreach ([route('comunitaria.inicio'), route('comunitaria.directorio'), route('comunitaria.entidad', $this->centroSalud), route('comunitaria.listado')] as $url) {
            $this->get($url)->assertForbidden();
        }

        Livewire::actingAs($this->tsNorte)->test(AgendaPage::class)->assertDontSee('Agenda dinamizadora');
        $this->assertFalse($this->supNorte->can('programar', [ReunionComunitaria::class, $this->cssNorte]), 'Sin «Nueva reunión comunitaria»');
    }

    /** TF-COM-44 — La psicóloga y la auxiliar no crean, editan ni dan de baja vínculos (servicio y pantalla). [negativo] */
    #[Test]
    public function tf_com_44_vinculos_solo_de_la_supervision(): void
    {
        foreach ([$this->psicologaVallecas, $this->auxVallecas] as $usuario) {
            foreach ([
                fn () => app(VinculoService::class)->actualizar($this->vinculoMesa, ['observaciones' => 'x'], $usuario),
                fn () => app(VinculoService::class)->darDeBaja($this->vinculoMesa, 'Fin', $usuario),
            ] as $accion) {
                try {
                    $accion();
                    $this->fail("{$usuario->email} no gestiona vínculos");
                } catch (AuthorizationException) {
                }
            }

            Livewire::actingAs($usuario)->test(FichaPage::class, ['tipo' => 'espacio', 'id' => $this->mesaIgualdad->id])
                ->assertDontSee('Editar vínculo')
                ->set('form', ['observaciones' => 'x'])
                ->call('guardarVinculo')
                ->assertForbidden();
        }
        $this->assertNull($this->vinculoMesa->fresh()->observaciones);
    }

    /** TF-COM-46 — Las acciones Livewire de programar, cancelar, cerrar y vincular rechazan en el servidor sin botón visible. [negativo] */
    #[Test]
    public function tf_com_46_acciones_livewire(): void
    {
        $reunion = app(ReunionComunitariaService::class)->programar($this->vinculoMesa, $this->datosReunion(), $this->directoraVallecas)->registro;

        // Programar: la página de alta ni siquiera se monta para la psicóloga
        $this->actingAs($this->psicologaVallecas)->get(route('comunitaria.reunion.nueva', ['vinculo' => $this->vinculoMesa->id]))->assertForbidden();

        // Cambiar y cancelar, forzando la acción
        Livewire::actingAs($this->psicologaVallecas)->test(ReunionPage::class, ['reunion' => $reunion])
            ->assertDontSee('Cancelar la reunión')
            ->set('editando', true)->call('guardar')->assertForbidden();
        Livewire::actingAs($this->psicologaVallecas)->test(ReunionPage::class, ['reunion' => $reunion])
            ->set('motivo', 'Forzado')->call('cancelar')->assertForbidden();

        // Cerrar, quien no está convocada
        Carbon::setTestNow('2026-12-15 13:30');
        Livewire::actingAs($this->auxVallecas)->test(ReunionPage::class, ['reunion' => $reunion])
            ->set('notas', 'Forzado')->call('cerrarReunion')->assertForbidden();

        // Crear vínculo con una entidad nueva, la auxiliar
        $this->cssNorte->update(['intervencion_comunitaria' => true]);
        Livewire::actingAs($this->tsNorte)->test(FichaPage::class, ['tipo' => 'entidad', 'id' => $this->centroSalud->id])
            ->set('form', [])->call('guardarVinculo')->assertForbidden();

        $this->assertSame('programado', $reunion->evento->fresh()->estado);
        $this->assertNull($reunion->fresh()->cerrada_en);
    }
}
