<?php

namespace App\Rules;

use App\Enums\TipoDocumento;
use App\Support\IdentificadorFiscalEspanol;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

/**
 * Comprueba el documento según el tipo elegido en el formulario: el DNI/NIF y el NIE, con su
 * formato y su letra de control; el pasaporte y los demás tipos no se comprueban (LHF-04).
 * Como regla no implícita, un valor vacío no llega aquí: lo decide `nullable` o `required`.
 */
final class DocumentoFiscalEspanol implements ValidationRule
{
    public function __construct(private readonly ?string $tipo) {}

    /**
     * Reglas del valor del documento.
     *
     * @param 'required'|'nullable'|null $presencia Sin ella no se añade ninguna: la búsqueda del alta solo valida si hay valor
     *
     * @return list<string|self>
     */
    public static function reglas(?string $tipo, ?string $presencia = null): array
    {
        $reglas = ['string', 'max:20', new self($tipo)];

        return $presencia === null ? $reglas : [$presencia, ...$reglas];
    }

    /** @return list<string|In> */
    public static function reglasTipo(bool $requerido, bool $conString = false): array
    {
        return [
            $requerido ? 'required' : 'nullable',
            ...($conString ? ['string'] : []),
            // `Rule::in` y no `Rule::enum`, que daría otro mensaje de validación
            Rule::in(TipoDocumento::valores()),
        ];
    }

    /** @param Closure(string, ?string=): PotentiallyTranslatedString $fail */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (TipoDocumento::tryFrom((string) $this->tipo)?->comprobable() !== true) {
            return;
        }

        if (! is_string($value) || ! IdentificadorFiscalEspanol::esValido($value, $this->tipo)) {
            $fail('El documento no corresponde al tipo seleccionado o su letra de control no es válida.');
        }
    }
}
