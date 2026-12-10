<?php

namespace Modules\Ciudadania\Services\Padron\Conectores\Mock;

use Carbon\CarbonImmutable;
use Modules\Ciudadania\Services\Padron\Datos\HabitantePadron;
use Modules\Ciudadania\Services\Padron\Datos\ResultadoPadron;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Titular y convivientes inventados a partir del hash del documento (PAD-3): el mismo
 * documento da siempre las mismas personas, en cualquier proceso y día.
 *
 * Generador propio (`Mt19937` local) en lugar de Faker sembrado, porque Faker siembra
 * la semilla global de PHP (ver NombresEsEs).
 */
final class HabitantesInventados
{
    private const LETRAS_DNI = 'TRWAGMYFPDXBNJZSQVHLCKE';

    /** Fecha fija para las edades: con `now()` el habitante cambiaría cada día. */
    private const REFERENCIA = '2026-01-01';

    private const VIAS = ['Calle', 'Avenida', 'Paseo', 'Plaza', 'Ronda'];

    public static function letraDni(int $numero): string
    {
        return self::LETRAS_DNI[$numero % 23];
    }

    /**
     * @param string $tipo nif | nie | pasaporte
     * @param string $valor Documento normalizado, que es el del titular tal cual.
     */
    public function generar(string $tipo, string $valor): ResultadoPadron
    {
        $hash = hash('sha256', $valor);
        $azar = new Randomizer(new Mt19937((int) hexdec(substr($hash, 8, 8))));

        $edadTitular = $azar->getInt(18, 90);
        $sexoTitular = $azar->getInt(0, 1) === 0 ? 'F' : 'M';
        $apellido1 = $this->elegir($azar, NombresEsEs::apellidos());
        $direccion = sprintf(
            '%s de %s %d, %dº %s, 280%02d Madrid',
            $this->elegir($azar, self::VIAS),
            $this->elegir($azar, NombresEsEs::apellidos()),
            $azar->getInt(1, 180),
            $azar->getInt(1, 9),
            $this->elegir($azar, ['A', 'B', 'C', 'D', 'Izda.', 'Dcha.']),
            $azar->getInt(1, 55),
        );

        $titular = new HabitantePadron(
            identificadorPadron: 'MOCK-'.substr($hash, 0, 10),
            tipoDocumento: $tipo,
            valorDocumento: $valor,
            nombre: $this->elegir($azar, NombresEsEs::nombres($sexoTitular)),
            apellido1: $apellido1,
            apellido2: $this->elegir($azar, NombresEsEs::apellidos()),
            fechaNacimiento: $this->fechaNacimiento($azar, $edadTitular),
            sexo: $sexoTitular,
            direccionTexto: $direccion,
        );

        $convivientes = [];
        $numero = $this->numeroConvivientes($hash);
        for ($i = 0; $i < $numero; $i++) {
            // El primero es la pareja; los demás, hijos que llevan el primer apellido del titular
            $esPareja = $i === 0;
            $sexo = $esPareja ? ($sexoTitular === 'F' ? 'M' : 'F') : ($azar->getInt(0, 1) === 0 ? 'F' : 'M');
            $edad = $esPareja
                ? max(18, $edadTitular + $azar->getInt(-6, 6))
                : $azar->getInt(0, min(30, $edadTitular - 17));
            $documento = $edad < 14 ? null : $this->dniInventado($valor, $i);

            $convivientes[] = new HabitantePadron(
                identificadorPadron: 'MOCK-'.substr(hash('sha256', $valor.'#'.$i), 0, 10),
                tipoDocumento: $documento === null ? null : 'nif',
                valorDocumento: $documento,
                nombre: $this->elegir($azar, NombresEsEs::nombres($sexo)),
                apellido1: $esPareja ? $this->elegir($azar, NombresEsEs::apellidos()) : $apellido1,
                apellido2: $this->elegir($azar, NombresEsEs::apellidos()),
                fechaNacimiento: $this->fechaNacimiento($azar, $edad),
                sexo: $sexo,
                direccionTexto: $direccion,
            );
        }

        return ResultadoPadron::encontrado($titular, $convivientes);
    }

    /** 0 (40 %), 1 (20 %), 2 (20 %), 3 (12 %) o 4 (8 %). */
    private function numeroConvivientes(string $hash): int
    {
        $n = (int) hexdec(substr($hash, 16, 4)) % 100;

        return match (true) {
            $n < 40 => 0,
            $n < 60 => 1,
            $n < 80 => 2,
            $n < 92 => 3,
            default => 4,
        };
    }

    private function fechaNacimiento(Randomizer $azar, int $edad): string
    {
        return CarbonImmutable::parse(self::REFERENCIA)->subYears($edad)->subDays($azar->getInt(1, 364))->toDateString();
    }

    private function dniInventado(string $valorTitular, int $indice): string
    {
        $numero = (int) hexdec(substr(hash('sha256', $valorTitular.'#dni#'.$indice), 0, 8)) % 90_000_000 + 10_000_000;

        return $numero.self::letraDni($numero);
    }

    /**
     * @template T
     *
     * @param list<T> $opciones
     *
     * @return T
     */
    private function elegir(Randomizer $azar, array $opciones): mixed
    {
        return $opciones[$azar->getInt(0, count($opciones) - 1)];
    }
}
