<?php

namespace Tests\Concerns;

use Modules\Intervencion\Models\TipoPlan;
use Modules\Organizacion\Models\ColectivoProtegido;

/**
 * Lo mínimo para que las comprobaciones de catálogos de `sistema:vigilar` (P8 del cierre de la
 * 1.0) queden en verde: un colectivo protegido activo y un tipo de plan principal activo.
 */
trait CatalogosVigilados
{
    protected ColectivoProtegido $colectivoVigilado;

    protected TipoPlan $planPrincipalVigilado;

    protected function catalogosMinimosVigilados(): void
    {
        $this->colectivoVigilado = ColectivoProtegido::create([
            'nombre' => 'Violencia de género', 'slug' => 'vvg', 'descripcion' => 'Colectivo de prueba', 'requiere_aprobacion_previa' => true, 'activo' => true,
        ]);
        $this->planPrincipalVigilado = TipoPlan::create([
            'slug' => 'piso_vigilado', 'nombre' => 'PISO', 'ambito' => 'asp', 'es_principal' => true, 'activo' => true,
        ]);
    }
}
