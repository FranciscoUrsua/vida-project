<?php

namespace Tests\Feature\Municipios;

use App\Municipios\Madrid\Territorio\TraductorTerritorioMadrid;
use App\Services\Municipios\Carga\CargadorPaquete;
use App\Services\Municipios\PaqueteMunicipal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Modules\Organizacion\Models\Barrio;
use Modules\Organizacion\Models\SeccionCensal;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * El territorio del paquete se carga con las columnas del proyecto, sin reglas de Madrid
 * (separación del municipio de Madrid, tarea 3.2).
 */
class TerritorioPaqueteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TF-MUN-18 — Un municipio de un solo distrito con barrios de número de dos cifras se carga con
     * los códigos tal cual. [negativo: con la regla de Madrid `substr($codigo, 2)` los barrios
     * quedan con el número 0 y 1, y el test falla]
     */
    #[Test]
    public function tf_mun_18_el_territorio_se_carga_con_los_codigos_tal_cual(): void
    {
        // Dado un paquete con el distrito 01, los barrios 110 y 111 (números 10 y 11) y tres secciones
        $paquete = PaqueteMunicipal::desde(base_path('tests/fixtures/municipios/un_distrito'), 'un_distrito');

        // Cuando se carga
        $resultado = app(CargadorPaquete::class)->cargar($paquete);

        // Entonces valida y deja los códigos del fichero
        $this->assertSame([], array_map('strval', $resultado['validacion']->errores));
        $this->assertSame(
            ['110' => '10', '111' => '11'],
            Barrio::orderBy('codigo')->pluck('codigo_en_distrito', 'codigo')->all(),
        );
        $this->assertSame(
            ['9999801001' => '1', '9999801002' => '2', '9999801003' => '3'],
            SeccionCensal::orderBy('codigo_ine')->pluck('codigo_en_distrito', 'codigo_ine')->all(),
        );
        $this->assertSame('111', SeccionCensal::where('codigo_ine', '9999801003')->sole()->barrio?->codigo);
    }

    /**
     * Los CSV del paquete de Madrid son los que escribe `madrid:territorio:traducir` desde las
     * fuentes del Ayuntamiento: si alguien edita uno a mano o cambia la fuente sin traducir, falla.
     */
    #[Test]
    public function los_csv_de_madrid_son_la_traduccion_de_sus_fuentes(): void
    {
        $paquete = PaqueteMunicipal::porSlug('madrid');
        $traductor = app(TraductorTerritorioMadrid::class);

        $this->assertSame($traductor->barrios($paquete), $paquete->csv('territorio/barrios.csv', ';'));
        $this->assertSame($traductor->secciones($paquete), $paquete->csv('territorio/secciones_censales.csv', ';'));
    }

    /** TF-MUN-18 [negativo] — Un CSV con las cabeceras del Ayuntamiento, y no las del proyecto, no valida. */
    #[Test]
    public function tf_mun_18_las_cabeceras_de_otro_formato_no_validan(): void
    {
        $copia = $this->carpetaTemporalDeTest('paquete_cabeceras_nativas');
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($copia));
        File::copyDirectory(base_path('tests/fixtures/municipios/un_distrito'), $copia);
        file_put_contents($copia.'/territorio/barrios.csv', "CODDIS;NOMDIS;COD_BAR;NOMBRE\n1;Distrito único;110;Barrio del Río\n");

        $resultado = app(CargadorPaquete::class)->cargar(PaqueteMunicipal::desde($copia, 'un_distrito'));

        $this->assertNull($resultado['informe']);
        $this->assertContains(
            'territorio/barrios.csv · cabecera: las columnas tienen que ser codigo;codigo_distrito;codigo_en_distrito;nombre (separadas por «;»)',
            array_map('strval', $resultado['validacion']->errores),
        );
        $this->assertSame(0, Barrio::count());
    }
}
