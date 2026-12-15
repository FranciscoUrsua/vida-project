<?php

namespace Tests\Feature\Municipios;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Organizacion\Models\Configuracion;
use Modules\Organizacion\Services\ConfiguracionService;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\Support\FicheroCallejeroDePrueba as Fichero;
use Tests\TestCase;

/**
 * La importación semanal del callejero solo corre donde se geocodifica con el callejero y el paquete
 * cargado declara un importador (separación del municipio de Madrid, tarea 3.6, TER-9 y TER-11).
 */
class ImportacionCallejeroProgramadaTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    /**
     * TF-MUN-22 — Con `geocoder.proveedor = ninguno`, o sin importador declarado, el evento
     * `callejero:importar` no pasa sus filtros; con Madrid cargado y `proveedor = callejero`, sí.
     * [negativo: sin el `when`, el primer caso pasa los filtros y el test falla]
     */
    #[Test]
    public function tf_mun_22_la_importacion_semanal_solo_corre_con_callejero_e_importador(): void
    {
        $configuracion = app(ConfiguracionService::class);

        // Sin paquete cargado y con el callejero como proveedor: no hay importador
        $configuracion->set('geocoder.proveedor', 'callejero');
        $this->assertFalse($this->evento()->filtersPass($this->app), 'Sin paquete cargado');

        // Con Madrid cargado pero sin geocodificar con el callejero
        Fichero::declararPaqueteMadrid();
        $configuracion->set('geocoder.proveedor', 'ninguno');
        $this->assertFalse($this->evento()->filtersPass($this->app), 'Con proveedor ninguno');

        // Con Madrid cargado y el callejero como proveedor
        $configuracion->set('geocoder.proveedor', 'callejero');
        $this->assertTrue($this->evento()->filtersPass($this->app), 'Con Madrid y el callejero');
    }

    /**
     * TF-MUN-22 (TER-11) — Cargar un paquete que declara el geocodificador `callejero` crea la clave
     * `geocoder.proveedor` si no existe, con una descripción sin el nombre del municipio, y no la
     * cambia si existe.
     */
    #[Test]
    public function tf_mun_22_el_paquete_crea_el_proveedor_sin_cambiar_el_que_haya(): void
    {
        $this->cargarPaqueteMadrid(['configuracion']);

        $clave = Configuracion::where('clave', 'geocoder.proveedor')->sole();
        $this->assertSame('callejero', $clave->valor);
        $this->assertStringNotContainsStringIgnoringCase('madrid', (string) $clave->descripcion);

        $clave->update(['valor' => 'ninguno']);
        $informe = $this->cargarPaqueteMadrid(['configuracion']);

        $this->assertSame('ninguno', Configuracion::where('clave', 'geocoder.proveedor')->value('valor'));
        $this->assertContains('geocoder.proveedor (valor)', $informe->modulos()['configuracion']['distintos']);
    }

    private function evento(): Event
    {
        $eventos = array_filter(
            $this->app->make(Schedule::class)->events(),
            fn (Event $evento) => str_contains((string) $evento->command, 'callejero:importar'),
        );
        $this->assertCount(1, $eventos);

        return array_values($eventos)[0];
    }
}
