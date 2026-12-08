<?php

namespace Modules\Documentos\Enums;

use App\Support\Ui\Tono;

/**
 * Estados del ciclo de vida de un informe documental.
 */
enum EstadoInforme: string
{
    case Borrador = 'borrador';
    case Firmado = 'firmado';
    case Anulado = 'anulado';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Firmado => 'Firmado',
            self::Anulado => 'Anulado',
        };
    }

    public function tono(): Tono
    {
        return match ($this) {
            self::Borrador => Tono::Aviso,
            self::Firmado => Tono::Exito,
            self::Anulado => Tono::Neutro,
        };
    }
}
