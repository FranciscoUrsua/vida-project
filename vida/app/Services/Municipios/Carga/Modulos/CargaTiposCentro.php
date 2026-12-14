<?php

namespace App\Services\Municipios\Carga\Modulos;

use App\Models\CatalogoSistema;
use App\Models\UnidadOrganizativa;
use App\Services\Municipios\Carga\CodigosPaquete;
use App\Services\Municipios\Carga\InformeCarga;
use App\Services\Municipios\PaqueteMunicipal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\TipoCentro;
use Modules\Centro\Support\MigracionTipoCentro;
use RuntimeException;

/**
 * Tipos de centro, con su denominación y su clave del catálogo `centro.tipo`, como los crea
 * `MigracionTipoCentro`. La UO funcional se busca por nombre (en la base o entre las UO del paquete,
 * por su nombre o su `alias_repo`); si no existe, el tipo cuelga de la UO raíz y el informe lo dice.
 */
class CargaTiposCentro implements ModuloPaquete
{
    use ComparaConPaquete;

    public const MODULO = 'tipos_centro';

    public function __construct(private readonly CodigosPaquete $codigos) {}

    public function cargar(PaqueteMunicipal $paquete, InformeCarga $informe): void
    {
        if (! $paquete->existe('centros/tipos_centro.yaml')) {
            return;
        }
        $hoy = Carbon::today()->toDateString();

        foreach ($paquete->yaml('centros/tipos_centro.yaml')['tipos_centro'] ?? [] as $tipo) {
            CatalogoSistema::firstOrCreate(
                ['grupo' => 'centro.tipo', 'clave' => $tipo['codigo']],
                ['etiqueta' => $tipo['nombre'], 'orden' => $tipo['orden'] ?? 0, 'activo' => true],
            );

            $config = array_merge(MigracionTipoCentro::CONFIGURACION_COMUN, $tipo['configuracion'] ?? []);
            $uoFuncional = isset($tipo['uo_funcional']) ? $this->uoPorNombre($paquete, $tipo['uo_funcional']) : null;
            $existente = TipoCentro::where('codigo', $tipo['codigo'])->first();

            if ($existente !== null) {
                $informe->existente(self::MODULO);
                $esperado = ['nombre' => $tipo['nombre'], 'siglas' => $tipo['siglas'], ...$config];
                if ($uoFuncional !== null) {
                    $esperado['unidad_organizativa_id'] = $uoFuncional;
                }
                $diferencias = $this->diferencias($esperado, $existente->only(array_keys($esperado)));
                if ($diferencias !== []) {
                    $informe->distinto(self::MODULO, "tipo de centro {$tipo['codigo']}", $diferencias);
                }

                continue;
            }

            if ($uoFuncional === null) {
                $uoFuncional = UnidadOrganizativa::whereNull('parent_id')->orderBy('id')->value('id')
                    ?? throw new RuntimeException("No hay ninguna UO de la que colgar el tipo de centro «{$tipo['codigo']}»: carga antes la organización.");
                if (isset($tipo['uo_funcional'])) {
                    $informe->aviso(self::MODULO, "tipo de centro {$tipo['codigo']}: no existe la UO funcional «{$tipo['uo_funcional']}»; cuelga de la UO raíz");
                }
            }

            $tipoId = DB::table('tipos_centro')->insertGetId([
                ...$config,
                'codigo' => $tipo['codigo'],
                'nombre' => $tipo['nombre'],
                'siglas' => $tipo['siglas'],
                'unidad_organizativa_id' => $uoFuncional,
                'activo' => true,
                'fecha_alta' => $hoy,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('denominaciones')->insert([
                'denominable_type' => TipoCentro::class,
                'denominable_id' => $tipoId,
                'nombre' => $tipo['nombre'],
                'nombre_corto' => $tipo['siglas'],
                'vigente_desde' => $hoy,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $informe->creado(self::MODULO, "tipo de centro {$tipo['codigo']}");
        }
    }

    private function uoPorNombre(PaqueteMunicipal $paquete, string $nombre): ?int
    {
        $id = UnidadOrganizativa::where('nombre', $nombre)->orderBy('id')->value('id');
        if ($id !== null) {
            return (int) $id;
        }
        if (! $paquete->existe('organizacion/uo.yaml')) {
            return null;
        }
        foreach ($paquete->yaml('organizacion/uo.yaml')['unidades_organizativas'] ?? [] as $uo) {
            if ($uo['nombre'] === $nombre || ($uo['alias_repo'] ?? null) === $nombre) {
                return $this->codigos->id($paquete->slug, CargaOrganizacion::ENTIDAD, (string) $uo['codigo']);
            }
        }

        return null;
    }
}
