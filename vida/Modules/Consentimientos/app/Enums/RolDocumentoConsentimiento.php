<?php

namespace Modules\Consentimientos\Enums;

enum RolDocumentoConsentimiento: string
{
    case Firmado = 'firmado';
    case SoporteVia = 'soporte_via';
    case Revocacion = 'revocacion';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Firmado => 'Documento firmado',
            self::SoporteVia => 'Soporte de la vía alternativa',
            self::Revocacion => 'Revocación',
        };
    }
}
