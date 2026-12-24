<?php

namespace Database\Seeders\Demo\Ciam;

use App\Services\Municipios\Carga\CodigosPaquete;
use Database\Seeders\Demo\DemoRegistrador;
use Illuminate\Database\Eloquent\Model;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\TipoCita;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Models\RequisitoAccion;
use RuntimeException;

/** Extensión registrada del mundo CIAM. Las capas inferiores deben estar preparadas. */
final class CargarGuionCiam
{
    /** @param array<string, array<string, Model>> $referencias */
    public static function comprobarConfiguracion(array $referencias): void
    {
        [$ciam, $css] = self::centros($referencias);
        if (! $ciam->tipoCentro->usa_encuestas_satisfaccion) {
            throw new RuntimeException('Habilita las encuestas de satisfacción del tipo CIAM antes de cargar el guion (DS-2026-12-23-06).');
        }
        self::comprobarRequisitos($ciam);
        $cita = TipoCita::activos()->where('codigo', TipoCita::CODIGO_GENERICO)->first();
        foreach ([$ciam, $css] as $centro) {
            $horario = HorarioCentro::activos()->delCentro($centro->id)->whereDate('vigente_desde', '<=', today())
                ->where(fn ($consulta) => $consulta->whereNull('vigente_hasta')->orWhereDate('vigente_hasta', '>=', today()))->exists();
            $configuracion = app(ConfiguracionEfectivaCentro::class);
            $slot = $configuracion->tipoSlotCitas($centro);
            if (! $horario || $configuracion->horario($centro, today()) === null || $slot === null || $cita === null
                || ! in_array($slot->id, $cita->idsTiposSlotCompatibles(), true)) {
                throw new RuntimeException("Prepara la agenda de {$centro->nombre}: horario vigente, rejilla de citas y tipo de cita ordinaria compatible (DS-2026-12-23-05).");
            }
        }
    }

    private static function comprobarRequisitos(Centro $ciam): void
    {
        $codigos = app(CodigosPaquete::class);
        $inscripcion = RequisitoAccion::find($codigos->id('madrid', 'requisitos', 'ciam-pv-autorizacion-actividades-menores'));
        $plan = RequisitoAccion::find($codigos->id('madrid', 'requisitos', 'ciam-pia-psicologica-infantil'));
        $consentimiento = fn (string $codigo) => TipoConsentimiento::where('propietario_type', $ciam->getMorphClass())
            ->where('propietario_id', $ciam->id)->where('codigo', $codigo)->where('activo', true)->value('id');
        if ($inscripcion === null || ! $inscripcion->activo || $inscripcion->accion !== AccionRequisito::InscribirActividad
            || $inscripcion->ambito_tipo !== AmbitoRequisito::Centro || $inscripcion->ambito_id !== $ciam->id
            || $inscripcion->nivel !== NivelRequisito::Salvable || $inscripcion->condicionObjeto()?->aArray() !== ['tipo' => 'edad_menor_que', 'n' => 18]
            || ($inscripcion->parametros['tipo_id'] ?? null) !== $consentimiento('autorizacion_actividades_menores')
            || $plan === null || ! $plan->activo || $plan->accion !== AccionRequisito::CrearPlan || $plan->ambito_tipo !== AmbitoRequisito::TipoPlan
            || $plan->ambito_id !== TipoPlan::where('slug', GuionDemoCiam::PLAN_INFANTIL)->value('id') || $plan->nivel !== NivelRequisito::Bloqueante
            || ($plan->parametros['tipo_id'] ?? null) !== $consentimiento('atencion_psicologica_menores')) {
            throw new RuntimeException('Faltan los requisitos de consentimiento del guion aprobados en DS-2026-12-23-03.');
        }
    }

    /** @param array<string, array<string, Model>> $referencias */
    public function ejecutar(DemoRegistrador $registrador, array $referencias): void
    {
        [$ciam, $css] = self::centros($referencias);
        foreach ([new DemoCiamSeeder, new DemoCiamConsentimientosSeeder, new DemoCiamGuionSeeder, new DemoCiamAgendaSemanaSeeder] as $escena) {
            $escena->ejecutar($registrador, $ciam, $css);
        }
    }

    /**
     * @param array<string, array<string, Model>> $referencias
     *
     * @return array{Centro, Centro}
     */
    private static function centros(array $referencias): array
    {
        $ciam = $referencias['centros']['ciam_pv'] ?? null;
        $css = $referencias['centros']['css_entrevias'] ?? null;
        if (! $ciam instanceof Centro || ! $css instanceof Centro) {
            throw new RuntimeException('El guion necesita las referencias ciam_pv y css_entrevias.');
        }

        return [$ciam, $css];
    }
}
