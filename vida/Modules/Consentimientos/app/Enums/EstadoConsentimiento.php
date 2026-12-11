<?php

namespace Modules\Consentimientos\Enums;

/**
 * Ciclo de vida de un consentimiento registrado (RN-05). Las transiciones válidas las fija
 * puedePasarA() y las comprueba el modelo; las hacen los servicios.
 */
enum EstadoConsentimiento: string
{
    case PendienteFirma = 'pendiente_firma';
    case PendienteRevision = 'pendiente_revision';
    case Otorgado = 'otorgado';
    case Denegado = 'denegado';
    case Revocado = 'revocado';
    case Caducado = 'caducado';
    case Anulado = 'anulado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PendienteFirma => 'Pendiente de firma',
            self::PendienteRevision => 'Pendiente de revisión',
            self::Otorgado => 'Otorgado',
            self::Denegado => 'Denegado',
            self::Revocado => 'Revocado',
            self::Caducado => 'Caducado',
            self::Anulado => 'Anulado',
        };
    }

    public function puedePasarA(self $destino): bool
    {
        return in_array($destino, match ($this) {
            self::PendienteFirma => [self::PendienteRevision, self::Caducado, self::Anulado],
            self::PendienteRevision => [self::Otorgado, self::Denegado, self::Anulado],
            self::Otorgado => [self::Revocado, self::Caducado, self::Anulado],
            self::Denegado => [self::Anulado],
            self::Revocado, self::Caducado, self::Anulado => [],
        }, true);
    }

    /** Antes de revisarse: los datos de la hoja aún se pueden registrar. */
    public function pendiente(): bool
    {
        return $this === self::PendienteFirma || $this === self::PendienteRevision;
    }
}
