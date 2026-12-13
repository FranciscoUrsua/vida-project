<?php

namespace App\Support\Fichas;

use App\Models\CatalogoSistema;
use Illuminate\Validation\ValidationException;

/**
 * Validación en el servidor de los datos de una ficha frente a su schema, común a todos los
 * servicios que guardan fichas (valoración, solicitud de prestación, ficha de la persona).
 *
 * Existe porque la vista no basta: una petición forjada puede mandar cualquier valor. Hoy
 * comprueba los campos `catalogo` (SD-4): el valor debe ser una clave vigente del grupo del
 * campo. Una clave de otro grupo, inexistente o que ya no está vigente se rechaza.
 */
final class ValidadorDatosFicha
{
    /** Valor reservado de la opción «Otros» de una selección múltiple (RN-PFE-10). */
    public const VALOR_OTRO = '__otro__';

    /**
     * Comprueba los datos y lanza una excepción de validación con el primer error de cada campo.
     *
     * @param array<int, array<string, mixed>> $campos Campos del schema con el que se guarda.
     * @param array<string, mixed> $datos Valores por id de campo.
     * @param string $prefijo Prefijo de las claves de error (la ruta `wire:model` de los datos).
     *
     * @throws ValidationException Si algún valor no es válido.
     */
    public static function validar(array $campos, array $datos, string $prefijo = 'datos'): void
    {
        $errores = [];

        foreach ($campos as $campo) {
            $id = $campo['id'] ?? null;
            if (is_string($id) && ($campo['tipo'] ?? null) === 'seleccion_multiple') {
                $error = self::errorSeleccionMultiple($campo, $datos[$id] ?? null);
                if ($error !== null) {
                    $errores["{$prefijo}.{$id}"] = $error;
                }

                continue;
            }

            if (! is_string($id) || ($campo['tipo'] ?? null) !== 'catalogo' || ! ValorCampo::tieneValor($datos[$id] ?? null)) {
                continue;
            }

            $valor = $datos[$id];
            $vigente = is_string($valor)
                && is_string($campo['catalogo'] ?? null)
                && CatalogoSistema::where('grupo', $campo['catalogo'])->where('clave', $valor)->vigentes()->exists();

            if (! $vigente) {
                $errores["{$prefijo}.{$id}"] = 'Elige un valor de la lista.';
            }
        }

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }
    }

    /**
     * Comprueba que cada valor tiene la forma de su tipo de campo (número, fecha, sí/no,
     * opción de la lista, texto). La usan las fichas de la persona, que entran por un servicio
     * propio (`FichaPersonaService`); los catálogos los comprueba `validar()`.
     *
     * @param array<int, array<string, mixed>> $campos Campos del schema con el que se guarda.
     * @param array<string, mixed> $datos Valores por id de campo.
     * @param string $prefijo Prefijo de las claves de error.
     *
     * @throws ValidationException Si algún valor no tiene la forma de su tipo.
     */
    public static function validarTipos(array $campos, array $datos, string $prefijo = 'datos'): void
    {
        $errores = [];

        foreach ($campos as $campo) {
            $id = $campo['id'] ?? null;
            if (! is_string($id) || ! ValorCampo::tieneValor($datos[$id] ?? null)) {
                continue;
            }

            $error = self::errorDeTipo($campo, $datos[$id]);
            if ($error !== null) {
                $errores["{$prefijo}.{$id}"] = $error;
            }
        }

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }
    }

    /**
     * Mensaje de error si el valor no tiene la forma de su tipo; null si es válido.
     *
     * @param array<string, mixed> $campo Definición del campo.
     * @param mixed $valor Valor (no vacío).
     */
    private static function errorDeTipo(array $campo, mixed $valor): ?string
    {
        return match ($campo['tipo'] ?? 'texto') {
            'numero', 'escala' => is_numeric($valor) ? null : 'Escribe un número.',
            'fecha' => is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) && checkdate((int) substr($valor, 5, 2), (int) substr($valor, 8, 2), (int) substr($valor, 0, 4))
                ? null : 'Escribe una fecha válida.',
            'booleano' => in_array($valor, [true, false, 1, 0, '1', '0'], true) ? null : 'Elige sí o no.',
            'select' => in_array($valor, $campo['opciones'] ?? [], true) ? null : 'Elige una opción de la lista.',
            'catalogo' => is_string($valor) ? null : 'Elige un valor de la lista.',
            'seleccion_multiple' => self::errorSeleccionMultiple($campo, $valor),
            default => is_scalar($valor) ? null : 'Valor no válido.',
        };
    }

    /**
     * Valores que admite un campo de selección múltiple: los de su lista propia o las claves
     * vigentes de su catálogo, más «Otros» si lo permite.
     *
     * @param array<string, mixed> $campo Definición del campo.
     *
     * @return list<string>
     */
    public static function valoresPermitidos(array $campo): array
    {
        $valores = ($campo['origen'] ?? null) === 'catalogo'
            ? array_map('strval', array_keys(CatalogoSistema::opcionesParaSelect((string) ($campo['catalogo'] ?? ''))))
            : array_values(array_filter(array_map(
                fn ($opcion) => is_array($opcion) && is_string($opcion['valor'] ?? null) ? $opcion['valor'] : null,
                is_array($campo['opciones'] ?? null) ? $campo['opciones'] : [],
            ), 'is_string'));

        if (! empty($campo['permite_otro'])) {
            $valores[] = self::VALOR_OTRO;
        }

        return $valores;
    }

    /**
     * Error de un valor de selección múltiple (`{"seleccion": [...], "otro": ?string}`, D5), o
     * null si es válido. Vacío o nulo vale como «sin respuesta», salvo que sea obligatorio.
     *
     * @param array<string, mixed> $campo Definición del campo.
     * @param mixed $valor Valor recibido.
     */
    private static function errorSeleccionMultiple(array $campo, mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            $valor = ['seleccion' => [], 'otro' => null];
        }

        if (! is_array($valor) || array_diff(array_keys($valor), ['seleccion', 'otro']) !== []
            || ! is_array($valor['seleccion'] ?? null) || ! array_is_list($valor['seleccion'])
            || (isset($valor['otro']) && ! is_string($valor['otro']))) {
            return 'Elige opciones de la lista.';
        }

        $seleccion = $valor['seleccion'];
        $otro = trim((string) ($valor['otro'] ?? ''));
        $permitidos = self::valoresPermitidos($campo);

        foreach ($seleccion as $elegido) {
            if (! is_string($elegido) || ! in_array($elegido, $permitidos, true)) {
                return 'Elige opciones de la lista.';
            }
        }

        if (count(array_unique($seleccion)) !== count($seleccion)) {
            return 'Hay una opción repetida.';
        }

        $marcados = count($seleccion);
        if ($marcados === 0) {
            return ($campo['obligatorio'] ?? false) ? 'Elige al menos una opción.' : ($otro === '' ? null : 'Marca «Otros» para especificar.');
        }

        $min = $campo['min'] ?? null;
        if (is_int($min) && $marcados < $min) {
            return "Elige al menos {$min} opciones.";
        }

        $max = $campo['max'] ?? null;
        if (is_int($max) && $marcados > $max) {
            return "Elige como mucho {$max} opciones.";
        }

        $conOtros = in_array(self::VALOR_OTRO, $seleccion, true);
        if ($conOtros && $otro === '') {
            return 'Especifica la opción «Otros».';
        }

        if (! $conOtros && $otro !== '') {
            return 'Marca «Otros» para especificar.';
        }

        return null;
    }
}
