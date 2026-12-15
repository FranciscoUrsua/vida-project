<?php

namespace Tests\Feature\Municipios;

use App\Services\Municipios\PaqueteMunicipal;
use App\Services\Municipios\Validacion\Hallazgo;
use App\Services\Municipios\Validacion\ValidadorPaquete;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * `vida:municipio:validar` (separación del municipio de Madrid, tarea 2.2): esquema y referencias
 * cruzadas de un paquete municipal, sin tocar la base de datos.
 */
class ValidarPaqueteTest extends TestCase
{
    private const FIXTURES = 'tests/fixtures/municipios/';

    /** TF-MUN-06 — El paquete `madrid` del repositorio valida sin errores. */
    #[Test]
    public function tf_mun_06_el_paquete_de_madrid_valida(): void
    {
        $resultado = app(ValidadorPaquete::class)->validar(PaqueteMunicipal::porSlug('madrid'));

        $this->assertSame([], array_map('strval', $resultado->errores));
        $this->artisan('vida:municipio:validar', ['slug' => 'madrid'])->assertExitCode(0);
    }

    /**
     * TF-MUN-24 — Un paquete parcial (sin centros, UO solo hasta la raíz, consentimiento de un centro
     * que no está en el paquete) valida con avisos; un centro de un tipo que no existe es un error.
     * [negativo: tratar los avisos como errores hace fallar el primer caso]
     */
    #[Test]
    public function tf_mun_24_un_paquete_parcial_valida_con_avisos(): void
    {
        $ruta = base_path(self::FIXTURES.'parcial');

        $resultado = app(ValidadorPaquete::class)->validar(PaqueteMunicipal::desde($ruta, 'parcial'));

        $this->assertTrue($resultado->valido(), implode("\n", array_map('strval', $resultado->errores)));
        $avisos = array_map(fn (Hallazgo $h) => $h->fichero, $resultado->avisos);
        $this->assertContains('centros/centros.yaml', $avisos);
        $this->assertContains('consentimientos/tipos.yaml', $avisos);
        $this->artisan('vida:municipio:validar', ['slug' => 'parcial', '--ruta' => $ruta])
            ->expectsOutputToContain('el centro VP-C-CSS-NORTE no está en el paquete')
            ->assertExitCode(0);

        // El mismo paquete con un centro de un tipo que no está en tipos_centro.yaml
        $copia = sys_get_temp_dir().'/vida-paquete-parcial-'.getmypid();
        File::deleteDirectory($copia);
        File::copyDirectory($ruta, $copia);
        File::put($copia.'/centros/centros.yaml', "centros:\n  - { codigo: VP-C-1, nombre: Centro de prueba, tipo_centro: tipo_inventado, uo: VP-UO-RAIZ }\n");

        try {
            $resultado = app(ValidadorPaquete::class)->validar(PaqueteMunicipal::desde($copia, 'parcial'));
            $this->assertFalse($resultado->valido());
            $this->assertStringContainsString('«tipo_inventado» no está en centros/tipos_centro.yaml', (string) $resultado->errores[0]);
            $this->artisan('vida:municipio:validar', ['slug' => 'parcial', '--ruta' => $copia])->assertExitCode(1);
        } finally {
            File::deleteDirectory($copia);
        }
    }

    /**
     * TF-MUN-07 — Un paquete roto da un error por cada fallo sembrado, con su fichero y su fila, y no
     * toca la base. [negativo: quitar una regla hace que su error no salga]
     */
    #[Test]
    public function tf_mun_07_un_paquete_roto_da_un_error_por_fallo(): void
    {
        $consultas = 0;
        DB::listen(function () use (&$consultas) {
            $consultas++;
        });
        // La clave `password` se siembra en una copia: escrita en el fixture, TF-AUT-20 la denuncia.
        $ruta = sys_get_temp_dir().'/vida-paquete-roto-'.getmypid();
        File::deleteDirectory($ruta);
        File::copyDirectory(base_path(self::FIXTURES.'roto'), $ruta);
        File::append($ruta.'/configuracion.yaml', "    password: no-va-aqui\n");
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($ruta));

        $resultado = app(ValidadorPaquete::class)->validar(PaqueteMunicipal::desde($ruta, 'roto'));

        $errores = array_map('strval', $resultado->errores);
        sort($errores);
        $this->assertSame([
            'configuracion.yaml · configuracion.0.password: ninguna clave puede llamarse password',
            'consentimientos/textos/uso_imagen.md: merge tag desconocido {{dni_titular}} (se conocen: titular_nombre, otorgante_nombre, propietario, fecha, municipio, entidad)',
            'municipio.yaml · codigo_ine: el código INE del municipio tiene 5 cifras',
            'prestaciones/prestaciones.csv · fila 3 (010200): el tipo de centro «centro_inventado» no está en centros/tipos_centro.yaml',
            'territorio/barrios.csv · fila 3: el barrio 071 es del distrito 07, que no está en territorio/distritos.csv',
        ], $errores);

        $this->artisan('vida:municipio:validar', ['slug' => 'roto', '--ruta' => $ruta])
            ->expectsOutputToContain('Paquete roto: 5 errores')
            ->assertExitCode(1);
        $this->assertSame(0, $consultas, 'La validación no consulta la base de datos');
    }
}
