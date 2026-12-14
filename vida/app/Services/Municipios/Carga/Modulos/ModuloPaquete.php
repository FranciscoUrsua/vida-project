<?php

namespace App\Services\Municipios\Carga\Modulos;

use App\Services\Municipios\Carga\InformeCarga;
use App\Services\Municipios\PaqueteMunicipal;

/** Un módulo del manifiesto: crea lo que falta y no modifica lo que existe (tarea 2.3). */
interface ModuloPaquete
{
    public function cargar(PaqueteMunicipal $paquete, InformeCarga $informe): void;
}
