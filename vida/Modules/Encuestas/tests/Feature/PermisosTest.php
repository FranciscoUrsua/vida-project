<?php

namespace Modules\Encuestas\Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Centro\Models\Centro;
use Modules\Encuestas\Enums\CanalEncuesta;
use Modules\Encuestas\Enums\EstadoFolio;
use Modules\Encuestas\Enums\QuienResponde;
use Modules\Encuestas\Http\Livewire\GestionRecogidaPage;
use Modules\Encuestas\Http\Livewire\GrabarEncuestaPage;
use Modules\Encuestas\Http\Livewire\ImprimirEncuestasPage;
use Modules\Encuestas\Models\EncuestaFolio;
use Modules\Encuestas\Models\EncuestaVersion;
use Modules\Encuestas\Models\ImpresionEncuesta;
use Modules\Encuestas\Models\RespuestaEncuesta;
use Modules\Encuestas\Services\FolioService;
use Modules\Encuestas\Services\GestionRecogidaService;
use Modules\Encuestas\Services\GrabacionService;
use Modules\Encuestas\Services\ImpresionService;
use Modules\Encuestas\Support\DatosGrabacion;
use Modules\Encuestas\Support\FolioGenerator;
use Modules\Encuestas\Tests\Concerns\EncuestasTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Encuestas de satisfacción, grupo H (permisos), en las policies, los servicios y las pantallas.
 *
 * @see docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md grupo H (TF-ENC, aquí TF-ESA: DS-2026-12-10-01)
 */
class PermisosTest extends TestCase
{
    use EncuestasTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEncuestas();
    }

    /** TF-ESA-32 — Matriz de permisos de §8 con DS-2026-12-10-01. */
    #[Test]
    public function tf_esa_32_matriz_de_permisos(): void
    {
        // Imprimen y graban en su centro: supervisión, intervención, consulta_basica y tramitación
        foreach ([$this->directoraVallecas, $this->psicologaVallecas, $this->auxVallecas, $this->tramitadorVallecas] as $usuario) {
            $this->assertTrue($this->recoge($usuario, $this->ciamVallecas), $usuario->email);
            // [negativo] No en un centro al que no están adscritos
            $this->assertFalse($this->recoge($usuario, $this->ciamUsera), $usuario->email);
        }
        $this->assertTrue($this->recoge($this->directoraUsera, $this->ciamUsera));

        // [negativo] Sin la opción en el tipo, nadie imprime ni graba
        $this->assertFalse($this->recoge($this->tsNorte, $this->cssNorte));
        $this->assertFalse($this->recoge($this->directoraNorte, $this->cssNorte));

        // [negativo] La UO superior y adm_sistema no imprimen ni graban
        foreach ([$this->coordIgualdad, $this->admin] as $usuario) {
            $this->assertFalse($this->recoge($usuario, $this->ciamVallecas), $usuario->email);
            $this->assertFalse($this->recoge($usuario, $this->ciamUsera), $usuario->email);
        }

        // Gestión de la recogida: su centro; la UO superior, sus descendientes; adm_sistema, todos
        $this->assertTrue($this->veGestion($this->directoraVallecas, $this->ciamVallecas));
        $this->assertTrue($this->veGestion($this->coordIgualdad, $this->ciamVallecas));
        $this->assertTrue($this->veGestion($this->coordIgualdad, $this->ciamUsera));
        $this->assertTrue($this->veGestion($this->admin, $this->cssNorte));
        // [negativo]
        $this->assertFalse($this->veGestion($this->coordIgualdad, $this->cssNorte));
        $this->assertFalse($this->veGestion($this->directoraUsera, $this->ciamVallecas));
        foreach ([$this->psicologaVallecas, $this->auxVallecas, $this->tramitadorVallecas] as $usuario) {
            $this->assertFalse($this->veGestion($usuario, $this->ciamVallecas), $usuario->email);
        }

        // La gestión no depende de la opción: desactivarla no oculta lo registrado (TF-ESA-03)
        $this->tipoCiam->update(['usa_encuestas_satisfaccion' => false]);
        $this->assertTrue($this->veGestion($this->directoraVallecas, $this->ciamVallecas->fresh()));
        $this->assertFalse($this->recoge($this->directoraVallecas, $this->ciamVallecas->fresh()));
        $this->tipoCiam->update(['usa_encuestas_satisfaccion' => true]);

        // Anular folios: supervisión del centro del folio y adm_sistema
        $folio = $this->folio($this->ciamVallecas);
        $this->assertTrue(Gate::forUser($this->directoraVallecas)->allows('anular', $folio));
        $this->assertTrue(Gate::forUser($this->admin)->allows('anular', $folio));
        // [negativo] Ni la UO superior (lectura), ni la directora de otro centro, ni quien graba
        foreach ([$this->coordIgualdad, $this->directoraUsera, $this->auxVallecas, $this->psicologaVallecas] as $usuario) {
            $this->assertFalse(Gate::forUser($usuario)->allows('anular', $folio), $usuario->email);
        }

        // Versiones: solo adm_sistema
        $this->assertTrue(Gate::forUser($this->admin)->allows('create', EncuestaVersion::class));
        foreach ([$this->directoraVallecas, $this->coordIgualdad, $this->psicologaVallecas, $this->auxVallecas] as $usuario) {
            $this->assertFalse(Gate::forUser($usuario)->allows('create', EncuestaVersion::class), $usuario->email);
            $this->assertFalse(Gate::forUser($usuario)->allows('viewAny', EncuestaVersion::class), $usuario->email);
        }
    }

    /** TF-ESA-32 [negativo] — Los servicios rechazan a quien la policy no deja, aunque se les llame directamente. */
    #[Test]
    public function tf_esa_32_los_servicios_comprueban_la_policy(): void
    {
        $entrevista = new DatosGrabacion(CanalEncuesta::Entrevista, QuienResponde::PersonaAtendida, respuestas: $this->respuestasCompletas(['global' => 5]));
        $folio = $this->folio($this->ciamVallecas);
        $desde = CarbonImmutable::parse('2026-12-01');

        $intentos = [
            'la UO superior imprime' => fn () => app(ImpresionService::class)->imprimir($this->ciamVallecas, 1, null, null, $this->coordIgualdad),
            'adm_sistema imprime' => fn () => app(ImpresionService::class)->imprimir($this->ciamVallecas, 1, null, null, $this->admin),
            'imprimir en otro centro' => fn () => app(ImpresionService::class)->imprimir($this->ciamUsera, 1, null, null, $this->auxVallecas),
            'imprimir sin la opción' => fn () => app(ImpresionService::class)->imprimir($this->cssNorte, 1, null, null, $this->tsNorte),
            'la UO superior graba' => fn () => app(GrabacionService::class)->grabar($this->ciamVallecas, $entrevista, $this->coordIgualdad),
            'adm_sistema graba' => fn () => app(GrabacionService::class)->grabar($this->ciamVallecas, $entrevista, $this->admin),
            'grabar en otro centro' => fn () => app(GrabacionService::class)->grabar($this->ciamVallecas, $entrevista, $this->directoraUsera),
            'la UO superior anula' => fn () => app(FolioService::class)->anular($folio, 'Motivo', $this->coordIgualdad),
            'quien graba anula' => fn () => app(FolioService::class)->anular($folio, 'Motivo', $this->psicologaVallecas),
            'otra directora ve la gestión' => fn () => app(GestionRecogidaService::class)->resumenMensual($this->ciamVallecas, $desde, $desde, $this->directoraUsera),
            'quien graba ve la gestión' => fn () => app(GestionRecogidaService::class)->porProfesional($this->ciamVallecas, $desde, $this->auxVallecas),
            'la UO superior ve un centro de fuera' => fn () => app(GestionRecogidaService::class)->resumenMensual($this->cssNorte, $desde, $desde, $this->coordIgualdad),
        ];
        foreach ($intentos as $caso => $intento) {
            try {
                $intento();
                $this->fail("Debe rechazarse: {$caso}.");
            } catch (AuthorizationException) {
                // Esperado
            }
        }

        $this->assertSame(1, EncuestaFolio::count());
        $this->assertSame(EstadoFolio::Pendiente, $folio->fresh()->estado);
        $this->assertSame(0, RespuestaEncuesta::count());
        $this->assertSame(0, ImpresionEncuesta::count());

        // Quien sí puede: la tramitación imprime y graba en su centro (DS-2026-12-10-01)
        app(ImpresionService::class)->imprimir($this->ciamVallecas, 1, null, null, $this->tramitadorVallecas);
        app(GrabacionService::class)->grabar($this->ciamVallecas, $entrevista, $this->tramitadorVallecas);
        $this->assertSame(1, RespuestaEncuesta::count());
    }

    /** TF-ESA-32 [negativo] — Las pantallas y sus acciones rechazan en el servidor a quien no tiene permiso, aunque las invoque directamente. */
    #[Test]
    public function tf_esa_32_las_acciones_livewire_comprueban_la_policy(): void
    {
        // La UO superior y adm_sistema no abren imprimir ni grabar
        foreach ([$this->coordIgualdad, $this->admin] as $usuario) {
            Livewire::actingAs($usuario)->test(ImprimirEncuestasPage::class)->assertForbidden();
            Livewire::actingAs($usuario)->test(GrabarEncuestaPage::class)->assertForbidden();
        }

        // Adscrita al centro con la opción, pero sin `encuestas.grabar`
        $abogada = $this->usuario('abogada.vallecas', 'consulta_profesional', $this->uoCiamVallecas);
        Livewire::actingAs($abogada)->test(ImprimirEncuestasPage::class)->assertForbidden();
        Livewire::actingAs($abogada)->test(GrabarEncuestaPage::class)->assertForbidden();

        // Quien pierde el permiso con la pantalla abierta (opción desactivada): imprimir y guardar, 403
        $imprimir = Livewire::actingAs($this->auxVallecas)->test(ImprimirEncuestasPage::class);
        $grabar = Livewire::actingAs($this->auxVallecas)->test(GrabarEncuestaPage::class)
            ->set('canal', 'entrevista')->set('responde', QuienResponde::PersonaAtendida->value)
            ->set('respuestas', array_map(strval(...), $this->respuestasCompletas()))->call('continuar')->assertSet('enResumen', true);
        $this->tipoCiam->update(['usa_encuestas_satisfaccion' => false]);
        $imprimir->call('imprimir')->assertForbidden();
        $grabar->call('confirmar')->assertForbidden();
        $this->assertSame(0, EncuestaFolio::count());
        $this->assertSame(0, RespuestaEncuesta::count());
        $this->tipoCiam->update(['usa_encuestas_satisfaccion' => true]);

        $folio = $this->folio($this->ciamVallecas);

        // La UO superior ve la gestión de sus dos CIAM, en lectura: sin botón y sin poder anular llamando a la acción
        $gestion = Livewire::actingAs($this->coordIgualdad)->test(GestionRecogidaPage::class)
            ->assertSee('CIAM Puente de Vallecas')->assertSee('CIAM Usera')->assertDontSee('CSS Norte')
            ->set('centroId', $this->ciamVallecas->id)
            ->assertSee(FolioGenerator::formatear($folio->codigo))
            ->assertDontSeeHtml('wire:click="pedirAnulacion');
        $gestion->call('pedirAnulacion', $folio->id)->set('motivo', 'Hoja perdida')->call('anular')->assertForbidden();
        $this->assertSame(EstadoFolio::Pendiente, $folio->fresh()->estado);

        // La directora de Usera no llega a Vallecas ni pidiéndolo por URL ni anulando su folio
        Livewire::actingAs($this->directoraUsera)->withQueryParams(['centro' => $this->ciamVallecas->id])->test(GestionRecogidaPage::class)
            ->assertDontSee(FolioGenerator::formatear($folio->codigo))
            ->call('pedirAnulacion', $folio->id)->set('motivo', 'Hoja perdida')->call('anular')->assertNotFound();
        $this->assertSame(1, EncuestaFolio::where('estado', EstadoFolio::Pendiente->value)->count());

        // Quien graba no abre la gestión
        Livewire::actingAs($this->psicologaVallecas)->test(GestionRecogidaPage::class)->assertForbidden();

        // La directora del centro sí anula, con motivo
        Livewire::actingAs($this->directoraVallecas)->test(GestionRecogidaPage::class)
            ->assertSeeHtml('wire:click="pedirAnulacion('.$folio->id.')"')
            ->call('pedirAnulacion', $folio->id)->call('anular')->assertHasErrors('motivo')
            ->set('motivo', 'Hoja perdida')->call('anular')->assertHasNoErrors()->assertSee('Folio anulado.');
        $this->assertSame(EstadoFolio::Anulado, $folio->fresh()->estado);
    }

    private function recoge(User $usuario, Centro $centro): bool
    {
        $gate = Gate::forUser($usuario);

        // Imprimir y grabar siguen siempre la misma regla
        $this->assertSame($gate->allows('imprimir', [EncuestaFolio::class, $centro]), $gate->allows('grabar', [EncuestaFolio::class, $centro]));

        return $gate->allows('grabar', [EncuestaFolio::class, $centro]);
    }

    private function veGestion(User $usuario, Centro $centro): bool
    {
        return Gate::forUser($usuario)->allows('encuestas-gestion-ver', $centro);
    }

    private function folio(Centro $centro): EncuestaFolio
    {
        return EncuestaFolio::create([
            'codigo' => FolioGenerator::nuevo(),
            'centro_id' => $centro->id,
            'periodo_impresion' => '2026-12-01',
            'estado' => EstadoFolio::Pendiente,
        ]);
    }
}
