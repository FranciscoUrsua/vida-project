<?php

namespace App\Services\Municipios\Carga\Modulos;

use App\Services\Municipios\Carga\InformeCarga;
use App\Services\Municipios\PaqueteMunicipal;
use Modules\Organizacion\Models\Distrito;
use Modules\Organizacion\Services\CargaUnidadesTerritoriales;

/** Distritos, barrios y secciones censales; los existentes se reconocen por su código. */
class CargaTerritorio implements ModuloPaquete
{
    use ComparaConPaquete;

    public const MODULO = 'territorio';

    public function __construct(private readonly CargaUnidadesTerritoriales $unidades) {}

    public function cargar(PaqueteMunicipal $paquete, InformeCarga $informe): void
    {
        if ($paquete->existe('territorio/distritos.csv')) {
            foreach ($paquete->csv('territorio/distritos.csv', ';') as $fila) {
                $datos = ['nombre' => $fila['nombre'], 'latitud' => (float) $fila['latitud'], 'longitud' => (float) $fila['longitud']];
                $existente = Distrito::where('codigo', $fila['codigo'])->first();
                if ($existente === null) {
                    Distrito::create(['codigo' => $fila['codigo'], ...$datos, 'activo' => true]);
                    $informe->creado(self::MODULO, "distrito {$fila['codigo']}");

                    continue;
                }
                $informe->existente(self::MODULO);
                $diferencias = $this->diferencias($datos, $existente->only(array_keys($datos)));
                if ($diferencias !== []) {
                    $informe->distinto(self::MODULO, "distrito {$fila['codigo']}", $diferencias);
                }
            }
        }

        foreach (['barrios' => 'cargarBarrios', 'secciones_censales' => 'cargarSecciones'] as $tabla => $metodo) {
            if (! $paquete->existe("territorio/{$tabla}.csv")) {
                continue;
            }
            $filas = count($paquete->csv("territorio/{$tabla}.csv", ';'));
            $creados = $this->unidades->{$metodo}($paquete);
            $informe->creados(self::MODULO, $tabla === 'barrios' ? 'barrio' : 'sección censal', $creados);
            $informe->existente(self::MODULO, $filas - $creados);
        }
    }
}
