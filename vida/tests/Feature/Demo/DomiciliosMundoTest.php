<?php

namespace Tests\Feature\Demo;

use Database\Seeders\Demo\DemoWorldLoader;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * El municipio y las calles de las personas de un mundo aditivo están en su YAML (`domicilios`), no
 * en el PHP del constructor (separación del municipio, tarea 4.8, CIAM-6).
 */
class DomiciliosMundoTest extends TestCase
{
    /** Las calles de «Prueba CIAM», en el orden de la antigua constante: los datos del mundo no cambian. */
    #[Test]
    public function el_mundo_ciam_declara_su_municipio_y_sus_calles_en_el_mismo_orden(): void
    {
        $domicilios = (new DemoWorldLoader)->load('demo_ciam')['domicilios'];

        $this->assertSame('Madrid', $domicilios['municipio']);
        $this->assertSame([
            ['Avenida', 'de la Albufera', '28038'], ['Calle', 'de Martínez de la Riva', '28018'],
            ['Calle', 'de Monte Igueldo', '28053'], ['Calle', 'de Peña Prieta', '28038'],
            ['Calle', 'del Puerto de Canfranc', '28038'], ['Calle', 'del Arroyo del Olivar', '28018'],
            ['Calle', 'de Sierra Carbonera', '28053'], ['Calle', 'de Picos de Europa', '28038'],
            ['Calle', 'de Villalobos', '28038'], ['Calle', 'de Pedro Laborde', '28038'],
            ['Avenida', 'de San Diego', '28053'], ['Calle', 'del Payaso Fofó', '28018'],
            ['Calle', 'de Carlos Martín Álvarez', '28018'], ['Calle', 'de Ramón Pérez de Ayala', '28038'],
        ], array_map(fn (array $c) => [$c['tipo_via'], $c['nombre_via'], $c['codigo_postal']], $domicilios['calles']));
    }

    /** [negativo] Un mundo aditivo con escenarios y sin `domicilios`, o sin calles, se rechaza. */
    #[Test]
    public function un_mundo_con_escenarios_sin_domicilios_se_rechaza(): void
    {
        $dir = sys_get_temp_dir().'/demo_domicilios_'.uniqid();
        mkdir($dir);
        $this->beforeApplicationDestroyed(fn () => $this->app->make('files')->deleteDirectory($dir));
        $base = <<<'YAML'
meta: { nombre: "Aditivo", descripcion: "Test" }
modo: aditivo
municipio: madrid
requiere: [organizacion, tipos_centro, centros]
etiqueta: TEST_%s
tipo_plan: p1
existentes:
  centros:
    - { id: c1, buscar_por: { nombre: "Centro de prueba" } }
  tipos_plan:
    - { id: p1, buscar_por: { slug: pia } }
  cargos:
    - { id: ts, buscar_por: { nombre: "Trabajador/a Social" } }
profesionales:
  - { login: a@test.es, nombre: Ana, apellido1: Test, centro: c1, cargo: ts, roles: [intervencion] }
escenarios:
  - { profesional: a@test.es, ciudadanos: [{ escenario: ciam_pia_activa, cantidad: 1 }] }
%s
YAML;
        file_put_contents("{$dir}/sin_domicilios.yaml", sprintf($base, 'SIN_DOMICILIOS', ''));
        file_put_contents("{$dir}/sin_calles.yaml", sprintf($base, 'SIN_CALLES', 'domicilios: { municipio: Villaejemplo, calles: [] }'));
        file_put_contents("{$dir}/con_domicilios.yaml", sprintf($base, 'CON_DOMICILIOS', "domicilios:\n  municipio: Villaejemplo\n  calles:\n    - { tipo_via: Calle, nombre_via: Mayor, codigo_postal: '99001' }"));
        $loader = new DemoWorldLoader($dir);

        foreach (['sin_domicilios', 'sin_calles'] as $mundo) {
            try {
                $loader->load($mundo);
                $this->fail("El mundo '{$mundo}' debe rechazarse.");
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString("La clave 'domicilios' es obligatoria", $e->getMessage(), $mundo);
            }
        }

        $this->assertSame('Villaejemplo', $loader->load('con_domicilios')['domicilios']['municipio']);
    }
}
