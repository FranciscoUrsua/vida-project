<?php

namespace Modules\Consentimientos\Enums;

/** Vías en que la ley admite un otorgante distinto del general (diseño §4.3); exigen documento de soporte. */
enum ViaAlternativa: string
{
    case Art156 = 'art_156';
    case ImposibilidadComunicacion = 'imposibilidad_comunicacion';
    case ResolucionJudicial = 'resolucion_judicial';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Art156 => 'Art. 156 CC (violencia contra el otro progenitor o los hijos)',
            self::ImposibilidadComunicacion => 'Imposibilidad de comunicar con el otro progenitor',
            self::ResolucionJudicial => 'Resolución judicial',
        };
    }

    /**
     * Quién firma por esta vía (paso 5.1 de las instrucciones): un titular de la patria potestad, o
     * nadie del catálogo en la resolución judicial (firma quien ella designe).
     */
    public function otorgante(): ?RolOtorgante
    {
        return $this === self::ResolucionJudicial ? null : RolOtorgante::TitularPatriaPotestad;
    }

    /** La vía del art. 156 marca el consentimiento como reservado aunque el tipo no lo sea (RN-13). */
    public function reserva(): bool
    {
        return $this === self::Art156;
    }

    /** @return array<string, string> */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $v) => [$v->value => $v->etiqueta()])->all();
    }
}
