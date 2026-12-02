<?php

namespace Modules\Agenda\Services\Citas\AgendaCentro;

/**
 * Resultado de AgendaCentroQuery para un centro y un rango de fechas.
 */
final readonly class AgendaCentro
{
    /**
     * @param list<string> $dias Fechas (Y-m-d) que se pintan: los días en que abre el centro.
     * @param list<ProfesionalAgenda> $profesionales
     */
    public function __construct(
        public array $dias,
        public string $horaInicio,
        public string $horaFin,
        public array $profesionales,
    ) {}

    public function profesional(int $id): ?ProfesionalAgenda
    {
        foreach ($this->profesionales as $profesional) {
            if ($profesional->id === $id) {
                return $profesional;
            }
        }

        return null;
    }

    public function bloque(callable $condicion): ?BloqueAgenda
    {
        foreach ($this->profesionales as $profesional) {
            foreach ($profesional->dias as $bloques) {
                foreach ($bloques as $bloque) {
                    if ($condicion($bloque)) {
                        return $bloque;
                    }
                }
            }
        }

        return null;
    }

    public static function minutosDelDia(string $hora): int
    {
        [$h, $m] = array_map('intval', explode(':', substr($hora, 0, 5)));

        return $h * 60 + $m;
    }
}
