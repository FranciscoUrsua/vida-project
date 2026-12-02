<?php

namespace Modules\Agenda\Services\Citas\AgendaCentro;

/**
 * Lo que la semana del centro dice de un profesional en un día, sin dibujar sus huecos
 * (DS-2026-12-03-01): con 10 o 12 huecos por día, los bloques no caben en la celda.
 */
final readonly class ResumenDiaAgenda
{
    /**
     * @param string $titulo «N libres», «Completo», «No disponible», «En otro centro» o «—».
     * @param int|null $ocupacion Citas sobre citas más libres, en %; null si no hay jornada que medir.
     * @param string|null $detalle «hasta dd/mm» en una ausencia de varios días.
     */
    public function __construct(
        public string $titulo,
        public int $libres = 0,
        public int $citas = 0,
        public ?string $primerLibre = null,
        public ?int $ocupacion = null,
        public ?string $detalle = null,
    ) {}
}
