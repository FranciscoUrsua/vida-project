<?php

namespace App\Services\Municipios\Carga\Modulos;

use App\Models\UnidadOrganizativa;
use App\Services\Municipios\Carga\CodigosPaquete;
use App\Services\Municipios\Carga\InformeCarga;
use App\Services\Municipios\PaqueteMunicipal;
use Illuminate\Support\Facades\DB;
use Modules\Organizacion\Models\ServicioEmergenciaPreautorizado;

/**
 * Árbol de UO (D1), de la raíz hacia abajo, y servicios de emergencia preautorizados.
 *
 * Una UO existente se reconoce por su código del paquete y, solo como transición para lo que ya
 * existía antes de los códigos de la RPT (D5), por su nombre y luego por `alias_repo` (los nombres
 * oficiales difieren de los del repo, y no se renombra nada). Las bajas cuentan: una UO dada de baja
 * con ese nombre no se vuelve a crear.
 */
class CargaOrganizacion implements ModuloPaquete
{
    use ComparaConPaquete;

    public const MODULO = 'organizacion';

    public const ENTIDAD = 'uo';

    public function __construct(private readonly CodigosPaquete $codigos) {}

    public function cargar(PaqueteMunicipal $paquete, InformeCarga $informe): void
    {
        if ($paquete->existe('organizacion/uo.yaml')) {
            $this->unidades($paquete, $informe);
        }
        if ($paquete->existe('organizacion/servicios_emergencia.yaml')) {
            $this->serviciosEmergencia($paquete, $informe);
        }
    }

    private function unidades(PaqueteMunicipal $paquete, InformeCarga $informe): void
    {
        /** @var array<string, int> $ids código del paquete => id */
        $ids = [];

        foreach ($this->dePadresAHijas($paquete->yaml('organizacion/uo.yaml')['unidades_organizativas'] ?? []) as $uo) {
            $codigo = (string) $uo['codigo'];
            $padre = isset($uo['parent']) ? ($ids[$uo['parent']] ?? null) : null;
            $datos = array_filter([
                'nombre' => $uo['nombre'],
                'tipo' => $uo['tipo'],
                'nombre_corto' => $uo['nombre_corto'] ?? null,
            ], fn ($v) => $v !== null);

            if (! empty($uo['pendiente_verificar'])) {
                $informe->pendienteVerificar("UO {$codigo} «{$uo['nombre']}»");
            }

            $existente = $this->existente($paquete->slug, $uo);
            if ($existente !== null) {
                $ids[$codigo] = $existente->id;
                $this->codigos->registrar($paquete->slug, self::ENTIDAD, $codigo, $existente->id);
                $informe->existente(self::MODULO);
                $esperado = isset($uo['parent']) && $padre !== null ? [...$datos, 'parent_id' => $padre] : $datos;
                $diferencias = $this->diferencias($esperado, $existente->only(array_keys($esperado)));
                if ($diferencias !== []) {
                    $informe->distinto(self::MODULO, "UO {$codigo} «{$existente->nombre}»", $diferencias);
                }

                continue;
            }

            if (isset($uo['parent']) && $padre === null) {
                $informe->omitido(self::MODULO, "UO {$codigo} «{$uo['nombre']}»", "su UO padre {$uo['parent']} no se ha cargado");

                continue;
            }

            $nueva = UnidadOrganizativa::create([...$datos, 'parent_id' => $padre, 'activa' => true]);
            $ids[$codigo] = $nueva->id;
            $this->codigos->registrar($paquete->slug, self::ENTIDAD, $codigo, $nueva->id);
            $informe->creado(self::MODULO, "UO {$codigo} «{$nueva->nombre}»");
        }

        $this->retiradasDelPaquete($paquete->slug, $ids, $informe);
    }

    /**
     * Las UO que registró una versión anterior del paquete y que la actual ya no trae: no se borran
     * (el cargador no toca lo que existe), se avisan para que el administrador decida.
     *
     * @param array<string, int> $ids código del paquete actual => id
     */
    private function retiradasDelPaquete(string $slug, array $ids, InformeCarga $informe): void
    {
        $registradas = DB::table('municipio_paquete_codigos')
            ->where(['slug' => $slug, 'entidad' => self::ENTIDAD])
            ->whereNotIn('registro_id', array_values($ids))
            ->orderBy('codigo')
            ->get(['codigo', 'registro_id']);

        foreach ($registradas as $registrada) {
            $uo = UnidadOrganizativa::withTrashed()->find($registrada->registro_id);
            if ($uo !== null && ! $uo->trashed()) {
                $informe->aviso(self::MODULO, "UO {$registrada->codigo} «{$uo->nombre}»: la cargó una versión anterior del paquete y ya no está en él; no se borra");
            }
        }
    }

    /** @param array<string, mixed> $uo */
    private function existente(string $slug, array $uo): ?UnidadOrganizativa
    {
        $id = $this->codigos->id($slug, self::ENTIDAD, (string) $uo['codigo']);
        $porCodigo = $id === null ? null : UnidadOrganizativa::withTrashed()->find($id);
        if ($porCodigo !== null) {
            return $porCodigo;
        }

        foreach (array_filter([$uo['nombre'], $uo['alias_repo'] ?? null]) as $nombre) {
            $porNombre = UnidadOrganizativa::withTrashed()->where('nombre', $nombre)->orderBy('id')->first();
            if ($porNombre !== null) {
                return $porNombre;
            }
        }

        // Una instalación tiene una sola raíz: si ya hay una con otro nombre, es esa (y sale como distinta)
        if (! isset($uo['parent'])) {
            $raices = UnidadOrganizativa::whereNull('parent_id')->get();

            return $raices->count() === 1 ? $raices->first() : null;
        }

        return null;
    }

    /**
     * Cada UO después de su padre, sea cual sea el orden del fichero. Las de padre desconocido o en
     * ciclo (el validador ya los rechaza) van al final y se omiten al cargar.
     *
     * @param list<array<string, mixed>> $unidades
     *
     * @return list<array<string, mixed>>
     */
    private function dePadresAHijas(array $unidades): array
    {
        $ordenadas = [];
        $colocadas = [];
        $pendientes = $unidades;
        while ($pendientes !== []) {
            $avance = false;
            foreach ($pendientes as $i => $uo) {
                if (! isset($uo['parent']) || isset($colocadas[$uo['parent']])) {
                    $ordenadas[] = $uo;
                    $colocadas[$uo['codigo']] = true;
                    unset($pendientes[$i]);
                    $avance = true;
                }
            }
            if (! $avance) {
                array_push($ordenadas, ...array_values($pendientes));
                break;
            }
        }

        return $ordenadas;
    }

    private function serviciosEmergencia(PaqueteMunicipal $paquete, InformeCarga $informe): void
    {
        foreach ($paquete->yaml('organizacion/servicios_emergencia.yaml')['servicios_emergencia'] ?? [] as $servicio) {
            $datos = [
                'nombre' => $servicio['nombre'],
                'descripcion' => $servicio['descripcion'] ?? null,
                'activo' => $servicio['activo'] ?? true,
            ];
            $existente = ServicioEmergenciaPreautorizado::where('slug', $servicio['slug'])->first();
            if ($existente === null) {
                ServicioEmergenciaPreautorizado::create(['slug' => $servicio['slug'], ...$datos]);
                $informe->creado(self::MODULO, "servicio de emergencia {$servicio['slug']}");

                continue;
            }
            $informe->existente(self::MODULO);
            $diferencias = $this->diferencias($datos, $existente->only(array_keys($datos)));
            if ($diferencias !== []) {
                $informe->distinto(self::MODULO, "servicio de emergencia {$servicio['slug']}", $diferencias);
            }
        }
    }
}
