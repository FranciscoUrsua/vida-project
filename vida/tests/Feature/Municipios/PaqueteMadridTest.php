<?php

namespace Tests\Feature\Municipios;

use App\Services\Municipios\GuiaPrestaciones;
use App\Services\Municipios\PaqueteMunicipal;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * El paquete de Madrid conserva los datos de los que sale (separación del municipio, tarea 2.1).
 */
class PaqueteMadridTest extends TestCase
{
    /** La guía original, en la documentación: el paquete ya no la lleva (tarea 2.1). */
    private const GUIA_JSON = '../docs/referencia/prestaciones-guia-2026.json';

    /** Las prestaciones del CSV son, registro a registro y campo a campo, las de la Guía 2026 en JSON. [negativo] */
    #[Test]
    public function la_guia_en_csv_tiene_los_mismos_registros_que_el_json(): void
    {
        // Dado la guía en JSON
        $json = json_decode((string) file_get_contents(base_path(self::GUIA_JSON)), true, flags: JSON_THROW_ON_ERROR);

        // Cuando se leen los CSV del paquete
        $csv = GuiaPrestaciones::leer(PaqueteMunicipal::porSlug('madrid'));

        // Entonces las categorías y las prestaciones son las mismas, con los mismos tipos de valor
        $this->assertSame($json['categorias'], $csv['categorias']);
        $this->assertCount(113, $csv['prestaciones']);
        $columnas = array_keys($csv['prestaciones'][0]);
        foreach ($json['prestaciones'] as $i => $prestacion) {
            // 102 prestaciones no traen `unidad_tramitadora_tipo`: la columna admite null y no tiene valor
            // por defecto, así que la clave ausente y el null cargan lo mismo
            $esperada = array_merge(array_fill_keys($columnas, null), $prestacion);
            $this->assertSame($esperada, $csv['prestaciones'][$i], "La prestación {$prestacion['codigo']} no coincide.");
        }
    }
}
