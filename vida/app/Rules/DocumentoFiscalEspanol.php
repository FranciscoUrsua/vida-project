<?php

namespace App\Rules;

use App\Support\IdentificadorFiscalEspanol;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Comprueba el documento según el tipo elegido en el formulario: el DNI/NIF y el NIE, con su
 * formato y su letra de control; el pasaporte y los demás tipos no se comprueban (LHF-04).
 * Como regla no implícita, un valor vacío no llega aquí: lo decide `nullable` o `required`.
 */
final class DocumentoFiscalEspanol implements ValidationRule
{
    private const TIPOS_COMPROBADOS = ['nif', 'nie'];

    public function __construct(private readonly ?string $tipo) {}

    /** @param Closure(string, ?string=): PotentiallyTranslatedString $fail */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! in_array($this->tipo, self::TIPOS_COMPROBADOS, true)) {
            return;
        }

        if (! is_string($value) || ! IdentificadorFiscalEspanol::esValido($value, $this->tipo)) {
            $fail('El documento no corresponde al tipo seleccionado o su letra de control no es válida.');
        }
    }
}
