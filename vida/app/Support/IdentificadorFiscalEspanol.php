<?php

namespace App\Support;

/** Canonización y dígito de control compartidos por DNI/NIF y NIE. */
final class IdentificadorFiscalEspanol
{
    private const LETRAS = 'TRWAGMYFPDXBNJZSQVHLCKE';

    /** Normaliza identificadores al formato canónico almacenado y buscado por VIDA. */
    public static function canonico(string $valor): string
    {
        return mb_strtoupper((string) preg_replace('/[\s\-\.\/]+/u', '', $valor));
    }

    /** Tiene forma de DNI o NIE, con o sin letra final, sea o no correcta. Un pasaporte no la tiene. */
    public static function parece(string $valor): bool
    {
        return preg_match('/^(\d{8}|[XYZ]\d{7})[A-Z]?$/', self::canonico($valor)) === 1;
    }

    /** Comprueba el control de DNI/NIF o NIE y, si se indica, su tipo seleccionado. */
    public static function esValido(string $valor, ?string $tipo = null): bool
    {
        $canonico = self::canonico($valor);

        if (! preg_match('/^(\d{8}|[XYZ]\d{7})([A-Z])$/', $canonico, $partes)) {
            return false;
        }

        $tipoDocumento = ctype_digit($partes[1]) ? 'nif' : 'nie';
        if ($tipo !== null && $tipo !== $tipoDocumento) {
            return false;
        }

        $numero = (int) strtr($partes[1], ['X' => '0', 'Y' => '1', 'Z' => '2']);

        return self::LETRAS[$numero % 23] === $partes[2];
    }
}
