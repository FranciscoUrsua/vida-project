<?php

namespace Modules\Usuarios\Rules;

use App\Support\IdentificadorFiscalEspanol;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * DNI o NIE español con su letra de control.
 *
 * Lo exige la comprobación del titular del certificado de firma (B18): el DNI del
 * profesional se compara con el `SERIALNUMBER` del certificado, y un DNI mal escrito
 * le impediría firmar.
 */
class DniNie implements ValidationRule
{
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
        return IdentificadorFiscalEspanol::esValido($valor);
    }
}
