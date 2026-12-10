<?php

namespace Modules\Ciudadania\Services\Padron\Datos;

use Modules\Ciudadania\Enums\EstadoConsultaPadron;

/**
 * Respuesta de una consulta al Padrón: titular y convivientes en una sola llamada (PAD-1).
 *
 * `mensaje` se enseña al profesional: nunca lleva trazas ni la respuesta técnica del servicio.
 */
final readonly class ResultadoPadron
{
    /** @param list<HabitantePadron> $convivientes Sin el titular. */
    public function __construct(
        public EstadoConsultaPadron $estado,
        public ?HabitantePadron $titular = null,
        public array $convivientes = [],
        public string $mensaje = '',
    ) {}

    /** @param list<HabitantePadron> $convivientes */
    public static function encontrado(HabitantePadron $titular, array $convivientes = [], string $mensaje = ''): self
    {
        return new self(EstadoConsultaPadron::Encontrado, $titular, $convivientes, $mensaje);
    }

    public static function noEncontrado(): self
    {
        return new self(EstadoConsultaPadron::NoEncontrado, mensaje: 'La persona no figura en el Padrón.');
    }

    public static function variosResultados(): self
    {
        return new self(EstadoConsultaPadron::VariosResultados, mensaje: 'El Padrón devuelve más de una persona con ese documento. Revisa el documento o continúa como no empadronada.');
    }

    public static function noDisponible(string $mensaje = 'El Padrón no responde ahora mismo.'): self
    {
        return new self(EstadoConsultaPadron::NoDisponible, mensaje: $mensaje);
    }

    public static function noConfigurado(string $mensaje = 'Este entorno no tiene Padrón configurado.'): self
    {
        return new self(EstadoConsultaPadron::NoConfigurado, mensaje: $mensaje);
    }
}
