<?php

namespace Modules\Ciudadania\Services\Padron\Conectores\Mock;

use Faker\Provider\es_ES\Person;

/**
 * Listas de nombres y apellidos `es_ES` de Faker, sin pasar por su generador: Faker
 * siembra con `mt_srand()`, que es global, y el mock no debe alterar la secuencia de
 * `fake()` de los tests (TF-PAD-10).
 */
final class NombresEsEs extends Person
{
    /** @return list<string> */
    public static function nombres(string $sexo): array
    {
        return array_values($sexo === 'F' ? self::$firstNameFemale : self::$firstNameMale);
    }

    /** @return list<string> */
    public static function apellidos(): array
    {
        return array_values(self::$lastName);
    }
}
