<?php

namespace Modules\Agenda\Models;

use DomainException;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Modules\Agenda\Enums\CategoriaEvento;

/**
 * Ciudadano referenciado en un evento interno (mesa de caso, coordinación). Un evento de la
 * agenda dinamizadora no admite ciudadanos: la coordinación sobre una persona concreta es
 * intervención individual y va a su Historia Social (RN-14 de intervención comunitaria).
 *
 * @property int $evento_agenda_id
 * @property int $ciudadano_id
 */
class EventoCiudadano extends Pivot
{
    protected $table = 'evento_ciudadano';

    /**
     * Rechaza el vínculo si el evento es dinamizador.
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::creating(function (self $pivote): void {
            $categoria = EventoAgenda::withTrashed()->whereKey($pivote->evento_agenda_id)->value('categoria');

            if ($categoria === CategoriaEvento::Dinamizadora->value) {
                throw new DomainException('Un evento de la agenda dinamizadora no puede referenciar ciudadanos.');
            }
        });
    }
}
