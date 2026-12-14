<?php

namespace App\Services\Municipios\Validacion;

/**
 * Errores (datos mal formados o referencias a algo que el paquete declara y no existe) y avisos
 * (lo que le falta a un paquete parcial, D1): solo los errores impiden cargarlo.
 */
final class ResultadoValidacion
{
    /** @var list<Hallazgo> */
    public array $errores = [];

    /** @var list<Hallazgo> */
    public array $avisos = [];

    public function error(string $fichero, string $donde, string $mensaje): void
    {
        $this->errores[] = new Hallazgo($fichero, $donde, $mensaje);
    }

    public function aviso(string $fichero, string $donde, string $mensaje): void
    {
        $this->avisos[] = new Hallazgo($fichero, $donde, $mensaje);
    }

    public function valido(): bool
    {
        return $this->errores === [];
    }
}
