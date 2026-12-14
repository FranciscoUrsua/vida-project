<?php

namespace Modules\Escalas\Support;

use App\Support\Ui\Tono;
use Illuminate\Support\Str;
use Modules\Escalas\Enums\TonoInterpretacion;
use Modules\Escalas\Models\PaseEscala;
use Modules\Escalas\Models\TipoEscala;

/**
 * Resultado de un pase listo para pintar (RN-PFE-18): total con su interpretación y, por
 * sección, puntuación, máximo, porcentaje y etiqueta con el tono del design system.
 *
 * Sale de un pase guardado (la foto de `interpretaciones_seccion`, D8) o de unas respuestas
 * aún sin guardar, para enseñarlo antes de completar. Un pase anterior a la interpretación
 * por sección (sin `interpretaciones_seccion`) se pinta como antes: secciones con su
 * puntuación, sin máximo ni etiqueta.
 *
 * @phpstan-type FilaSeccion array{titulo: string, puntuacion: int, maximo: int|null, porcentaje: int|null, texto: string, etiqueta: string|null, tono: Tono|null}
 * @phpstan-type Resultado array{total: int|null, total_etiqueta: string|null, total_tono: Tono|null, secciones: list<FilaSeccion>, valoracion: string|null, valoracion_resumen: string|null}
 */
final class ResultadoEscala
{
    /** Una valoración más larga se puede pintar resumida, con «Ver más» (bloque de instrumentos del plan). */
    public const LIMITE_RESUMEN = 200;

    /** «Título · puntuación/máximo · porcentaje %»; sin máximo, solo la puntuación, y sin porcentaje, sin él. */
    public static function textoSeccion(string $titulo, int $puntuacion, ?int $maximo, ?int $porcentaje): string
    {
        $partes = [$titulo, $maximo === null ? (string) $puntuacion : $puntuacion.'/'.$maximo];
        if ($porcentaje !== null) {
            $partes[] = $porcentaje.' %';
        }

        return implode(' · ', $partes);
    }

    /**
     * @return Resultado
     */
    public static function dePase(PaseEscala $pase): array
    {
        $tipo = $pase->tipoEscala;
        $puntuaciones = array_map('intval', $pase->scores_seccion ?? []);
        $interpretaciones = $pase->interpretaciones_seccion;

        return self::componer($tipo, $pase->score_total, $pase->interpretacion_codigo, $puntuaciones, $interpretaciones, $pase->valoracion_profesional);
    }

    /**
     * Resultado de unas respuestas sin guardar (por id de ítem), con las reglas del pase.
     *
     * @param array<string, mixed> $respuestas
     *
     * @return Resultado
     */
    public static function deRespuestas(TipoEscala $tipo, array $respuestas): array
    {
        $puntuaciones = $tipo->puntuacionesSeccion($respuestas);
        $total = array_sum($puntuaciones);
        $interpretaciones = $tipo->interpretarSecciones($puntuaciones);

        return self::componer($tipo, $total, $tipo->rangoTotal($total)['codigo'] ?? null, $puntuaciones, $interpretaciones === [] ? null : $interpretaciones, null);
    }

    /**
     * @param array<string, int> $puntuaciones
     * @param array<string, mixed>|null $interpretaciones
     *
     * @return Resultado
     */
    private static function componer(?TipoEscala $tipo, ?int $total, ?string $codigoTotal, array $puntuaciones, ?array $interpretaciones, ?string $valoracion): array
    {
        $rangoTotal = $tipo?->rangoTotalPorCodigo($codigoTotal);

        $secciones = [];
        foreach ($puntuaciones as $seccionId => $puntuacion) {
            $seccionId = (string) $seccionId;
            $interpretacion = is_array($interpretaciones[$seccionId] ?? null) ? $interpretaciones[$seccionId] : null;

            $titulo = $tipo?->tituloSeccion($seccionId) ?? $seccionId;
            $maximo = $interpretaciones === null ? null : $tipo?->maximoSeccion($seccionId);
            $porcentaje = isset($interpretacion['porcentaje']) ? (int) $interpretacion['porcentaje'] : null;

            $secciones[] = [
                'titulo' => $titulo,
                'puntuacion' => $puntuacion,
                'maximo' => $maximo,
                'porcentaje' => $porcentaje,
                'texto' => self::textoSeccion($titulo, $puntuacion, $maximo, $porcentaje),
                'etiqueta' => isset($interpretacion['etiqueta']) ? (string) $interpretacion['etiqueta'] : null,
                'tono' => $interpretacion === null ? null : self::tono($interpretacion['tono'] ?? null),
            ];
        }

        return [
            'total' => $total,
            'total_etiqueta' => isset($rangoTotal['etiqueta']) ? (string) $rangoTotal['etiqueta'] : $codigoTotal,
            'total_tono' => $rangoTotal === null ? null : self::tono($rangoTotal['tono'] ?? null),
            'secciones' => $secciones,
            'valoracion' => $valoracion,
            'valoracion_resumen' => $valoracion !== null && mb_strlen($valoracion) > self::LIMITE_RESUMEN ? Str::limit($valoracion, self::LIMITE_RESUMEN) : null,
        ];
    }

    /** Tono del design system de un tono de interpretación; sin tono, neutro (RN-PFE-18). */
    private static function tono(mixed $tono): Tono
    {
        return (TonoInterpretacion::tryFrom((string) $tono) ?? TonoInterpretacion::Neutro)->tono();
    }
}
