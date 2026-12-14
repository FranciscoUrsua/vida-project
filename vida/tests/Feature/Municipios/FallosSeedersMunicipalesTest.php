<?php

namespace Tests\Feature\Municipios;

use App\Models\CatalogoSistema;
use Database\Seeders\Municipios\Madrid\CatalogoTiposCentroSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use Modules\Centro\Database\Seeders\TiposCentroSeeder;
use Modules\Centro\Models\TipoCentro;
use Modules\Intervencion\Database\Seeders\AreasEncargoSeeder;
use Modules\Intervencion\Database\Seeders\TipoPlanSeeder;
use Modules\Intervencion\Models\AreaEncargo;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Prestaciones\Database\Seeders\PrestacionesSeeder;
use Modules\Prestaciones\Models\Prestacion;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * Los seeders municipales fallan, sin dejar nada a medias, cuando les falta una dependencia, y
 * `AreasEncargoSeeder` avisa de las fichas que no encuentra (separación del municipio, tarea 1.4).
 */
class FallosSeedersMunicipalesTest extends TestCase
{
    use RefreshDatabase;

    /** TF-MUN-04 — Sin su dependencia, cada seeder falla nombrándola y no crea nada. [negativo] */
    #[Test]
    public function tf_mun_04_sin_dependencia_falla_y_no_deja_nada(): void
    {
        // Dado el catálogo `centro.tipo` y ninguna UO, cuando se lanzan los tipos de centro
        $this->sembrar(CatalogoTiposCentroSeeder::class);
        $this->assertFallaNombrando(TiposCentroSeeder::class, 'UO');
        // Entonces no se crea ningún tipo de centro
        $this->assertSame(0, TipoCentro::count());

        // Dado que no existe el tipo de centro `css_general`, cuando se lanzan los tipos de plan
        $planes = TipoPlan::count();
        $this->assertFallaNombrando(TipoPlanSeeder::class, 'css_general');
        // Entonces no se crea ningún tipo de plan
        $this->assertSame($planes, TipoPlan::count());

        // Dado que no existe ningún tipo de centro, cuando se lanzan las prestaciones de la guía
        $this->assertFallaNombrando(PrestacionesSeeder::class, 'tipo de centro');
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

    /** @param class-string<Seeder> $seeder */
    private function assertFallaNombrando(string $seeder, string $falta): void
    {
        $mensaje = null;
        try {
            $this->sembrar($seeder);
        } catch (RuntimeException $e) {
            $mensaje = $e->getMessage();
        }
        $this->assertNotNull($mensaje, class_basename($seeder).' no falla aunque falta: '.$falta);
        $this->assertStringContainsString($falta, $mensaje);
    }
}
