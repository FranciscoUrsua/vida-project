<?php

namespace Tests\Feature\Municipios;

use App\Models\CatalogoSistema;
use App\Services\Municipios\Carga\CargadorPaquete;
use App\Services\Municipios\PaqueteMunicipal;
use Illuminate\Database\Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use Modules\Centro\Models\TipoCentro;
use Modules\Intervencion\Database\Seeders\AreasEncargoSeeder;
use Modules\Intervencion\Models\AreaEncargo;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Prestaciones\Models\Prestacion;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * Los módulos del paquete municipal fallan, sin dejar nada a medias, cuando les falta una
 * dependencia, y `AreasEncargoSeeder` avisa de las fichas que no encuentra (separación del
 * municipio, tareas 1.4 y 2.4).
 */
class FallosSeedersMunicipalesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TF-MUN-04 — Sin su dependencia, cada módulo del paquete falla nombrándola y no crea nada: los
     * tipos de centro sin UO, los tipos de plan sin `css_general` y las prestaciones sin sus tipos de
     * centro (antes, sus seeders; desde la tarea 2.4, el cargador con `--solo`). [negativo]
     */
    #[Test]
    public function tf_mun_04_sin_dependencia_falla_y_no_deja_nada(): void
    {
        // Dado una base sin UO, cuando se cargan los tipos de centro
        $this->assertFallaNombrando(['tipos_centro'], 'UO');
        // Entonces no se crea ningún tipo de centro, ni su clave del catálogo
        $this->assertSame(0, TipoCentro::count());
        $this->assertFalse(CatalogoSistema::where('grupo', 'centro.tipo')->exists());

        // Dado que no existe el tipo de centro `css_general`, cuando se cargan los tipos de plan
        $this->assertFallaNombrando(['tipos_plan'], 'css_general');
        // Entonces no se crea ningún tipo de plan
        $this->assertSame(0, TipoPlan::count());

        // Dado que no existe ningún tipo de centro, cuando se cargan las prestaciones de la guía
        $this->assertFallaNombrando(['prestaciones'], 'tipo de centro');
        // Entonces no se crea ninguna prestación ni ninguna categoría
        $this->assertSame(0, Prestacion::withTrashed()->count());
        $this->assertFalse(CatalogoSistema::where('grupo', 'prestacion.categoria')->exists());
    }

    /** TF-MUN-05 — Sin sus fichas, `AreasEncargoSeeder` crea las áreas y avisa de cada ficha que falta. [negativo] */
    #[Test]
    public function tf_mun_05_areas_encargo_avisa_de_las_fichas_que_faltan(): void
    {
        $avisos = [];
        Log::listen(function (MessageLogged $e) use (&$avisos) {
            if ($e->level === 'warning') {
                $avisos[] = $e->message;
            }
        });

        // Dado una base sin fichas de valoración, cuando se lanzan las áreas del encargo
        $this->sembrar(AreasEncargoSeeder::class);

        // Entonces se crean las tres áreas
        $this->assertEqualsCanonicalizing(['juridica', 'psicologica', 'formativa'], AreaEncargo::pluck('codigo')->all());
        // Y el aviso nombra cada ficha que no encuentra
        foreach (['Situación de vivienda', 'Situación económica', 'Valoración social libre'] as $ficha) {
            $this->assertCount(1, array_filter($avisos, fn (string $m) => str_contains($m, "«{$ficha}»")), "Sin aviso de la ficha {$ficha}.");
        }
    }

    /** @param class-string<Seeder> $seeder */
    private function sembrar(string $seeder): void
    {
        app($seeder)->setContainer(app())->__invoke();
    }

    /** @param list<string> $modulos */
    private function assertFallaNombrando(array $modulos, string $falta): void
    {
        $mensaje = null;
        try {
            app(CargadorPaquete::class)->cargar(PaqueteMunicipal::porSlug('madrid'), $modulos);
        } catch (RuntimeException $e) {
            $mensaje = $e->getMessage();
        }
        $this->assertNotNull($mensaje, implode(', ', $modulos).' no falla aunque falta: '.$falta);
        $this->assertStringContainsString($falta, $mensaje);
    }
}
