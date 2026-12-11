<?php

namespace Modules\Consentimientos\Enums;

/** Qué es lo que se firma (diseño §1.1): cambia el texto, la revocación y lo que se verifica. */
enum NaturalezaConsentimiento: string
{
    case Consentimiento = 'consentimiento';
    case Autorizacion = 'autorizacion';
    case Informacion = 'informacion';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Consentimiento => 'Consentimiento',
            self::Autorizacion => 'Autorización de representante',
            self::Informacion => 'Información recibida',
        };
    }

    /** Un acuse de información no se revoca (RN-08). */
    public function revocable(): bool
    {
        return $this !== self::Informacion;
    }

    /** Solo la información recibida puede registrarse sin escaneo (RN-06). */
    public function admiteSinEscaneo(): bool
    {
        return $this === self::Informacion;
    }

    /** @return array<string, string> */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $n) => [$n->value => $n->etiqueta()])->all();
    }
}
