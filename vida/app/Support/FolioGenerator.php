<?php

namespace App\Support;

/**
 * Código de folio de una hoja en papel (encuestas, consentimientos): 8 caracteres aleatorios en base32
 * de Crockford (40 bits de `random_bytes`) más un carácter de control módulo 37, que detecta cualquier error en un carácter al teclearlo. Se guarda
 * normalizado (9 caracteres) y se imprime como `XXXX-XXXX-X`. La unicidad la asegura quien lo guarda,
 * con un índice único y reintento.
 */
final class FolioGenerator
{
    private const ALFABETO = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    /** Los 32 símbolos del alfabeto más los 5 que Crockford reserva al control (valores 32 a 36). */
    private const CONTROL = self::ALFABETO.'*~$=U';

    public static function nuevo(): string
    {
        $bits = '';
        foreach (str_split(random_bytes(5)) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $cuerpo = '';
        foreach (str_split($bits, 5) as $grupo) {
            $cuerpo .= self::ALFABETO[bindec($grupo)];
        }

        return $cuerpo.self::caracterControl($cuerpo);
    }

    /** Carácter de control de un cuerpo de 8 caracteres del alfabeto. */
    public static function caracterControl(string $cuerpo): string
    {
        $resto = 0;
        foreach (str_split($cuerpo) as $caracter) {
            $resto = ($resto * 32 + strpos(self::ALFABETO, $caracter)) % 37;
        }

        return self::CONTROL[$resto];
    }

    public static function formatear(string $codigo): string
    {
        return substr($codigo, 0, 4).'-'.substr($codigo, 4, 4).'-'.substr($codigo, 8);
    }

    /**
     * Normaliza lo que teclea el profesional (mayúsculas, sin guiones ni espacios, O→0, I/L→1) y lo
     * valida. Null si no es un folio válido.
     */
    public static function normalizar(string $entrada): ?string
    {
        $codigo = strtr(strtoupper(preg_replace('/[\s-]+/', '', $entrada) ?? ''), ['O' => '0', 'I' => '1', 'L' => '1']);

        if (strlen($codigo) !== 9) {
            return null;
        }

        $cuerpo = substr($codigo, 0, 8);
        if (strspn($cuerpo, self::ALFABETO) !== 8) {
            return null;
        }

        return self::caracterControl($cuerpo) === $codigo[8] ? $codigo : null;
    }
}
