<?php

namespace Modules\Comunitaria\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Comunitaria\Http\Livewire\DirectorioPage;
use Modules\Comunitaria\Http\Livewire\FichaPage;
use Modules\Comunitaria\Tests\Concerns\ComunitariaTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Reglas del directorio en un solo sitio (informe de calidad del 2026-12-02, hallazgo 6).
 *
 * @see docs/instrucciones-cli/grok/2026-12-calidad-informe-02-dic.md tarea 1
 */
class ReglasDirectorioTest extends TestCase
{
    use ComunitariaTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarComunitaria();
    }

    /**
     * Los cuatro formularios del directorio, cada uno listo para validar con el nombre y el correo dados.
     * Recorrerlos todos es el [negativo]: si uno vuelve a escribir sus reglas y se aparta, este test lo ve.
     *
     * @return array<string, array{0: callable(string, string): Testable<covariant \Livewire\Component>, 1: string}>
     */
    private function formularios(): array
    {
        $ficha = fn (string $modal, string $nombre, string $correo) => Livewire::actingAs($this->psicologaVallecas)
            ->test(FichaPage::class, ['tipo' => 'espacio', 'id' => $this->mesaIgualdad->id])
            ->call('abrir', $modal)
            ->set('form.nombre', $nombre)
            ->set('form.email', $correo);

        $alta = fn (string $tipo, array $extra) => fn (string $nombre, string $correo) => Livewire::actingAs($this->psicologaVallecas)
            ->test(DirectorioPage::class)
            ->call('abrirAlta', $tipo)
            ->set('datos', $extra + ['ambito_tipo' => '', 'nombre' => $nombre, 'email' => $correo]);

        return [
            'ficha, contacto' => [fn ($n, $c) => $ficha('contacto', $n, $c)->call('guardarContacto'), 'form.'],
            'ficha, datos' => [fn ($n, $c) => $ficha('datos', $n, $c)->call('guardarDatos'), 'form.'],
            'alta, espacio' => [fn ($n, $c) => $alta('espacio', ['tipo_espacio' => 'mesa'])($n, $c)->call('siguiente'), 'datos.'],
            'alta, entidad' => [fn ($n, $c) => $alta('entidad', ['tipo_entidad' => 'asociacion', 'sector' => 'salud'])($n, $c)->call('siguiente'), 'datos.'],
            'alta, contacto' => [fn ($n, $c) => Livewire::actingAs($this->psicologaVallecas)
                ->test(DirectorioPage::class)
                ->call('abrirAlta', 'espacio')
                ->set('contacto', ['nombre' => $n, 'email' => $c])
                ->call('guardarAlta'), 'contacto.'],
        ];
    }

    /** TF-QC-01 — Nombre vacío, nombre de más de 255 caracteres y correo inválido se rechazan igual en todos los formularios; uno válido pasa. [negativo] */
    #[Test]
    public function tf_qc_01_mismas_reglas_en_los_formularios_del_directorio(): void
    {
        foreach ($this->formularios() as $sitio => [$enviar, $prefijo]) {
            $enviar('', 'ana@example.org')->assertHasErrors([$prefijo.'nombre' => 'required']);
            $enviar(str_repeat('a', 256), 'ana@example.org')->assertHasErrors([$prefijo.'nombre' => 'max']);
            $enviar('Ana', 'no-es-correo')->assertHasErrors([$prefijo.'email' => 'email']);
            $enviar('Ana', 'ana@example.org')->assertHasNoErrors([$prefijo.'nombre', $prefijo.'email']);
        }
    }

    /** TF-QC-01 — El alta exige el tipo (y el sector en la entidad), con los nombres de atributo de siempre. */
    #[Test]
    public function tf_qc_01_alta_exige_tipo_y_sector(): void
    {
        $espacio = Livewire::actingAs($this->psicologaVallecas)->test(DirectorioPage::class)
            ->call('abrirAlta', 'espacio')->set('datos', ['ambito_tipo' => '', 'nombre' => 'X'])->call('siguiente')
            ->assertHasErrors(['datos.tipo_espacio' => 'required']);
        $this->assertStringContainsString('tipo de espacio', $espacio->errors()->first('datos.tipo_espacio'));

        Livewire::actingAs($this->psicologaVallecas)->test(DirectorioPage::class)
            ->call('abrirAlta', 'entidad')->set('datos', ['ambito_tipo' => '', 'nombre' => 'X'])->call('siguiente')
            ->assertHasErrors(['datos.tipo_entidad' => 'required', 'datos.sector' => 'required']);

        $contacto = Livewire::actingAs($this->psicologaVallecas)->test(DirectorioPage::class)
            ->call('abrirAlta', 'espacio')->set('contacto', ['nombre' => ''])->call('guardarAlta');
        $this->assertStringContainsString('nombre del contacto', $contacto->errors()->first('contacto.nombre'));
    }
}
