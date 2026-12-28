<?php

namespace Tests\Feature\Municipios;

use App\Municipios\Madrid\Territorio\RepartoBarriosCss;
use App\Services\Municipios\Carga\CodigosPaquete;
use App\Services\Municipios\PaqueteMunicipal;
use App\Services\Municipios\Validacion\ValidadorPaquete;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Modules\Centro\Models\AmbitoTerritorial;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\AmbitoTerritorialService;
use Modules\Organizacion\Models\Barrio;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Symfony\Component\Yaml\Yaml;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * Ámbitos de los CSS de Madrid con el criterio provisional por barrios (DS-2026-12-26-06). El mundo
 * que asigna por domicilio con ellos está en `DemoCiamTest` (TF-ASG-39 y 40).
 */
class AmbitosCssTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    private const FICHERO = 'centros/ambitos.yaml';

    /** TF-ASG-35 — Un solo CSS se queda con todos los barrios; varios se los reparten en tramos por orden alfabético. */
    #[Test]
    public function tf_asg_35_reparto_de_los_barrios_de_un_distrito(): void
    {
        $fila = fn (string $codigo, string $nombre): array => ['codigo' => $codigo, 'nombre' => $nombre];
        $barrios = [$fila('995', 'zurbano'), $fila('991', 'Ébano'), $fila('994', 'Delicias'), $fila('993', 'Faro'), $fila('992', 'Faro'), $fila('996', 'Águilas'), $fila('997', 'Bosque')];
        $codigos = fn (array $css): array => array_map(
            fn (array $r) => [$r['centro']['codigo'], array_column($r['barrios'], 'codigo')],
            app(RepartoBarriosCss::class)->repartir($css, $barrios),
        );

        // Águilas, Bosque, Delicias, Ébano, Faro (992), Faro (993), zurbano: sin acentos ni mayúsculas; a igual nombre, por código
        $orden = ['996', '997', '994', '991', '992', '993', '995'];
        $this->assertSame([['C1', $orden]], $codigos([$fila('C1', 'CSS Único')]));

        // 7 barrios entre 3 CSS: 3, 2 y 2, con los CSS también por orden alfabético y a igual nombre por código
        $this->assertSame([
            ['C9', ['996', '997', '994']],
            ['C2', ['991', '992']],
            ['C3', ['993', '995']],
        ], $codigos([$fila('C3', 'Norte'), $fila('C2', 'Norte'), $fila('C9', 'África')]));
    }

    /** TF-ASG-36 — El fichero del paquete es el que genera el criterio: 40 CSS y cada barrio de Madrid una vez. */
    #[Test]
    public function tf_asg_36_el_fichero_del_paquete_sale_del_criterio(): void
    {
        $paquete = PaqueteMunicipal::porSlug('madrid');
        $ambitos = $paquete->yaml(self::FICHERO)['ambitos'];

        $this->assertSame(
            array_map(fn (array $a) => ['centro' => $a['centro'], 'tipo' => 'barrios', 'barrios' => $a['barrios']], app(RepartoBarriosCss::class)->delPaquete($paquete)),
            $ambitos,
            'Regenera el fichero con: php artisan madrid:ambitos:generar',
        );
        $this->assertCount(40, $ambitos);
        $this->assertEqualsCanonicalizing(array_column($paquete->csv('territorio/barrios.csv', ';'), 'codigo'), array_merge(...array_column($ambitos, 'barrios')));
        $this->assertStringContainsString('CRITERIO PROVISIONAL', (string) file_get_contents($paquete->ruta(self::FICHERO)));
    }

    /** TF-ASG-36 — Un CSS sin distrito detiene el reparto en vez de decidir por su cuenta [negativo]. */
    #[Test]
    public function tf_asg_36_un_css_sin_distrito_detiene_el_reparto(): void
    {
        $paquete = $this->copia(function (string $ruta): void {
            $datos = Yaml::parseFile($ruta.'/centros/centros.yaml');
            $i = array_search('css_general', array_column($datos['centros'], 'tipo_centro'), true);
            $datos['centros'][$i]['distrito_codigo'] = null;
            File::put($ruta.'/centros/centros.yaml', Yaml::dump($datos));
        });

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('no tiene distrito');
        app(RepartoBarriosCss::class)->delPaquete($paquete);
    }

    /** TF-ASG-37 — `vida:municipio:validar` rechaza un barrio en dos CSS, uno que no existe y un ámbito de otro tipo de centro [negativo]. */
    #[Test]
    public function tf_asg_37_la_validacion_detecta_solapes_y_referencias_rotas(): void
    {
        $paquete = $this->copia(function (string $ruta): void {
            $datos = Yaml::parseFile($ruta.'/'.self::FICHERO);
            $datos['ambitos'][1]['barrios'][] = $datos['ambitos'][0]['barrios'][0];
            $datos['ambitos'][2]['barrios'][] = '999';
            $datos['ambitos'][] = ['centro' => 'MAD-C-CIAM-PUENTE-VALLECAS', 'tipo' => 'barrios', 'barrios' => ['998']];
            File::put($ruta.'/'.self::FICHERO, Yaml::dump($datos));
        });
        $ambitos = $paquete->yaml(self::FICHERO)['ambitos'];

        $errores = array_map('strval', app(ValidadorPaquete::class)->validar($paquete)->errores);

        $this->assertCount(4, $errores, implode("\n", $errores));
        $this->assertStringContainsString("el barrio {$ambitos[0]['barrios'][0]} ya está en el ámbito de {$ambitos[0]['centro']}", $errores[0]);
        $this->assertStringContainsString('el barrio 999 no está en territorio/barrios.csv', $errores[1]);
        $this->assertStringContainsString('que no admite ámbito (admite_ambito: true en centros/tipos_centro.yaml)', $errores[2]);
        $this->assertStringContainsString('el barrio 998 no está en territorio/barrios.csv', $errores[3]);
    }

    /**
     * TF-ASG-38 — La carga crea un ámbito por barrio, repetirla no cambia nada y un ámbito definido a
     * mano se respeta: se lista como distinto y no se le quita ni se le añade nada [negativo].
     */
    #[Test]
    public function tf_asg_38_la_carga_solo_crea_y_es_idempotente(): void
    {
        $modulos = ['organizacion', 'territorio', 'tipos_centro', 'centros'];
        $this->cargarPaqueteMadrid($modulos);
        $ambitos = PaqueteMunicipal::porSlug('madrid')->yaml(self::FICHERO)['ambitos'];
        $centro = fn (int $i): Centro => Centro::findOrFail(app(CodigosPaquete::class)->id('madrid', 'centro', $ambitos[$i]['centro']));

        // Dado un CSS con un ámbito a mano: un barrio que el paquete da a otro CSS
        $ajeno = Barrio::where('codigo', $ambitos[1]['barrios'][0])->firstOrFail();
        app(AmbitoTerritorialService::class)->definir($centro(0), 'barrios', [$ajeno->id]);

        $informe = $this->cargarPaqueteMadrid(['ambitos'])->modulos()['ambitos'];

        $this->assertSame([$ajeno->id], $centro(0)->ambitosTeritoriales()->pluck('referencia_id')->all());
        $this->assertCount(1, $informe['distintos']);
        $this->assertCount(1, $informe['omitidos'], 'El barrio que ya tiene el primero no se duplica');
        $this->assertCount(39, $informe['creados']);
        $this->assertSame(Barrio::count() - count($ambitos[0]['barrios']), AmbitoTerritorial::count());

        $antes = DB::table('ambitos_territoriales')->orderBy('id')->get()->toArray();
        $repetida = $this->cargarPaqueteMadrid(['ambitos'])->modulos()['ambitos'];
        $this->assertSame([], $repetida['creados']);
        $this->assertSame(40, $repetida['existentes']);
        $this->assertEquals($antes, DB::table('ambitos_territoriales')->orderBy('id')->get()->toArray());
    }

    /** TF-ASG-41 — Qué tipos admiten ámbito lo dice el paquete: vale con cualquier código de tipo de centro. */
    #[Test]
    public function tf_asg_41_el_paquete_dice_que_tipos_admiten_ambito(): void
    {
        $this->assertSame([], $this->erroresConTipoPropio(['admite_ambito' => true]));
    }

    /** TF-ASG-42 — Sin `admite_ambito`, el ámbito se rechaza; y si no es booleano, también el tipo [negativo]. */
    #[Test]
    public function tf_asg_42_un_tipo_sin_admite_ambito(): void
    {
        $sinAtributo = $this->erroresConTipoPropio([]);
        $this->assertCount(1, $sinAtributo, implode("\n", $sinAtributo));
        $this->assertStringContainsString('es de tipo «servicios_sociales», que no admite ámbito', $sinAtributo[0]);

        $noBooleano = $this->erroresConTipoPropio(['admite_ambito' => 'si']);
        $this->assertCount(2, $noBooleano, implode("\n", $noBooleano));
        $this->assertStringContainsString('centros/tipos_centro.yaml', $noBooleano[0]);
        $this->assertStringContainsString('admite_ambito', $noBooleano[0]);
    }

    /**
     * Errores en `centros/` de un paquete con un solo centro, de un tipo `servicios_sociales`, y su ámbito.
     *
     * @param array<string, mixed> $atributos Del tipo de centro
     *
     * @return list<string>
     */
    private function erroresConTipoPropio(array $atributos): array
    {
        $paquete = $this->copia(function (string $ruta) use ($atributos): void {
            $escribir = fn (string $fichero, array $datos) => File::put("{$ruta}/centros/{$fichero}.yaml", Yaml::dump($datos, 4));
            $escribir('tipos_centro', ['tipos_centro' => [['codigo' => 'servicios_sociales', 'nombre' => 'Servicios sociales', 'siglas' => 'SS', ...$atributos]]]);
            $escribir('centros', ['centros' => [['codigo' => 'C1', 'nombre' => 'Centro Uno', 'tipo_centro' => 'servicios_sociales']]]);
            $escribir('ambitos', ['ambitos' => [['centro' => 'C1', 'tipo' => 'barrios', 'barrios' => ['011']]]]);
        });

        // El resto del paquete de Madrid sí nombra los tipos de centro que aquí se han quitado
        return array_values(array_filter(
            array_map('strval', app(ValidadorPaquete::class)->validar($paquete)->errores),
            fn (string $error) => str_starts_with($error, 'centros/'),
        ));
    }

    /** @param callable(string): void $cambiar Recibe la carpeta de la copia del paquete de Madrid */
    private function copia(callable $cambiar): PaqueteMunicipal
    {
        $ruta = $this->carpetaTemporalDeTest('paquete-ambitos');
        File::copyDirectory(PaqueteMunicipal::porSlug('madrid')->directorio, $ruta);
        $cambiar($ruta);

        return PaqueteMunicipal::desde($ruta, 'madrid');
    }
}
