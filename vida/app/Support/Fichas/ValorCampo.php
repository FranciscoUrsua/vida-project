<?php

namespace App\Support\Fichas;

use App\Models\CatalogoSistema;
use App\Support\FechaCorta;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Formato único del valor guardado de un campo de ficha para pantalla y PDF (SD-5).
 *
 * Todas las vistas de fichas guardadas pasan por aquí, para que un tipo de campo se muestre
 * igual en todas. Para `catalogo` devuelve la etiqueta actual de la clave aunque el valor ya
 * no esté activo ni vigente (`CatalogoSistema::etiquetaDe()`): la ficha guarda la clave, nunca
 * la etiqueta. La unidad de los números no se incluye: cada vista la pinta a su manera.
 */
final class ValorCampo
{
    /**
     * Texto para mostrar el valor de un campo; cadena vacía si no hay respuesta.
     *
     * @param array<string, mixed> $campo Definición del campo (del `schema_snapshot`).
     * @param mixed $valor Valor guardado en `datos`.
     * @param string|null $formatoFecha Formato de Carbon para las fechas (el PDF usa `d/m/Y`); sin él, el de pantalla.
     */
    public static function mostrar(array $campo, mixed $valor, ?string $formatoFecha = null): string
    {
        if (! self::tieneValor($valor)) {
            return '';
        }

        return match ($campo['tipo'] ?? 'texto') {
            'booleano' => in_array($valor, [true, 1, '1', 'true', 'si', 'sí'], true) ? 'Sí' : 'No',
            'fecha' => self::fecha($valor, $formatoFecha),
            'catalogo' => self::catalogo($campo, $valor),
            'seleccion_multiple' => self::seleccionMultiple($campo, $valor),
            default => is_array($valor) ? implode(', ', array_map('strval', $valor)) : (string) $valor,
        };
    }

    /**
     * Si un valor guardado cuenta como respuesta (nulo, cadena vacía o lista vacía no cuentan).
     *
     * @param mixed $valor Valor guardado.
     */
    public static function tieneValor(mixed $valor): bool
    {
        if (is_array($valor) && array_key_exists('seleccion', $valor)) {
            return is_array($valor['seleccion']) && $valor['seleccion'] !== [];
        }

        return $valor !== null && $valor !== '' && $valor !== [];
    }

    /**
     * Fecha formateada; si no se puede interpretar, el texto tal cual.
     *
     * @param mixed $valor Fecha guardada.
     * @param string|null $formato Formato de Carbon; sin él, {@see FechaCorta}.
     */
    private static function fecha(mixed $valor, ?string $formato): string
    {
        try {
            $fecha = Carbon::parse((string) $valor);

            return $formato === null ? FechaCorta::de($fecha) : $fecha->translatedFormat($formato);
        } catch (Throwable) {
            return (string) $valor;
        }
    }

    /**
     * Etiqueta actual de la clave en el catálogo del campo; la clave si ya no existe.
     *
     * @param array<string, mixed> $campo Definición del campo.
     * @param mixed $valor Clave guardada.
     */
    private static function catalogo(array $campo, mixed $valor): string
    {
        $grupo = $campo['catalogo'] ?? null;

        return (is_string($grupo) ? CatalogoSistema::etiquetaDe($grupo, (string) $valor) : null) ?? (string) $valor;
    }

    /**
     * Etiquetas elegidas separadas por comas, con «Otros: texto» al final (RN-PFE-12). Las de
     * una lista propia salen del campo (el `schema_snapshot`), así que no cambian si la lista
     * cambia después (RN-PFE-13); las de catálogo, como un campo catálogo.
     *
     * @param array<string, mixed> $campo Definición del campo.
     * @param mixed $valor Valor guardado.
     */
    private static function seleccionMultiple(array $campo, mixed $valor): string
    {
        if (! is_array($valor) || ! is_array($valor['seleccion'] ?? null)) {
            return is_scalar($valor) ? (string) $valor : '';
        }

        $etiquetas = [];
        foreach (is_array($campo['opciones'] ?? null) ? $campo['opciones'] : [] as $opcion) {
            if (is_array($opcion) && isset($opcion['valor'])) {
                $etiquetas[(string) $opcion['valor']] = (string) ($opcion['etiqueta'] ?? $opcion['valor']);
            }
        }

        $partes = [];
        $conOtros = false;
        foreach ($valor['seleccion'] as $elegido) {
            $elegido = (string) $elegido;
            if ($elegido === ValidadorDatosFicha::VALOR_OTRO) {
                $conOtros = true;

                continue;
            }

            $partes[] = ($campo['origen'] ?? null) === 'catalogo'
                ? self::catalogo($campo, $elegido)
                : ($etiquetas[$elegido] ?? $elegido);
        }

        if ($conOtros) {
            $otro = trim((string) ($valor['otro'] ?? ''));
            $partes[] = $otro === '' ? 'Otros' : "Otros: {$otro}";
        }

        return implode(', ', $partes);
    }
}
