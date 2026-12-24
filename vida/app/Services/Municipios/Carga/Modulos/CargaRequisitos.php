<?php

namespace App\Services\Municipios\Carga\Modulos;

use App\Services\Municipios\Carga\CodigosPaquete;
use App\Services\Municipios\Carga\InformeCarga;
use App\Services\Municipios\PaqueteMunicipal;
use Modules\Centro\Models\Centro;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Services\VerificadorConsentimiento;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Requisitos\Support\Condicion;
use RuntimeException;

/** Requisitos de consentimiento de la configuración municipal (DS-2026-12-23-03). */
final class CargaRequisitos implements ModuloPaquete
{
    use ComparaConPaquete;

    public const MODULO = 'requisitos';

    public function __construct(private readonly CodigosPaquete $codigos) {}

    public function cargar(PaqueteMunicipal $paquete, InformeCarga $informe): void
    {
        if (! $paquete->existe('consentimientos/requisitos.yaml')) {
            return;
        }

        foreach ($paquete->yaml('consentimientos/requisitos.yaml')['requisitos'] as $datos) {
            $codigo = $datos['codigo'];
            $centroId = $this->codigos->id($paquete->slug, CargaCentros::ENTIDAD, $datos['centro']);
            $centro = Centro::find($centroId);
            $ambito = AmbitoRequisito::from($datos['ambito']);
            $ambitoId = $ambito === AmbitoRequisito::Centro ? $centroId : TipoPlan::where('slug', $datos['tipo_plan'])->value('id');
            $tipo = $centro === null ? null : TipoConsentimiento::where('propietario_type', $centro->getMorphClass())
                ->where('propietario_id', $centroId)->where('codigo', $datos['consentimiento'])->first();
            if ($tipo === null || $ambitoId === null) {
                $informe->omitido(self::MODULO, $codigo, 'falta el centro, tipo de consentimiento o tipo de plan requerido');

                continue;
            }

            $accion = AccionRequisito::from($datos['accion']);
            $nivel = NivelRequisito::from($datos['nivel']);
            $condicion = isset($datos['condicion']) ? Condicion::desdeArray($datos['condicion'])->aArray() : null;
            $id = $this->codigos->id($paquete->slug, self::MODULO, $codigo);
            if ($id === null) {
                $coincidencias = RequisitoAccion::where('accion', $accion)->where('ambito_tipo', $ambito)
                    ->where('ambito_id', $ambitoId)->where('tipo_requisito', VerificadorConsentimiento::CLAVE)
                    ->where('parametros->tipo_id', $tipo->id)->limit(2)->get();
                if ($coincidencias->count() > 1) {
                    throw new RuntimeException("El requisito municipal {$codigo} es ambiguo.");
                }
                $existente = $coincidencias->first();
            } else {
                $existente = RequisitoAccion::findOrFail($id);
            }
            if ($existente !== null) {
                $informe->existente(self::MODULO);
                $diferencias = $this->diferencias(
                    ['accion' => $accion->value, 'ambito_tipo' => $ambito->value, 'ambito_id' => $ambitoId, 'condicion' => $condicion, 'tipo_requisito' => VerificadorConsentimiento::CLAVE, 'parametros' => ['tipo_id' => $tipo->id], 'nivel' => $nivel->value, 'activo' => true],
                    ['accion' => $existente->accion->value, 'ambito_tipo' => $existente->ambito_tipo->value, 'ambito_id' => $existente->ambito_id, 'condicion' => $existente->condicionObjeto()?->aArray(), 'tipo_requisito' => $existente->tipo_requisito, 'parametros' => $existente->parametros, 'nivel' => $existente->nivel->value, 'activo' => $existente->activo],
                );
                if ($diferencias !== []) {
                    $informe->distinto(self::MODULO, $codigo, $diferencias);
                }
                $this->codigos->registrar($paquete->slug, self::MODULO, $codigo, $existente->id);

                continue;
            }

            $requisito = RequisitoAccion::create([
                'accion' => $accion,
                'ambito_tipo' => $ambito,
                'ambito_id' => $ambitoId,
                'condicion' => $condicion,
                'tipo_requisito' => VerificadorConsentimiento::CLAVE,
                'parametros' => ['tipo_id' => $tipo->id],
                'nivel' => $nivel,
                'activo' => true,
            ]);
            $this->codigos->registrar($paquete->slug, self::MODULO, $codigo, $requisito->id);
            $informe->creado(self::MODULO, $codigo);
        }
    }
}
