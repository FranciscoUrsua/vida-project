<?php

namespace Modules\Agenda\Livewire\Citas\Concerns;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Services\Citas\AtencionCitaService;

/**
 * Propuesta de vincular la actuación que se va a guardar con una cita (docs/modulo-citas.md §3.5),
 * compartida por las pantallas donde se atiende a la persona: la Historia Social, la ficha del
 * ciudadano y el encargo profesional.
 *
 * La pantalla se abre desde la agenda con `?cita=` (o sin él, y entonces se propone la cita de hoy
 * o pendiente de cierre del profesional con la persona); la casilla `vincularCita`, marcada por
 * defecto, decide si la actuación la completa. La regla de qué cita es vinculable es solo de
 * `AtencionCitaService`: este trait no la repite. Cada pantalla dice de qué persona se trata con
 * `ciudadanoIdParaCita()` y llama a `olvidarCita()` tras guardar.
 *
 * @property-read Cita|null $citaVinculable
 */
trait VinculaCita
{
    /** @var int|null Cita con la que se abrió la pantalla desde la agenda (?cita=). */
    #[Url(as: 'cita', except: null)]
    public ?int $citaPedida = null;

    /** @var bool Si la actuación que se guarde se vincula a la cita propuesta (marcado por defecto). */
    public bool $vincularCita = true;

    /**
     * Persona de la pantalla a la que pertenece la cita, o null si en esta pantalla no se propone
     * ninguna (p. ej. quien no puede actuar en el encargo).
     *
     * @return int|null
     */
    abstract protected function ciudadanoIdParaCita(): ?int;

    /**
     * Cita que se propone vincular: la pedida por la agenda o la de hoy (o pendiente de cierre)
     * del usuario con la persona; null si no hay ninguna vinculable.
     *
     * @return Cita|null
     */
    #[Computed]
    public function citaVinculable(): ?Cita
    {
        $ciudadanoId = $this->ciudadanoIdParaCita();

        if ($ciudadanoId === null) {
            return null;
        }

        return app(AtencionCitaService::class)->citaVinculable($ciudadanoId, Auth::user(), $this->citaPedida);
    }

    /**
     * Id de la cita a la que se vincula lo que se va a guardar: la propuesta, si la casilla está marcada.
     *
     * @return int|null
     */
    protected function citaParaVincular(): ?int
    {
        return $this->vincularCita ? $this->citaVinculable?->id : null;
    }

    /**
     * Tras guardar, quita la cita pedida de la URL y vuelve a calcular la propuesta.
     *
     * @return void
     */
    protected function olvidarCita(): void
    {
        $this->citaPedida = null;
        $this->vincularCita = true;
        unset($this->citaVinculable);
    }
}
