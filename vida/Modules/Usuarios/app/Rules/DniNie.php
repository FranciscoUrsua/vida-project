<?php

namespace Modules\Usuarios\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;
use Modules\Ciudadania\Services\NormalizadorCiudadano;

/**
 * DNI o NIE español con su letra de control.
 *
 * Lo exige la comprobación del titular del certificado de firma (B18): el DNI del
 * profesional se compara con el `SERIALNUMBER` del certificado, y un DNI mal escrito
 * le impediría firmar.
 */
class DniNie implements ValidationRule
{
    private const LETRAS = 'TRWAGMYFPDXBNJZSQVHLCKE';

    /**
     * @param Closure(string, ?string=): PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::esValido($value)) {
            $fail('El DNI o NIE no es válido: comprueba los números y la letra.');
        }
    }

    /**
     * Indica si el valor, en su forma canónica (L4), es un DNI o NIE con la letra correcta.
     */
    public static function esValido(string $valor): bool
    {
        $canonico = NormalizadorCiudadano::documentoCanonico($valor);

        if (! preg_match('/^([XYZ]\d{7}|\d{8})([A-Z])$/', $canonico, $partes)) {
            return false;
        }

        $numero = (int) strtr($partes[1], ['X' => '0', 'Y' => '1', 'Z' => '2']);

        return self::LETRAS[$numero % 23] === $partes[2];
    }
}
