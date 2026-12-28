<?php

namespace Tests\Feature\Municipios;

use App\Models\UnidadOrganizativa;
use App\Services\Municipios\PaqueteMunicipal;
use App\Services\Municipios\Validacion\ValidadorPaquete;
use Database\Seeders\DatosInicialesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\TipoCentro;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

/**
 * Tipo de centro nuevo del paquete de Madrid: Centro Municipal de Mayores (separación del municipio
 * de Madrid, tarea 2.10). Es un tipo más del paquete, no una lista fija del núcleo.
 */
class CentrosMayoresTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TF-MUN-26 — La instalación general más `vida:municipio:cargar madrid` crea el tipo
     * `centro_mayores` (CMM) y sus 94 centros, cada uno colgado del departamento de servicios
     * sociales de su distrito; una segunda carga no cambia nada.
     */
    #[Test]
    public function tf_mun_26_el_paquete_carga_los_centros_de_mayores(): void
    {
        $this->seed(DatosInicialesSeeder::class);

        $this->artisan('vida:municipio:cargar', ['slug' => 'madrid'])->assertExitCode(0);

        $tipo = TipoCentro::where('codigo', 'centro_mayores')->sole();
        $this->assertSame('CMM', $tipo->siglas);
        $this->assertSame('Centro Municipal de Mayores', $tipo->nombre);

        $centros = Centro::where('tipo_centro_id', $tipo->id)->with('unidadOrganizativa')->get();
        $this->assertCount(94, $centros);
        $uoDelPaquete = DB::table('municipio_paquete_codigos')->where('slug', 'madrid')->where('entidad', 'uo')->pluck('registro_id', 'codigo');
        /** @var list<array{nombre: string, tipo_centro: string, uo: string}> $delPaquete */
        $delPaquete = Yaml::parseFile(database_path('municipios/madrid/centros/centros.yaml'))['centros'];
        $previstas = collect($delPaquete)
            ->where('tipo_centro', 'centro_mayores')
            ->mapWithKeys(fn (array $centro) => [$centro['nombre'] => $uoDelPaquete[$centro['uo']]]);
        foreach ($centros as $centro) {
            // La UO del centro es la instrumental (RN-14), hija de la UO que el paquete le da
            $this->assertSame($previstas[$centro->nombre], $centro->unidadOrganizativa->parent_id, $centro->nombre);
        }
        $departamentos = UnidadOrganizativa::whereIn('id', $centros->pluck('unidadOrganizativa.parent_id')->unique())->pluck('nombre');
        $this->assertCount(21, $departamentos);
        foreach ($departamentos as $departamento) {
            $this->assertStringStartsWith('Departamento de Servicios Sociales del Distrito de ', $departamento);
        }

        // TF-MUN-32 — El tipo de numeración, según la equivalencia del paquete (DS-2026-12-28-07); «T» se queda sin él
        $numeraciones = DB::table('centros')->selectRaw('tipo_numeracion, count(*) as total')->groupBy('tipo_numeracion')->pluck('total', 'tipo_numeracion');
        $this->assertSame(['numero'], $numeraciones->keys()->filter()->values()->all());
        $this->assertSame(284, $numeraciones['numero']);
        $this->assertNull(Centro::where('nombre', "Centro de Día Municipal 'Santa Engracia'")->sole()->tipo_numeracion);

        // Una segunda carga no cambia nada
        $antes = $this->huella();
        $this->artisan('vida:municipio:cargar', ['slug' => 'madrid'])->assertExitCode(0);
        $this->assertSame($antes, $this->huella());
    }

    /** TF-MUN-33 — Una equivalencia a un tipo de numeración que no existe no valida. [negativo] */
    #[Test]
    public function tf_mun_33_equivalencia_de_numeracion_desconocida(): void
    {
        $copia = $this->carpetaTemporalDeTest('paquete_numeracion');
        File::deleteDirectory($copia);
        File::copyDirectory(database_path('municipios/madrid'), $copia);
        $ruta = "{$copia}/centros/centros.yaml";
        File::put($ruta, str_replace('  V: numero', '  V: portal', File::get($ruta)));

        try {
            $errores = app(ValidadorPaquete::class)->validar(PaqueteMunicipal::desde($copia, 'madrid'))->errores;

            $this->assertCount(1, $errores);
            $this->assertStringContainsString('tipos_numeracion.V', (string) $errores[0]);
        } finally {
            File::deleteDirectory($copia);
        }
    }

    /**
     * TF-MUN-26 — Un paquete con centros `centro_mayores` sin ese tipo en `tipos_centro.yaml` no
     * valida. [negativo: sin el tipo en el paquete, la carga del primer caso no se haría]
     */
    #[Test]
    public function tf_mun_26_sin_el_tipo_los_centros_de_mayores_no_validan(): void
    {
        $copia = $this->carpetaTemporalDeTest('paquete_sin_cmm');
        File::deleteDirectory($copia);
        File::copyDirectory(database_path('municipios/madrid'), $copia);
        $tipos = Yaml::parseFile($copia.'/centros/tipos_centro.yaml');
        $tipos['tipos_centro'] = array_values(array_filter($tipos['tipos_centro'], fn (array $tipo) => $tipo['codigo'] !== 'centro_mayores'));
        File::put($copia.'/centros/tipos_centro.yaml', Yaml::dump($tipos, 4));

        try {
            $resultado = app(ValidadorPaquete::class)->validar(PaqueteMunicipal::desde($copia, 'madrid'));

            $this->assertFalse($resultado->valido());
            $sinTipo = array_filter($resultado->errores, fn ($error) => str_contains((string) $error, '«centro_mayores» no está en centros/tipos_centro.yaml'));
            $this->assertCount(94, $sinTipo);
            $this->artisan('vida:municipio:validar', ['slug' => 'madrid', '--ruta' => $copia])->assertExitCode(1);
        } finally {
            File::deleteDirectory($copia);
        }
    }

    /** @return array<string, list<string>> Huella de cada fila de lo que carga el paquete. */
    private function huella(): array
    {
        $huella = [];
        foreach (['tipos_centro', 'centros', 'unidades_organizativas', 'denominaciones', 'catalogos_sistema'] as $tabla) {
            $huella[$tabla] = array_map(fn (object $fila) => (string) $fila->h, DB::select("select md5(t::text) as h from \"{$tabla}\" t order by 1"));
        }

        return $huella;
    }
}
