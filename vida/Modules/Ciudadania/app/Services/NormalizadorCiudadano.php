<?php

namespace Modules\Ciudadania\Services;

use App\Support\IdentificadorFiscalEspanol;

/**
 * Servicio de normalización de datos de ciudadano.
 *
 * Convierte los valores introducidos por el profesional a formato canónico
 * antes de la búsqueda de duplicados y el guardado. No lanza excepciones:
 * si el formato no es válido devuelve el valor original.
 */
class NormalizadorCiudadano
{
    /**
     * Nivel de identificación con que se da de alta a una persona: con documento, identificada;
     * con nombre y fecha de nacimiento, probable; sin eso, no identificada (solo posible en el
     * alta PSH o con un conviviente del Padrón sin datos). Lo usan el alta y el Padrón
     * (correcciones 11-14, tarea 11.2). No hay enum: los valores son los de la columna.
     */
    public static function nivelIdentificacion(?string $documento, ?string $nombre, ?string $fechaNacimiento): string
    {
        if ($documento !== null && $documento !== '') {
            return 'identificado';
        }

        if ($nombre !== null && $nombre !== '' && $fechaNacimiento !== null && $fechaNacimiento !== '') {
            return 'probable';
        }

        return 'no_identificado';
    }

    /** Abreviaturas de nombre con expansión unívoca. */
    private const ABREVIATURAS_NOMBRE = [
        'Mª' => 'María',
        'M.ª' => 'María',
        'Mª.' => 'María',
    ];

    /**
     * Forma canónica única de un documento de identidad (L4 de
     * docs/instrucciones-cli/2026-11-low-hanging-fruit.md): mayúsculas, sin espacios,
     * guiones, puntos ni barras (`X1234567L`, `12345678Z`), sea cual sea el tipo.
     *
     * Es el único normalizador de documentos: lo usan `CiudadanoIdentificador` al guardar
     * y `CiudadanoIdentificador::hashDe()` al calcular el hash con que se guarda y se busca.
     *
     * @param string $valor Valor tal como lo introduce el profesional.
     */
    public static function documentoCanonico(string $valor): string
    {
        return IdentificadorFiscalEspanol::canonico($valor);
    }

    /**
     * Normaliza un número de documento a su forma canónica (`documentoCanonico()`).
     *
     * @param string $tipo nif | nie | pasaporte (la forma canónica es la misma para todos)
     * @param string $valor Valor tal como lo introduce el profesional.
     */
    public static function documento(string $tipo, string $valor): string
    {
        return static::documentoCanonico($valor);
    }

    /**
     * Normaliza un nombre o apellido a Title Case, eliminando espacios múltiples
     * y expandiendo abreviaturas unívocas.
     */
    public static function nombre(string $valor): string
    {
        $v = trim(preg_replace('/\s+/', ' ', $valor));

        foreach (self::ABREVIATURAS_NOMBRE as $abrev => $expansion) {
            $v = str_replace($abrev, $expansion, $v);
        }

        return mb_convert_case($v, MB_CASE_TITLE, 'UTF-8');
    }

    /**
     * Normaliza un número de teléfono eliminando espacios, guiones y paréntesis.
     * Añade prefijo +34 si empieza por 6, 7, 8 o 9 sin prefijo internacional.
     */
    public static function telefono(string $valor): string
    {
        $limpio = preg_replace('/[\s\-\(\)]/', '', $valor);

        if (preg_match('/^[6789]\d{8}$/', $limpio)) {
            return '+34'.$limpio;
        }

        return $limpio;
    }

    /** Normaliza un email a minúsculas sin espacios. */
    public static function email(string $valor): string
    {
        return strtolower(trim($valor));
    }

    /**
     * Aplica todos los normalizadores sobre un array de datos de formulario.
     *
     * Claves reconocidas: nombre, apellido1, apellido2, tipo_documento,
     * valor_documento, telefono, email. Los campos no reconocidos se devuelven intactos.
     *
     * @param array<string, mixed> $datos
     *
     * @return array<string, mixed>
     */
    public static function normalizar(array $datos): array
    {
        if (! empty($datos['nombre'])) {
            $datos['nombre'] = static::nombre($datos['nombre']);
        }
        if (! empty($datos['apellido1'])) {
            $datos['apellido1'] = static::nombre($datos['apellido1']);
        }
        if (! empty($datos['apellido2'])) {
            $datos['apellido2'] = static::nombre($datos['apellido2']);
        }
        if (! empty($datos['valor_documento']) && ! empty($datos['tipo_documento'])) {
            $datos['valor_documento'] = static::documento($datos['tipo_documento'], $datos['valor_documento']);
        }
        if (! empty($datos['telefono'])) {
            $datos['telefono'] = static::telefono($datos['telefono']);
        }
        if (! empty($datos['email'])) {
            $datos['email'] = static::email($datos['email']);
        }

        return $datos;
    }
}
