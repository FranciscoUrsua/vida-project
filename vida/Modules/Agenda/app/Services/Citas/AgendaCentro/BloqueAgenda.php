<?php

namespace Modules\Agenda\Services\Citas\AgendaCentro;

use Modules\Agenda\Enums\CategoriaBloqueAgenda;

/**
 * Un tramo de la jornada de un profesional, ya filtrado por privacidad (RN-AC-04): lo que lleva
 * es lo único que la pantalla puede pintar.
 */
final readonly class BloqueAgenda
{
    public const DAR_CITA = 'dar_cita';

    public const REPROGRAMAR = 'reprogramar';

    public const CANCELAR = 'cancelar';

    public const ABRIR_FICHA = 'abrir_ficha';

    /**
     * @param string $inicio HH:MM
     * @param string $fin HH:MM
     * @param string $etiqueta Texto principal: nombre visible del ciudadano, «Cita», tipo del evento, «No disponible»…
     * @param string|null $detalle Texto secundario: etiqueta pública del tipo de cita, espacio o entidad, «hasta dd/mm»…
     * @param string|null $ciudadano Nombre visible; null si no se puede mostrar (protegida) o no es una cita.
     * @param list<string> $acciones
     */
    public function __construct(
        public string $inicio,
        public string $fin,
        public CategoriaBloqueAgenda $categoria,
        public string $etiqueta,
        public ?string $detalle = null,
        public string $icono = '',
        public array $acciones = [],
        public ?int $slotId = null,
        public ?int $citaId = null,
        public ?int $eventoId = null,
        public ?int $ciudadanoId = null,
        public ?string $ciudadano = null,
        public ?string $modalidad = null,
        public bool $protegida = false,
    ) {}

    public function minutos(): int
    {
        return AgendaCentro::minutosDelDia($this->fin) - AgendaCentro::minutosDelDia($this->inicio);
    }

    public function admite(string $accion): bool
    {
        return in_array($accion, $this->acciones, true);
    }
}
