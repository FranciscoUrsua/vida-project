<?php

namespace App\Services\Municipios\Carga\Modulos;

use App\Services\Municipios\Carga\InformeCarga;
use App\Services\Municipios\PaqueteMunicipal;
use Modules\Organizacion\Models\Configuracion;
use Modules\Organizacion\Services\ConfiguracionService;

/**
 * La identidad del manifiesto (D2) y los valores de `configuracion.yaml`. Una clave que existe vacía
 * (las crea así `DatosInicialesSeeder`) cuenta como que falta su valor y se rellena; con otro valor,
 * es «distinta del paquete».
 */
class CargaConfiguracion implements ModuloPaquete
{
    use ComparaConPaquete;

    public const MODULO = 'configuracion';

    /** Clave de configuración => [clave de `identidad` del manifiesto, descripción si hay que crearla]. */
    private const IDENTIDAD = [
        'nombre_organizacion' => ['entidad', 'Nombre de la organización que despliega VIDA 360'],
        'municipio' => ['municipio', 'Nombre del municipio'],
        'responsable_tratamiento' => ['responsable_tratamiento', 'Responsable del tratamiento de los datos personales'],
        'delegado_proteccion_datos' => ['delegado_proteccion_datos', 'Delegado de protección de datos'],
    ];

    public function __construct(private readonly ConfiguracionService $configuracion) {}

    public function cargar(PaqueteMunicipal $paquete, InformeCarga $informe): void
    {
        $manifiesto = $paquete->manifiesto();
        $valores = ['codigo_ine' => [(string) $manifiesto['codigo_ine'], 'Código INE del municipio (5 cifras)']];
        foreach (self::IDENTIDAD as $clave => [$identidad, $descripcion]) {
            if (filled($manifiesto['identidad'][$identidad] ?? null)) {
                $valores[$clave] = [(string) $manifiesto['identidad'][$identidad], $descripcion];
            }
        }
        // TER-11: el geocodificador que declara el paquete; no cambia el que ya haya configurado
        $geocodificador = $manifiesto['adaptadores']['geocodificador'] ?? null;
        if (is_string($geocodificador) && $geocodificador !== '') {
            $valores['geocoder.proveedor'] = [$geocodificador, 'Geocodificador de direcciones: callejero (callejero municipal, local) o ninguno'];
        }
        if ($paquete->existe('configuracion.yaml')) {
            foreach ($paquete->yaml('configuracion.yaml')['configuracion'] ?? [] as $fila) {
                $valores[$fila['clave']] = [(string) $fila['valor'], $fila['descripcion'] ?? $fila['clave']];
            }
        }

        foreach ($valores as $clave => [$valor, $descripcion]) {
            $existente = Configuracion::where('clave', $clave)->first();
            if ($existente === null) {
                Configuracion::create(['clave' => $clave, 'valor' => $valor, 'descripcion' => $descripcion, 'tipo' => 'texto']);
                $informe->creado(self::MODULO, $clave);
            } elseif (blank($existente->valor)) {
                $existente->update(['valor' => $valor]);
                $informe->creado(self::MODULO, $clave);
            } else {
                $informe->existente(self::MODULO);
                if ($this->diferencias(['valor' => $valor], ['valor' => $existente->valor]) !== []) {
                    $informe->distinto(self::MODULO, $clave, ['valor']);
                }
            }
        }

        $this->configuracion->limpiarCache();
    }
}
