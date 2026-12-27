<?php

namespace App\Services\Municipios\Carga\Modulos;

use App\Services\Municipios\Carga\InformeCarga;
use App\Services\Municipios\PaqueteMunicipal;
use Modules\Centro\Models\TipoCentro;
use Modules\Intervencion\Models\TipoPlan;
use RuntimeException;

/**
 * Tipos de plan. `principal` solo se marca si la instalación no tiene ya un tipo principal, y los
 * tipos de centro en que se ofrece un plan solo se enlazan al crearlo: quitar el enlace en el
 * backoffice no se distingue de que nunca existiera (como en las prestaciones, DS-2026-12-14-10).
 *
 * Si falta un tipo de centro en que se ofrece un plan, falla y la transacción del módulo deshace
 * los planes (TF-MUN-04): con `--solo=tipos_plan` en una base sin tipos de centro, por ejemplo.
 */
class CargaTiposPlan implements ModuloPaquete
{
    use ComparaConPaquete;

    public const MODULO = 'tipos_plan';

    public function cargar(PaqueteMunicipal $paquete, InformeCarga $informe): void
    {
        if (! $paquete->existe('intervencion/tipos_plan.yaml')) {
            return;
        }

        foreach ($paquete->yaml('intervencion/tipos_plan.yaml')['tipos_plan'] ?? [] as $plan) {
            $datos = ['nombre' => $plan['nombre'], 'sigla' => $plan['sigla'] ?? null, 'ambito' => $plan['ambito'], 'descripcion' => $plan['descripcion'] ?? null];
            $existente = TipoPlan::where('slug', $plan['slug'])->first();
            if ($existente !== null) {
                $informe->existente(self::MODULO);
                $diferencias = $this->diferencias($datos, $existente->only(array_keys($datos)));
                if ($diferencias !== []) {
                    $informe->distinto(self::MODULO, "tipo de plan {$plan['slug']}", $diferencias);
                }

                continue;
            }

            $nuevo = TipoPlan::create(['slug' => $plan['slug'], ...$datos, 'activo' => true, 'eliminable' => false]);
            if (! empty($plan['principal']) && TipoPlan::principal() === null) {
                $nuevo->update(['es_principal' => true]);
            }
            foreach ($plan['ofrecido_en'] ?? [] as $codigo) {
                $tipoCentro = TipoCentro::where('codigo', $codigo)->first()
                    ?? throw new RuntimeException("No existe el tipo de centro «{$codigo}», en el que se ofrece el tipo de plan «{$plan['slug']}»: carga antes los tipos de centro.");
                $tipoCentro->tiposPlan()->syncWithoutDetaching([$nuevo->id]);
            }
            $informe->creado(self::MODULO, "tipo de plan {$plan['slug']}");
        }
    }
}
