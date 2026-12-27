<?php

namespace Modules\Intervencion\Services;

use App\Models\Scopes\AmbitoUoScope;
use App\Services\PresentacionPersona;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Modules\Documentos\Models\EstiloInforme;
use Modules\Documentos\Services\ResolverEstiloInforme;
use Modules\Intervencion\Enums\ContenidoEscalasDocumento;
use Modules\Intervencion\Enums\ContenidoValoracionesDocumento;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Services\Planes\InstrumentosPlanService;
use Modules\Organizacion\Services\IdentidadMunicipio;

/**
 * Servicio de generación del PDF del Plan de Intervención Social (PISO).
 *
 * Usa barryvdh/laravel-dompdf para renderizar la vista Blade del plan
 * y devolver el binario del PDF listo para descarga o almacenamiento.
 */
class PlanPdfService
{
    /**
     * @param ResolverEstiloInforme $resolverEstilo Resolutor jerárquico del estilo institucional.
     */
    public function __construct(
        private ResolverEstiloInforme $resolverEstilo,
    ) {}

    /**
     * Genera el PDF del plan con todos sus datos listos para impresión y firma.
     * Devuelve el contenido del PDF como string binario.
     *
     * @param PlanDeIntervencion $plan Plan de intervención a exportar.
     *
     * @return string Binario del PDF
     */
    public function generar(PlanDeIntervencion $plan): string
    {
        $plan->load([
            'tipoPlan',
            'historia.ciudadano',
            // Sin AmbitoUoScope: un conviviente puede ser de otra UO; su nombre lo decide PresentacionPersona.
            'unidadConvivencia.miembrosActivos.ciudadano' => fn ($q) => $q->withoutGlobalScope(AmbitoUoScope::class),
            'objetivosGenerales',
            'objetivosEspecificos.tipoFicha',
            'fichasDiagnostico.ficha.tipoFicha',
            'fichasDiagnostico.ficha.valoracion',
            'actuacionesAyuntamiento.prestacion',
            'actuacionesAyuntamiento.responsable.profesional',
            'actuacionesCiudadano.prestacion',
            'participantesActivos.profesional.profesional',
            'profesionalResponsable.profesional',
        ]);

        $uoId = $plan->historia->unidad_organizativa_id ?? 1;
        // El pie de la derecha ya numera las páginas: el marcador del estilo se retira y no se duplica
        [$estilo] = EstiloInforme::separarNumeroPagina($this->resolverEstilo->resolver($uoId));

        // Convivientes: un colectivo protegido que el usuario no puede ver sale sin nombre (CLAUDE.md §3).
        $convivientes = $plan->unidadConvivencia?->miembrosActivos
            ->map(fn ($m) => PresentacionPersona::paraListado($m->ciudadano, auth()->user())['nombre'])
            ->all() ?? [];

        // El domicilio, con la regla de la ficha (CiudadanoPolicy::view): verlo el plan no basta,
        // el documento no enseña lo que la ficha no enseña (CLAUDE.md §3)
        $titular = $plan->historia->ciudadano;
        $domicilio = $titular !== null && Gate::allows('view', $titular) ? $titular->direccion_texto : null;

        // Un plan de unidad de convivencia puede no tener tipo: textos y contenido por defecto
        $tipo = $plan->tipo_plan_id !== null ? $plan->tipoPlan : null;

        $html = view('intervencion::pdf.plan', [
            'plan' => $plan,
            'estilo' => $estilo,
            'convivientes' => $convivientes,
            'domicilio' => $domicilio,
            'tituloDocumento' => $tipo?->tituloDocumento() ?? TipoPlan::TITULO_DOCUMENTO_DEFECTO,
            'rotuloDiagnostico' => $tipo?->rotuloDiagnostico() ?? TipoPlan::ROTULO_DIAGNOSTICO_DEFECTO,
            'valoraciones' => $tipo->valoraciones_en_documento ?? ContenidoValoracionesDocumento::Referencia,
            'escalas' => $this->escalas($plan, $tipo),
            'deLaEntidad' => app(IdentidadMunicipio::class)->deLaEntidad(),
        ])->render();

        $pdf = Pdf::loadHTML($html)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'defaultFont' => 'Source Sans Pro',
                'isRemoteEnabled' => false,
            ]);

        return $pdf->output();
    }

    /**
     * Escalas del documento (paso 2.4) si el tipo las imprime: el último pase completado, a la
     * fecha de generación, de cada escala recomendada. Solo el resultado (nombre, fecha, total y
     * secciones con su interpretación); nunca respuestas, notas ni valoración profesional (D4, D10).
     *
     * @return list<array{nombre: string, fecha: string, resultado: array<string, mixed>}>
     */
    private function escalas(PlanDeIntervencion $plan, ?TipoPlan $tipo): array
    {
        $usuario = auth()->user();
        if ($tipo?->escalas_en_documento !== ContenidoEscalasDocumento::Resultado || $usuario === null) {
            return [];
        }

        $escalas = [];
        foreach (app(InstrumentosPlanService::class)->escalas($plan, $usuario, now()) as $escala) {
            $pase = $escala['pases']->first();
            if ($pase === null) {
                continue;
            }

            // El documento nunca lleva la valoración profesional (D4, D10)
            $resultado = $escala['resultados'][$pase->id];
            $resultado['valoracion'] = null;
            $resultado['valoracion_resumen'] = null;
            $escalas[] = ['nombre' => $escala['tipo']->nombre, 'fecha' => $pase->fecha->format('d/m/Y'), 'resultado' => $resultado];
        }

        return $escalas;
    }

    /**
     * Devuelve el nombre de fichero sugerido para la descarga del PDF.
     *
     * @param PlanDeIntervencion $plan Plan de intervención.
     *
     * @return string Nombre de fichero.
     */
    public function nombre(PlanDeIntervencion $plan): string
    {
        $ciudadanoId = $plan->historia->ciudadano_id ?? 'sin-id';

        return "plan_{$ciudadanoId}_v{$plan->version}_".now()->format('Ymd').'.pdf';
    }
}
