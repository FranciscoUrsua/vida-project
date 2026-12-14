<?php

namespace Modules\Ciudadania\Http\Livewire\Concerns;

use App\Models\Ciudadano;
use Livewire\Attributes\Computed;
use Modules\Documentos\Models\Documento;

/**
 * Documentos disponibles de la custodia de la persona, para elegir el soporte de una
 * representación o de una tutela. Lo comparten `RelacionesPersona` y `TutelaEntidadPublicaForm`.
 *
 * @property-read Ciudadano $ciudadano
 */
trait DocumentosDeLaPersona
{
    /** @return array<int, string> */
    #[Computed]
    public function documentosPersona(): array
    {
        return Documento::disponibles()->vinculadosA($this->ciudadano)
            ->with('tipo')
            ->latest()
            ->get()
            ->mapWithKeys(fn (Documento $d) => [$d->id => ($d->tipo->nombre ?? 'Documento').' · '.$d->created_at->format('d/m/Y')])
            ->all();
    }
}
