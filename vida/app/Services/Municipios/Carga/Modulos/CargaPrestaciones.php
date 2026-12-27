<?php

namespace App\Services\Municipios\Carga\Modulos;

use App\Models\CatalogoSistema;
use App\Services\Municipios\Carga\InformeCarga;
use App\Services\Municipios\GuiaPrestaciones;
use App\Services\Municipios\PaqueteMunicipal;
use Modules\Centro\Models\TipoCentro;
use Modules\Prestaciones\Models\Prestacion;
use RuntimeException;

/**
 * Objetivos generales, categorías y prestaciones de la guía. Una prestación dada de baja cuenta como existente (no se
 * reactiva), y los tipos de centro solo se enlazan al crearla (DS-2026-12-14-10).
 *
 * Si una prestación que hay que crear pide un tipo de centro que no existe, falla y la transacción
 * del módulo deshace los catálogos y las prestaciones (TF-MUN-04).
 */
class CargaPrestaciones implements ModuloPaquete
{
    use ComparaConPaquete;

    public const MODULO = 'prestaciones';

    public function cargar(PaqueteMunicipal $paquete, InformeCarga $informe): void
    {
        if (! $paquete->existe('prestaciones/prestaciones.csv')) {
            return;
        }
        $guia = GuiaPrestaciones::leer($paquete);

        $this->catalogo('prestacion.objetivo_general', 'objetivo general', $guia['objetivos'], $informe);
        $this->catalogo('prestacion.categoria', 'categoría', $guia['categorias'], $informe);

        $tiposCentro = TipoCentro::pluck('id', 'codigo');
        foreach ($guia['prestaciones'] as $datos) {
            $codigos = $datos['tipos_centro'] ?? [];
            unset($datos['tipos_centro']);

            $existente = Prestacion::withTrashed()->where('codigo', $datos['codigo'])->first();
            if ($existente !== null) {
                $informe->existente(self::MODULO);
                $diferencias = $this->diferencias($datos, $existente->only(array_keys($datos)));
                if ($diferencias !== []) {
                    $informe->distinto(self::MODULO, "prestación {$datos['codigo']}", $diferencias);
                }

                continue;
            }

            $faltan = array_diff($codigos, $tiposCentro->keys()->all());
            if ($faltan !== []) {
                throw new RuntimeException("La prestación «{$datos['codigo']}» pide el tipo de centro «".implode('», «', $faltan).'», que no existe: carga antes los tipos de centro.');
            }
            $prestacion = Prestacion::create($datos);
            foreach ($codigos as $codigo) {
                $prestacion->tiposCentro()->create(['tipo_centro_id' => $tiposCentro[$codigo]]);
            }
            $informe->creado(self::MODULO, "prestación {$datos['codigo']}");
        }
    }

    /** @param array<string, string> $valores Etiqueta por clave. */
    private function catalogo(string $grupo, string $nombre, array $valores, InformeCarga $informe): void
    {
        foreach ($valores as $clave => $etiqueta) {
            $existente = CatalogoSistema::where(['grupo' => $grupo, 'clave' => (string) $clave])->first();
            if ($existente === null) {
                CatalogoSistema::create(['grupo' => $grupo, 'clave' => (string) $clave, 'etiqueta' => $etiqueta, 'orden' => (int) $clave, 'activo' => true]);
                $informe->creado(self::MODULO, "{$nombre} {$clave}");

                continue;
            }
            $informe->existente(self::MODULO);
            if ($this->diferencias(['etiqueta' => $etiqueta], ['etiqueta' => $existente->etiqueta]) !== []) {
                $informe->distinto(self::MODULO, "{$nombre} {$clave}", ['etiqueta']);
            }
        }
    }
}
