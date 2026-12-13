<?php

namespace Database\Seeders\Ciam;

use Modules\Centro\Models\Centro;
use Modules\Centro\Models\TipoCentro;
use Modules\Prestaciones\Enums\ViaAcceso;
use Modules\Prestaciones\Models\Prestacion;

/**
 * Paso 1: prestaciones del CIAM, ofrecidas por el tipo de centro.
 *
 * Las del catálogo de la Guía (SAVG 24 horas, CIAM, red de violencia sexual y trata) son el
 * servicio entero; estas son las actuaciones dentro del CIAM, y por eso son nuevas
 * (DS-2026-12-13-03, 3). Las dos «Derivación a…» van por vía directa: se registra que se ha
 * derivado a un recurso externo, no a un plan de VIDA (la vía `derivacion` es eso). ATEMPRO va
 * por expediente externo y la tramita la UO del CIAM.
 */
class PrestacionesCiam
{
    /** Centro cuya UO tramita ATEMPRO (DS-2026-12-13-03, 3). */
    public const CENTRO_TRAMITADOR = 'CIAM Puente de Vallecas';

    public function __construct(private readonly TipoCentro $tipoCentro, private readonly InformeConfiguracion $informe) {}

    public function aplicar(): void
    {
        foreach (self::definiciones() as $codigo => $datos) {
            $existente = Prestacion::withTrashed()->where('codigo', $codigo)->first();
            if ($existente !== null) {
                $this->informe->existente('Prestación', $existente->nombre);

                continue;
            }

            if ($datos['via_acceso'] === ViaAcceso::ExpedienteExterno) {
                $uo = Centro::where('nombre', self::CENTRO_TRAMITADOR)->value('unidad_organizativa_id');
                if ($uo === null) {
                    $this->informe->aviso('Sin el centro «'.self::CENTRO_TRAMITADOR."» no hay quien tramite «{$datos['nombre']}»: no se crea.");

                    continue;
                }
                $datos += ['unidad_tramitadora_tipo' => 'uo', 'unidad_tramitadora_id' => $uo];
            }

            $prestacion = Prestacion::create($datos + [
                'codigo' => $codigo,
                'tipo_prestacion' => 'servicio',
                'nivel_garantia' => 'condicionada',
                'nivel_atencion' => 'especializada',
                'poblacion_destinataria' => ['vg'],
                'modalidades' => ['presencial'],
                'activa' => true,
            ]);
            $this->tipoCentro->prestaciones()->syncWithoutDetaching([$prestacion->id]);
            $this->informe->creado('Prestación', $prestacion->nombre);
        }
    }

    /**
     * @return array<string, array{nombre: string, descripcion: string, via_acceso: ViaAcceso}>
     */
    public static function definiciones(): array
    {
        $directa = ViaAcceso::Directa;

        return [
            'atencion_social_individual' => ['nombre' => 'Atención social individual', 'via_acceso' => $directa,
                'descripcion' => 'Información, orientación y acompañamiento social individual a mujeres víctimas de violencia de género.'],
            'atencion_psicologica_indiv' => ['nombre' => 'Atención psicológica individual', 'via_acceso' => $directa,
                'descripcion' => 'Intervención psicológica individual con mujeres víctimas de violencia de género y sus familiares.'],
            'atencion_psicologica_infantil' => ['nombre' => 'Atención psicológica infantil', 'via_acceso' => $directa,
                'descripcion' => 'Intervención psicológica con hijas e hijos menores de mujeres víctimas de violencia de género.'],
            'asesoramiento_juridico_indiv' => ['nombre' => 'Asesoramiento jurídico individual', 'via_acceso' => $directa,
                'descripcion' => 'Información y asesoramiento jurídico sobre derechos y procedimientos penales y civiles.'],
            'intervencion_grupal' => ['nombre' => 'Intervención grupal', 'via_acceso' => $directa,
                'descripcion' => 'Participación en talleres y grupos terapéuticos, de empoderamiento o de formación.'],
            'acompanamiento_judicial' => ['nombre' => 'Acompañamiento en procedimientos judiciales', 'via_acceso' => $directa,
                'descripcion' => 'Acompañamiento de la profesional a declaraciones, juicios y otras diligencias.'],
            'apoyo_documentacion_juridica' => ['nombre' => 'Apoyo en la documentación jurídica', 'via_acceso' => $directa,
                'descripcion' => 'Apoyo en la cumplimentación y redacción de documentación jurídica.'],
            'coordinacion_recursos' => ['nombre' => 'Coordinación con otros recursos', 'via_acceso' => $directa,
                'descripcion' => 'Coordinación con otros servicios y profesionales para la atención integral y para evitar la revictimización.'],
            'atempro' => ['nombre' => 'Servicio ATEMPRO', 'via_acceso' => ViaAcceso::ExpedienteExterno,
                'descripcion' => 'Servicio telefónico de atención y protección para víctimas de violencia de género. Se solicita y se tramita como expediente externo.'],
            'derivacion_savg_24h' => ['nombre' => 'Derivación a SAVG 24 horas', 'via_acceso' => $directa,
                'descripcion' => 'Derivación al Servicio de Atención a Víctimas de Violencia de Género 24 horas.'],
            'derivacion_red_vsexual_trata' => ['nombre' => 'Derivación a la red de atención a la violencia sexual y la trata', 'via_acceso' => $directa,
                'descripcion' => 'Derivación a los centros de la red de atención a mujeres víctimas de violencia sexual y de trata.'],
        ];
    }
}
