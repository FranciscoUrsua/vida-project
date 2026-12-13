<?php

namespace Tests\Feature\Arquitectura;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * TF-PFE-32 — El código nuevo o modificado de «planes, fichas y escalas configurables» no
 * decide por el slug o el código de un tipo de centro, de plan, de ficha o de escala: todo
 * sale de la configuración (RN-PFE-01). Seeders y tests quedan fuera.
 *
 * Busca literales entrecomillados iguales a esos slugs y códigos. En las vistas Blade solo
 * mira las líneas con lógica (`@if`, `@php`, `match`, comparaciones), no los textos ni las
 * clases de estilo.
 */
class SinLogicaEspecificaTest extends TestCase
{
    /** Ficheros de la instrucción (relativos a `vida/`). */
    private const FICHEROS = [
        'Modules/Intervencion/app/Enums/ContenidoValoracionesDocumento.php',
        'Modules/Intervencion/app/Enums/ContenidoEscalasDocumento.php',
        'Modules/Intervencion/app/Enums/PeriodicidadSeguimiento.php',
        'Modules/Intervencion/app/Models/TipoPlan.php',
        'Modules/Intervencion/app/Models/TipoPlanFichaRecomendada.php',
        'Modules/Intervencion/app/Models/TipoPlanEscalaRecomendada.php',
        'Modules/Intervencion/app/Models/TipoFicha.php',
        'Modules/Intervencion/app/Models/Ficha.php',
        'Modules/Intervencion/app/Services/PlanDeIntervencionService.php',
        'Modules/Intervencion/app/Services/PlanPdfService.php',
        'Modules/Intervencion/app/Services/Planes/InstrumentosPlanService.php',
        'Modules/Intervencion/app/Services/Planes/DiagnosticoPlanService.php',
        'Modules/Intervencion/app/Services/Actuaciones/PaseEscalaService.php',
        'Modules/Intervencion/app/Http/Livewire/PlanPage.php',
        'Modules/Intervencion/app/Http/Livewire/Plan/InstrumentosPlan.php',
        'Modules/Intervencion/app/Http/Livewire/RegistrarEscalaPage.php',
        'Modules/Intervencion/app/Http/Livewire/EscalaEncargoPage.php',
        'Modules/Intervencion/app/Http/Livewire/TimelineHistoriaSocial.php',
        'Modules/Intervencion/app/Http/Livewire/Concerns/ResultadoYValoracionEscala.php',
        'Modules/Intervencion/app/Http/Livewire/Herramientas/HerramientaEntrevista.php',
        'Modules/Intervencion/resources/views/livewire/plan-page.blade.php',
        'Modules/Intervencion/resources/views/livewire/plan/instrumentos.blade.php',
        'Modules/Intervencion/resources/views/livewire/registrar-escala-page.blade.php',
        'Modules/Intervencion/resources/views/livewire/timeline-historia-social.blade.php',
        'Modules/Intervencion/resources/views/livewire/herramientas/entrevista.blade.php',
        'Modules/Intervencion/resources/views/partials/resultado-escala.blade.php',
        'Modules/Intervencion/resources/views/pdf/plan.blade.php',
        'Modules/Intervencion/database/migrations/2026_12_13_100001_add_documento_y_periodicidad_to_tipos_plan.php',
        'Modules/Intervencion/database/migrations/2026_12_13_300001_create_instrumentos_recomendados_tipo_plan.php',
        'Modules/Escalas/app/Models/TipoEscala.php',
        'Modules/Escalas/app/Models/PaseEscala.php',
        'Modules/Escalas/app/Enums/TonoInterpretacion.php',
        'Modules/Escalas/app/Support/ResultadoEscala.php',
        'Modules/Escalas/database/migrations/2026_12_13_200001_add_interpretaciones_y_valoracion_to_pases_escala.php',
        'app/Support/Fichas/ValidadorDatosFicha.php',
        'app/Support/Fichas/ValorCampo.php',
        'app/Livewire/Fichas/SeleccionMultiple.php',
        'resources/views/livewire/fichas/seleccion-multiple.blade.php',
        'resources/views/components/ficha/campos.blade.php',
        'app/Filament/Resources/TipoPlanResource.php',
        'app/Filament/Resources/TipoFichaResource.php',
        'app/Filament/Resources/TipoEscalaResource.php',
        'app/Filament/Resources/TipoEscalaResource/Pages/CreateTipoEscala.php',
        'app/Filament/Resources/TipoEscalaResource/Pages/EditTipoEscala.php',
    ];

    /** Slugs y códigos de tipos de centro, plan, ficha y escala que no pueden decidir nada. */
    private const PROHIBIDOS = [
        'ciam', 'css', 'css_general', 'mayores', 'jovenes', 'juridica',
        'piso', 'pia', 'asp_general', 'asp_psicologico', 'asp_socioeducativo',
        'sociodemografica', 'barthel', 'pfeiffer', 'pfeiffer_spmsq', 'lawton', 'lawton_brody',
    ];

    #[Test]
    public function tf_pfe_32_sin_slugs_ni_codigos_de_tipos_en_el_codigo_nuevo(): void
    {
        $hallazgos = [];
        foreach (self::FICHEROS as $relativa) {
            $ruta = dirname(__DIR__, 3).'/'.$relativa;
            $this->assertFileExists($ruta, "Fichero de la instrucción que ya no existe: {$relativa}");

            foreach (file($ruta) ?: [] as $n => $linea) {
                foreach ($this->literalesProhibidos($linea, str_ends_with($relativa, '.blade.php')) as $literal) {
                    $hallazgos[] = "{$relativa}:".($n + 1)." «{$literal}»";
                }
            }
        }

        $this->assertSame([], $hallazgos, "Lógica atada a un tipo concreto:\n".implode("\n", $hallazgos));
    }

    /** [negativo] La búsqueda detecta una condición atada a un slug. */
    #[Test]
    public function tf_pfe_32_detecta_una_condicion_por_slug(): void
    {
        $this->assertSame(['piso'], $this->literalesProhibidos("if (\$tipo->slug === 'piso') {", false));
        $this->assertSame(['barthel'], $this->literalesProhibidos('@if($escala->codigo === "barthel")', true));
        $this->assertSame([], $this->literalesProhibidos('<div class="piso-seccion">', true));
    }

    /**
     * @return list<string>
     */
    private function literalesProhibidos(string $linea, bool $esBlade): array
    {
        if ($esBlade && ! preg_match('/@(if|elseif|php|unless|switch|case)\b|\bmatch\s*\(|===|!==|==|in_array/', $linea)) {
            return [];
        }

        preg_match_all('/([\'"])([^\'"\\\\]{1,40})\1/', $linea, $coincidencias);

        return array_values(array_filter(
            $coincidencias[2],
            fn (string $literal): bool => in_array(mb_strtolower($literal), self::PROHIBIDOS, true)
                || str_starts_with(mb_strtolower($literal), 'esp_'),
        ));
    }
}
