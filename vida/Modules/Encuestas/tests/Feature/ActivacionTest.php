<?php

namespace Modules\Encuestas\Tests\Feature;

use App\Models\User;
use App\Support\Menu\RegistroMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Modules\Encuestas\Enums\CanalEncuesta;
use Modules\Encuestas\Enums\QuienResponde;
use Modules\Encuestas\Models\EncuestaFolio;
use Modules\Encuestas\Models\RespuestaEncuesta;
use Modules\Encuestas\Services\GrabacionService;
use Modules\Encuestas\Services\ImpresionService;
use Modules\Encuestas\Support\DatosGrabacion;
use Modules\Encuestas\Tests\Concerns\EncuestasTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Encuestas de satisfacción, grupo A (activación), en la interfaz. TF-ESA-01 (la opción en el tipo)
 * está en Modules/Centro/tests/Feature/Encuestas/ActivacionTest; estos dos viven en el módulo
 * Encuestas para que Centro no dependa de él.
 *
 * @see docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md grupo A (TF-ENC, aquí TF-ESA: DS-2026-12-10-01)
 */
class ActivacionTest extends TestCase
{
    use EncuestasTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEncuestas();
    }

    /** TF-ESA-02 [negativo] — Sin la opción en el tipo: sin menú, y imprimir, grabar y la gestión responden 403. */
    #[Test]
    public function tf_esa_02_sin_opcion_403(): void
    {
        $this->assertNull($this->entradaMenu($this->tsNorte));
        $this->actingAs($this->tsNorte);
        $this->get(route('encuestas.imprimir'))->assertForbidden();
        $this->get(route('encuestas.grabar'))->assertForbidden();
        $this->get(route('encuestas.gestion'))->assertForbidden();

        // La supervisión de un centro sin la opción ni nada registrado tampoco ve la gestión
        $this->assertNull($this->entradaMenu($this->directoraNorte));
        $this->actingAs($this->directoraNorte)->get(route('encuestas.gestion'))->assertForbidden();

        // El 403 de imprimir y grabar lo da el middleware; las pantallas lo vuelven a comprobar al montarse
        foreach (['encuestas.imprimir', 'encuestas.grabar'] as $nombre) {
            $this->assertContains('encuestas.activas', Route::getRoutes()->getByName($nombre)->gatherMiddleware(), $nombre);
        }

        // Con la opción, sí
        $this->assertSame(route('encuestas.grabar'), $this->entradaMenu($this->auxVallecas));
        $this->actingAs($this->auxVallecas);
        $this->get(route('encuestas.imprimir'))->assertOk()->assertSee('Número de hojas')->assertSee('Taller de autoestima');
        $this->get(route('encuestas.grabar'))->assertOk()->assertSee('Hoja en papel')->assertSee('NS/NC');
        // La auxiliar no gestiona la recogida
        $this->get(route('encuestas.gestion'))->assertForbidden();
    }

    /** TF-ESA-03 — Desactivar la opción no borra nada: imprimir y grabar dan 403 y la gestión sigue mostrando lo registrado. */
    #[Test]
    public function tf_esa_03_desactivar_no_borra(): void
    {
        app(ImpresionService::class)->imprimir($this->ciamVallecas, 4, null, null, $this->auxVallecas);
        app(GrabacionService::class)->grabar($this->ciamVallecas, new DatosGrabacion(CanalEncuesta::Papel, QuienResponde::PersonaAtendida, EncuestaFolio::first()->codigo, respuestas: $this->respuestasCompletas(['global' => 9])), $this->auxVallecas);
        app(GrabacionService::class)->grabar($this->ciamVallecas, new DatosGrabacion(CanalEncuesta::Entrevista, QuienResponde::PersonaAtendida, respuestas: $this->respuestasCompletas(['global' => 6])), $this->psicologaVallecas);

        $this->tipoCiam->update(['usa_encuestas_satisfaccion' => false]);

        $this->assertSame(4, EncuestaFolio::count());
        $this->assertSame(2, RespuestaEncuesta::count());

        foreach ([$this->auxVallecas, $this->directoraVallecas] as $usuario) {
            $this->actingAs($usuario);
            $this->get(route('encuestas.imprimir'))->assertForbidden();
            $this->get(route('encuestas.grabar'))->assertForbidden();
        }
        $this->assertNull($this->entradaMenu($this->auxVallecas));

        // La directora sigue viendo la gestión, también desde el menú, con lo registrado
        $this->assertSame(route('encuestas.gestion'), $this->entradaMenu($this->directoraVallecas));
        $this->actingAs($this->directoraVallecas)->get(route('encuestas.gestion'))->assertOk()
            ->assertSee('Gestión de la recogida')
            ->assertSee('Folios pendientes de grabar')
            ->assertSeeInOrder(['dic 2026', '4', '1', '3', '0', '1', '1'])
            ->assertDontSee('Imprimir hojas');
    }

    /** URL de la entrada «Encuestas de satisfacción» del menú del usuario, o null si no la tiene. */
    private function entradaMenu(User $usuario): ?string
    {
        $entrada = collect(RegistroMenu::para($usuario))->flatten()->first(fn ($e) => $e->clave === 'encuestas');

        return $entrada?->url($usuario);
    }
}
