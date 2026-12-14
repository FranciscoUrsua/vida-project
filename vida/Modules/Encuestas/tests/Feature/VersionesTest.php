<?php

namespace Modules\Encuestas\Tests\Feature;

use App\Filament\Resources\EncuestaVersionResource;
use App\Filament\Resources\EncuestaVersionResource\Pages\EditEncuestaVersion;
use App\Filament\Resources\EncuestaVersionResource\Pages\ListEncuestaVersiones;
use App\Filament\Resources\EncuestaVersionResource\Pages\ViewEncuestaVersion;
use App\Models\Audit;
use App\Services\AuditService;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Centro\Tests\Concerns\TipoCentroTestSetup;
use Modules\Encuestas\Database\Seeders\EncuestaVersionInicialSeeder;
use Modules\Encuestas\Enums\EstadoVersion;
use Modules\Encuestas\Enums\TipoPregunta;
use Modules\Encuestas\Models\EncuestaPregunta;
use Modules\Encuestas\Models\EncuestaVersion;
use Modules\Encuestas\Services\VersionService;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * Encuestas de satisfacción, grupo B (versiones).
 *
 * @see docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md grupo B (TF-ENC, aquí TF-ESA: DS-2026-12-10-01)
 */
class VersionesTest extends TestCase
{
    use RefreshDatabase;
    use TipoCentroTestSetup;

    private VersionService $servicio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarTipoCentro();
        Carbon::setTestNow('2026-12-15 10:42');
        $this->servicio = app(VersionService::class);
    }

    /** TF-ESA-04 — La versión 1 está publicada con las 8 preguntas de §3.2; el seeder no duplica nada. */
    #[Test]
    public function tf_esa_04_seeder_de_la_version_1(): void
    {
        $this->seed(EncuestaVersionInicialSeeder::class);
        $this->seed(EncuestaVersionInicialSeeder::class);

        $version = EncuestaVersion::sole();
        $this->assertSame(1, $version->numero);
        $this->assertSame(EstadoVersion::Publicada, $version->estado);
        $this->assertNotNull($version->publicada_en);
        $this->assertTrue(EncuestaVersion::vigente()->sole()->is($version));

        $esperadas = [
            ['global', TipoPregunta::Escala010, 'En general, ¿cómo de satisfecho o satisfecha está con la atención que ha recibido en este centro?'],
            ['trato', TipoPregunta::Escala010, '¿Cómo valora el trato que le han dado los profesionales?'],
            ['claridad', TipoPregunta::Escala010, '¿Le han explicado las cosas de forma clara y fácil de entender?'],
            ['escucha', TipoPregunta::Escala010, '¿Siente que le han escuchado y han tenido en cuenta su opinión?'],
            ['utilidad', TipoPregunta::Escala010, '¿La atención recibida le ha ayudado a mejorar su situación?'],
            ['instalaciones', TipoPregunta::Escala010, '¿Cómo valora las instalaciones del centro (comodidad, limpieza, accesibilidad)?'],
            ['espera', TipoPregunta::Escala010, '¿Cómo valora el tiempo que ha tenido que esperar para ser atendido o atendida?'],
            ['recomienda', TipoPregunta::OpcionUnica, '¿Recomendaría este centro a otra persona que lo necesite?'],
        ];
        $preguntas = $version->preguntas()->get();
        $this->assertCount(8, $preguntas);
        $this->assertSame(8, EncuestaPregunta::count());
        foreach ($esperadas as $i => [$codigo, $tipo, $texto]) {
            $this->assertSame($codigo, $preguntas[$i]->codigo);
            $this->assertSame($tipo, $preguntas[$i]->tipo);
            $this->assertSame($texto, $preguntas[$i]->texto);
            if ($tipo === TipoPregunta::Escala010) {
                $this->assertNull($preguntas[$i]->opciones);
            }
        }

        $this->assertSame([
            ['valor' => 'si', 'etiqueta' => 'Sí'],
            ['valor' => 'no', 'etiqueta' => 'No'],
            ['valor' => 'no_lo_se', 'etiqueta' => 'No lo sé'],
        ], $preguntas[7]->opciones);
    }

    /** TF-ESA-05 — Copiar la versión 1 como borrador, cambiar `espera` y publicar: 2 publicada, 1 retirada. */
    #[Test]
    public function tf_esa_05_borrador_y_publicacion(): void
    {
        $v1 = EncuestaVersion::vigente()->sole();
        $this->actingAs($this->admin);

        Livewire::test(ListEncuestaVersiones::class)
            ->callTableAction('copiar', $v1)
            ->assertHasNoTableActionErrors();
        $v2 = EncuestaVersion::where('numero', 2)->sole();
        $this->assertSame(EstadoVersion::Borrador, $v2->estado);
        $this->assertSame($this->admin->id, $v2->creada_por_id);
        $this->assertSame($v1->preguntas->pluck('codigo')->all(), $v2->preguntas->pluck('codigo')->all());

        $pagina = Livewire::test(EditEncuestaVersion::class, ['record' => $v2->getRouteKey()]);
        $preguntas = $pagina->get('data.preguntas');
        foreach ($preguntas as $clave => $pregunta) {
            if ($pregunta['codigo'] === 'espera') {
                $preguntas[$clave]['texto'] = '¿Cómo valora el tiempo de espera?';
            }
        }
        $pagina->set('data.preguntas', $preguntas)->call('save')->assertHasNoFormErrors();
        $this->assertSame('¿Cómo valora el tiempo de espera?', $v2->preguntas()->where('codigo', 'espera')->sole()->texto);
        $this->assertSame(8, $v2->preguntas()->count());

        Livewire::test(EditEncuestaVersion::class, ['record' => $v2->getRouteKey()])
            ->callAction('publicar')
            ->assertHasNoActionErrors();

        $this->assertSame(EstadoVersion::Publicada, $v2->fresh()->estado);
        $this->assertSame($this->admin->id, $v2->fresh()->publicada_por_id);
        $this->assertSame(EstadoVersion::Retirada, $v1->fresh()->estado);
        $this->assertNotNull($v1->fresh()->retirada_en);
        $this->assertSame(1, EncuestaVersion::vigente()->count());
        $this->assertTrue(Audit::where('auditable_type', EncuestaVersion::class)->where('auditable_id', $v2->id)
            ->where('contexto->evento', 'publicar_encuesta')->exists());

        // [negativo] La BD no admite dos publicadas
        $this->expectException(QueryException::class);
        DB::table('encuesta_versiones')->where('id', $v1->id)->update(['estado' => 'publicada']);
    }

    /** TF-ESA-06 [negativo] — Una versión publicada o retirada no se edita ni se borra; un borrador sí se borra. */
    #[Test]
    public function tf_esa_06_publicada_inmutable(): void
    {
        $v1 = EncuestaVersion::vigente()->sole();
        $borrador = $this->servicio->crearBorrador($v1, $this->admin);
        $preguntas = $this->preguntasDe($borrador);
        $this->servicio->publicar($borrador, $this->admin);
        $v2 = $borrador->fresh();

        foreach ([$v1->fresh(), $v2] as $version) {
            foreach ([
                fn () => $this->servicio->guardar($version, ['notas' => 'x', 'preguntas' => $preguntas], $this->admin),
                fn () => $this->servicio->borrarBorrador($version, $this->admin),
                fn () => $this->servicio->publicar($version, $this->admin),
            ] as $intento) {
                try {
                    $intento();
                    $this->fail("La versión {$version->numero} no debe cambiar.");
                } catch (DomainException) {
                    // Esperado
                }
            }
        }
        $this->assertSame(16, EncuestaPregunta::count());

        // En Filament: sin edición ni borrado para publicadas y retiradas; solo la vista
        $this->actingAs($this->admin);
        $this->get(EncuestaVersionResource::getUrl('edit', ['record' => $v2]))->assertForbidden();
        $this->get(EncuestaVersionResource::getUrl('edit', ['record' => $v1]))->assertForbidden();
        $this->get(EncuestaVersionResource::getUrl('view', ['record' => $v1]))->assertOk();
        Livewire::test(ViewEncuestaVersion::class, ['record' => $v1->getRouteKey()])
            ->assertActionDoesNotExist('borrar')
            ->assertActionDoesNotExist('publicar');

        // Un borrador sí se borra (con sus preguntas)
        $tercera = $this->servicio->crearBorrador($v2, $this->admin);
        Livewire::test(EditEncuestaVersion::class, ['record' => $tercera->getRouteKey()])
            ->callAction('borrar');
        $this->assertNull($tercera->fresh());
        $this->assertSame(16, EncuestaPregunta::count());
    }

    /** TF-ESA-07 [negativo] — Código repetido, código no snake_case, opción única sin opciones, publicar sin preguntas. */
    #[Test]
    public function tf_esa_07_validaciones_del_borrador(): void
    {
        $borrador = $this->servicio->crearBorrador(EncuestaVersion::vigente()->sole(), $this->admin);
        $base = $this->preguntasDe($borrador);

        $repetido = $base;
        $repetido[1]['codigo'] = 'global';
        $noSnake = $base;
        $noSnake[0]['codigo'] = 'Global-Satisfaccion';
        $sinOpciones = $base;
        $sinOpciones[7]['opciones'] = [];

        foreach (['repetido' => $repetido, 'no snake_case' => $noSnake, 'sin opciones' => $sinOpciones] as $caso => $preguntas) {
            try {
                $this->servicio->guardar($borrador, ['preguntas' => $preguntas], $this->admin);
                $this->fail("Debe rechazarse: {$caso}.");
            } catch (DomainException) {
                // Esperado
            }
        }
        $this->assertSame($base, $this->preguntasDe($borrador->fresh()));

        // En Filament, los mismos errores salen en el formulario
        $this->actingAs($this->admin);
        $pagina = Livewire::test(EditEncuestaVersion::class, ['record' => $borrador->getRouteKey()]);
        $estado = $pagina->get('data.preguntas');
        $primera = array_key_first($estado);
        $estado[$primera]['codigo'] = 'Global-Satisfaccion';
        $pagina->set('data.preguntas', $estado)->call('save')->assertHasFormErrors(["preguntas.{$primera}.codigo"]);

        // Publicar sin preguntas
        $vacio = $this->servicio->crearBorrador(null, $this->admin);
        $this->assertSame(0, $vacio->preguntas()->count());
        try {
            $this->servicio->publicar($vacio, $this->admin);
            $this->fail('No se publica una versión sin preguntas.');
        } catch (DomainException) {
            // Esperado
        }
        $this->assertSame(EstadoVersion::Borrador, $vacio->fresh()->estado);

        // Solo adm_sistema gestiona versiones
        $this->expectException(AuthorizationException::class);
        $this->servicio->crearBorrador(null, $this->directoraNorte);
    }

    /** TF-ESA-08 — Aviso al publicar si desaparece un código o cambia de tipo; se puede publicar igualmente. */
    #[Test]
    public function tf_esa_08_aviso_de_ruptura_de_serie(): void
    {
        $v1 = EncuestaVersion::vigente()->sole();

        $sinCambios = $this->servicio->crearBorrador($v1, $this->admin);
        $this->assertSame(['desaparecidos' => [], 'cambios_tipo' => []], $this->servicio->cambiosRespectoVigente($sinCambios));
        $this->servicio->borrarBorrador($sinCambios, $this->admin);

        $borrador = $this->servicio->crearBorrador($v1, $this->admin);
        $preguntas = array_values(array_filter($this->preguntasDe($borrador), fn (array $p) => $p['codigo'] !== 'utilidad'));
        foreach ($preguntas as $i => $p) {
            if ($p['codigo'] === 'trato') {
                $preguntas[$i]['tipo'] = TipoPregunta::SiNo->value;
            }
        }
        $this->servicio->guardar($borrador, ['preguntas' => $preguntas], $this->admin);

        $cambios = $this->servicio->cambiosRespectoVigente($borrador->fresh());
        $this->assertSame(['utilidad'], $cambios['desaparecidos']);
        $this->assertSame([['codigo' => 'trato', 'de' => TipoPregunta::Escala010, 'a' => TipoPregunta::SiNo]], $cambios['cambios_tipo']);

        $this->actingAs($this->admin);
        $pagina = Livewire::test(EditEncuestaVersion::class, ['record' => $borrador->getRouteKey()]);
        $edicion = $pagina->instance();
        $this->assertInstanceOf(EditEncuestaVersion::class, $edicion);
        $descripcion = (string) $edicion->getAction('publicar')?->getModalDescription();
        $this->assertStringContainsString('Desaparece el código «utilidad»', $descripcion);
        $this->assertStringContainsString('El código «trato» cambia de tipo', $descripcion);
        $pagina->callAction('publicar')->assertHasNoActionErrors();
        $this->assertSame(EstadoVersion::Publicada, $borrador->fresh()->estado);
    }

    /** TF-ENC-41 — Si la auditoría falla, no se publica; si no, audita los códigos de la vigente retirada. [negativo] */
    #[Test]
    public function tf_enc_41_publicar_audita_dentro_de_la_transaccion(): void
    {
        $v1 = EncuestaVersion::vigente()->sole();
        $borrador = $this->servicio->crearBorrador($v1, $this->admin);
        $preguntas = array_values(array_filter($this->preguntasDe($borrador), fn (array $p) => $p['codigo'] !== 'utilidad'));
        $this->servicio->guardar($borrador, ['preguntas' => $preguntas], $this->admin);

        $auditoriaQueFalla = $this->createMock(AuditService::class);
        $auditoriaQueFalla->method('registrarEvento')->willThrowException(new RuntimeException('Auditoría caída'));
        try {
            (new VersionService($auditoriaQueFalla))->publicar($borrador, $this->admin);
            $this->fail('Sin auditoría no se publica.');
        } catch (RuntimeException $e) {
            $this->assertSame('Auditoría caída', $e->getMessage());
        }
        $this->assertSame(EstadoVersion::Borrador, $borrador->fresh()?->estado, 'El borrador sigue en borrador.');
        $this->assertSame(EstadoVersion::Publicada, $v1->fresh()?->estado, 'La vigente sigue publicada.');

        // El intento fallido dejó el modelo en memoria como publicado; la base de datos, no
        $this->servicio->publicar($borrador->refresh(), $this->admin);
        $evento = Audit::where('auditable_type', EncuestaVersion::class)->where('auditable_id', $borrador->id)
            ->where('contexto->evento', 'publicar_encuesta')->sole();
        $this->assertSame(['utilidad'], $evento->contexto['codigos_desaparecidos'], 'Los códigos son los de la vigente que se retiró.');
        $this->assertSame(EstadoVersion::Retirada, $v1->fresh()->estado);
    }

    /** Previsualizar hoja: un PDF de una página con el folio de muestra. */
    #[Test]
    public function previsualizar_la_hoja(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(ViewEncuestaVersion::class, ['record' => EncuestaVersion::vigente()->sole()->getRouteKey()])
            ->callAction('previsualizar')
            ->assertFileDownloaded('encuesta-satisfaccion-v1-muestra.pdf');
    }

    /**
     * Preguntas de una versión en el formato de VersionService::guardar().
     *
     * @return list<array{codigo: string, tipo: string, texto: string, ayuda: string|null, opciones: list<array{valor: string, etiqueta: string}>|null}>
     */
    private function preguntasDe(EncuestaVersion $version): array
    {
        return $version->preguntas()->get()->map(fn (EncuestaPregunta $p) => [
            'codigo' => $p->codigo,
            'tipo' => $p->tipo->value,
            'texto' => $p->texto,
            'ayuda' => $p->ayuda,
            'opciones' => $p->opciones,
        ])->all();
    }
}
