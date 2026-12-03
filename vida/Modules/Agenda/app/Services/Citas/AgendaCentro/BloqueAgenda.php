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

    /** Etiquetas de los bloques que no dicen más que su categoría (AgendaCentroQuery). */
    private const ETIQUETAS_DE_CATEGORIA = ['Libre', 'Cita'];

    public function minutos(): int
    {
        return AgendaCentro::minutosDelDia($this->fin) - AgendaCentro::minutosDelDia($this->inicio);
    }

    /**
     * Texto del bloque en la rejilla por horas, o null si solo repetiría la categoría («Libre»,
     * «Cita» de una protegida, «Pausa»…), que ya dicen el color, el icono y la leyenda
     * (DS-2026-12-03-03). El nombre, el tipo de evento o «Pendiente de identificar» sí salen.
     */
    public function texto(): ?string
    {
        return $this->repiteCategoria($this->etiqueta) ? null : $this->etiqueta;
    }

    /** El detalle, salvo que repita la categoría o el texto (el tipo de cita «Cita»). */
    public function detalleVisible(): ?string
    {
        return $this->detalle === null || $this->detalle === $this->etiqueta || $this->repiteCategoria($this->detalle) ? null : $this->detalle;
    }

    /** Descripción para el título y el lector de pantalla: hora, categoría y lo propio, sin repetir nada. */
    public function descripcion(): string
    {
        return implode(' · ', array_filter([$this->inicio.'–'.$this->fin, $this->categoria->label(), $this->texto(), $this->detalleVisible()]));
    }

    public function admite(string $accion): bool
    {
        return in_array($accion, $this->acciones, true);
    }

    private function repiteCategoria(string $texto): bool
    {
        return $texto === $this->categoria->label() || in_array($texto, self::ETIQUETAS_DE_CATEGORIA, true);
    }
}
