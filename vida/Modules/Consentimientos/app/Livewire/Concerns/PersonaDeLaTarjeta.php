<?php

namespace Modules\Consentimientos\Livewire\Concerns;

use App\Models\Ciudadano;
use App\Models\User;
use App\Services\PresentacionPersona;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * La persona de la tarjeta «Consentimientos» y de sus modales. Sin el ámbito de UO: cada componente
 * autoriza `view` de la persona al montarse y cada acción, otra vez, con su policy.
 *
 * @property-read Ciudadano $persona
 */
trait PersonaDeLaTarjeta
{
    #[Computed]
    public function persona(): Ciudadano
    {
        return Ciudadano::sinAmbito()->findOrFail($this->ciudadanoId);
    }

    /** Nombre de una persona tal como el usuario la puede ver. */
    public function nombre(?Ciudadano $persona): string
    {
        return PresentacionPersona::paraListado($persona, $this->usuario())['nombre'];
    }

    protected function usuario(): User
    {
        /** @var User */
        return Auth::user();
    }
}
